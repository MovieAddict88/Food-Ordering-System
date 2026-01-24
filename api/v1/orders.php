<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

action_router();

function action_router(): void
{
    $action = (string)(api_param('action', '') ?? '');

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create') {
        $user = api_require_auth(['customer']);
        create_order($user);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'list') {
        $user = api_require_auth(['customer', 'driver', 'admin']);
        list_orders($user);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'detail') {
        $user = api_require_auth(['customer', 'driver', 'admin']);
        order_detail($user);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'update_status') {
        $user = api_require_auth(['driver', 'admin']);
        update_status($user);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'proof_of_delivery') {
        $user = api_require_auth(['driver']);
        upload_proof($user);
    }

    api_json(['ok' => false, 'error' => 'Not found'], 404);
}

function haversine_km(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $r = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

    return $r * $c;
}

function get_setting(string $key, $default = null)
{
    $stmt = db()->prepare('SELECT value FROM settings WHERE `key` = :k LIMIT 1');
    $stmt->execute([':k' => $key]);
    $row = $stmt->fetch();
    return $row ? $row['value'] : $default;
}

function create_order(array $user): void
{
    $in = api_body_json();

    $restaurantId = (int)($in['restaurant_id'] ?? 0);
    $branchId = (int)($in['branch_id'] ?? 0);
    $items = $in['items'] ?? [];

    $deliveryAddress = trim((string)($in['delivery_address'] ?? ''));
    $deliveryLat = (float)($in['delivery_lat'] ?? 0);
    $deliveryLng = (float)($in['delivery_lng'] ?? 0);
    $notes = trim((string)($in['notes'] ?? ''));

    $paymentMethod = strtolower(trim((string)($in['payment_method'] ?? 'cash')));
    $currency = strtoupper(trim((string)($in['currency'] ?? (get_setting('default_currency', DEFAULT_CURRENCY) ?: DEFAULT_CURRENCY))));

    if ($restaurantId <= 0 || $branchId <= 0 || !is_array($items) || count($items) === 0) {
        api_json(['ok' => false, 'error' => 'Missing restaurant, branch, or items'], 422);
    }

    if ($deliveryAddress === '') {
        api_json(['ok' => false, 'error' => 'Delivery address is required'], 422);
    }

    $pdo = db();

    $stmt = $pdo->prepare('SELECT id, lat, lng, delivery_fee_base, delivery_fee_per_km FROM branches WHERE id = :id AND restaurant_id = :rid AND is_active = 1');
    $stmt->execute([':id' => $branchId, ':rid' => $restaurantId]);
    $branch = $stmt->fetch();
    if (!$branch) {
        api_json(['ok' => false, 'error' => 'Branch not found'], 404);
    }

    $distanceKm = haversine_km((float)$branch['lat'], (float)$branch['lng'], $deliveryLat, $deliveryLng);
    $deliveryFee = (float)$branch['delivery_fee_base'] + ((float)$branch['delivery_fee_per_km'] * $distanceKm);
    $deliveryFee = max(0.0, round($deliveryFee, 2));

    $taxRate = (float)(get_setting('tax_rate', '0') ?? '0');

    // Build order items from menu snapshot.
    $subtotal = 0.0;
    $resolvedItems = [];

    $stmtItem = $pdo->prepare('SELECT id, name, price, currency, stock_qty, is_available FROM menu_items WHERE id = :id AND restaurant_id = :rid AND is_available = 1');

    foreach ($items as $it) {
        $menuItemId = (int)($it['menu_item_id'] ?? 0);
        $qty = (int)($it['qty'] ?? 0);
        if ($menuItemId <= 0 || $qty <= 0) {
            continue;
        }

        $stmtItem->execute([':id' => $menuItemId, ':rid' => $restaurantId]);
        $row = $stmtItem->fetch();
        if (!$row) {
            api_json(['ok' => false, 'error' => 'Menu item not found: ' . $menuItemId], 404);
        }

        if ((int)$row['stock_qty'] >= 0 && $qty > (int)$row['stock_qty']) {
            api_json(['ok' => false, 'error' => 'Insufficient stock for ' . $row['name']], 409);
        }

        $price = (float)$row['price'];
        $lineTotal = round($price * $qty, 2);
        $subtotal += $lineTotal;

        $resolvedItems[] = [
            'menu_item_id' => $menuItemId,
            'name' => $row['name'],
            'price' => $price,
            'qty' => $qty,
            'total' => $lineTotal,
        ];
    }

    if (!$resolvedItems) {
        api_json(['ok' => false, 'error' => 'No valid items'], 422);
    }

    $tax = round($subtotal * ($taxRate / 100.0), 2);
    $total = round($subtotal + $deliveryFee + $tax, 2);

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT INTO orders (user_id, restaurant_id, branch_id, status, payment_method, subtotal, delivery_fee, tax, total, currency, delivery_address, delivery_lat, delivery_lng, notes, created_at, updated_at)
            VALUES (:uid, :rid, :bid, "pending", :pm, :subtotal, :df, :tax, :total, :cur, :addr, :lat, :lng, :notes, NOW(), NOW())');
        $stmt->execute([
            ':uid' => $user['id'],
            ':rid' => $restaurantId,
            ':bid' => $branchId,
            ':pm' => $paymentMethod,
            ':subtotal' => $subtotal,
            ':df' => $deliveryFee,
            ':tax' => $tax,
            ':total' => $total,
            ':cur' => $currency,
            ':addr' => $deliveryAddress,
            ':lat' => $deliveryLat,
            ':lng' => $deliveryLng,
            ':notes' => $notes,
        ]);

        $orderId = (int)$pdo->lastInsertId();

        $stmtOi = $pdo->prepare('INSERT INTO order_items (order_id, menu_item_id, name_snapshot, price_snapshot, qty, total) VALUES (:oid, :mid, :name, :price, :qty, :total)');
        foreach ($resolvedItems as $ri) {
            $stmtOi->execute([
                ':oid' => $orderId,
                ':mid' => $ri['menu_item_id'],
                ':name' => $ri['name'],
                ':price' => $ri['price'],
                ':qty' => $ri['qty'],
                ':total' => $ri['total'],
            ]);

            // Reduce stock if tracked (>=0)
            $pdo->prepare('UPDATE menu_items SET stock_qty = CASE WHEN stock_qty >= 0 THEN GREATEST(stock_qty - :qty, 0) ELSE stock_qty END WHERE id = :id')
                ->execute([':qty' => $ri['qty'], ':id' => $ri['menu_item_id']]);
        }

        // Create a notification for admins.
        $pdo->prepare('INSERT INTO notifications (recipient_role, recipient_id, title, body, data_json, is_read, created_at)
            VALUES ("admin", 0, :t, :b, :d, 0, NOW())')
            ->execute([
                ':t' => 'New Order',
                ':b' => 'Order #' . $orderId . ' placed',
                ':d' => json_encode(['order_id' => $orderId], JSON_UNESCAPED_SLASHES),
            ]);

        $pdo->commit();

        $payment = build_payment_payload($paymentMethod, $orderId, $total, $currency);

        api_json([
            'ok' => true,
            'data' => [
                'order_id' => $orderId,
                'pricing' => [
                    'subtotal' => $subtotal,
                    'delivery_fee' => $deliveryFee,
                    'tax' => $tax,
                    'total' => $total,
                    'currency' => $currency,
                    'distance_km' => round($distanceKm, 3),
                ],
                'payment' => $payment,
            ],
        ]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function build_payment_payload(string $method, int $orderId, float $amount, string $currency): array
{
    // Self-hosted system: we store payment choice and allow admins to confirm.
    // Optional: Stripe server-side intent creation if configured.
    $cfg = app_config();
    $stripeSecret = trim((string)($cfg['payments']['stripe_secret'] ?? ''));

    if ($method === 'stripe' && $stripeSecret !== '') {
        $intent = stripe_create_payment_intent($stripeSecret, $amount, $currency, $orderId);
        if ($intent) {
            return ['provider' => 'stripe', 'client_secret' => $intent['client_secret'] ?? null];
        }
    }

    return ['provider' => $method, 'status' => 'pending'];
}

function stripe_create_payment_intent(string $secretKey, float $amount, string $currency, int $orderId): ?array
{
    $amountMinor = (int)round($amount * 100);

    $post = http_build_query([
        'amount' => $amountMinor,
        'currency' => strtolower($currency),
        'automatic_payment_methods[enabled]' => 'true',
        'metadata[order_id]' => (string)$orderId,
    ]);

    $ch = curl_init('https://api.stripe.com/v1/payment_intents');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $post,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $secretKey,
            'Content-Type: application/x-www-form-urlencoded',
        ],
        CURLOPT_TIMEOUT => 15,
    ]);

    $resp = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($resp === false || $err) {
        api_log('stripe_error', ['error' => $err]);
        return null;
    }

    $data = json_decode($resp, true);
    if (!is_array($data) || $status >= 400) {
        api_log('stripe_error', ['status' => $status, 'response' => $data]);
        return null;
    }

    return $data;
}

function list_orders(array $user): void
{
    $status = trim((string)api_param('status', ''));
    $page = max(1, (int)api_param('page', 1));
    $perPage = min(50, max(1, (int)api_param('per_page', 20)));
    $offset = ($page - 1) * $perPage;

    $where = [];
    $params = [];

    if ($user['role'] === 'customer') {
        $where[] = 'o.user_id = :uid';
        $params[':uid'] = $user['id'];
    } elseif ($user['role'] === 'driver') {
        $where[] = 'o.driver_id = :did';
        $params[':did'] = $user['id'];
    }

    if ($status !== '') {
        $where[] = 'o.status = :st';
        $params[':st'] = $status;
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $stmt = db()->prepare("SELECT o.id, o.status, o.total, o.currency, o.created_at, r.name AS restaurant_name
        FROM orders o
        JOIN restaurants r ON r.id = o.restaurant_id
        $whereSql
        ORDER BY o.id DESC
        LIMIT :limit OFFSET :offset");

    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    api_json(['ok' => true, 'data' => [
        'page' => $page,
        'per_page' => $perPage,
        'orders' => $stmt->fetchAll(),
    ]]);
}

function order_detail(array $user): void
{
    $orderId = (int)api_param('id', 0);
    if ($orderId <= 0) {
        api_json(['ok' => false, 'error' => 'Missing id'], 422);
    }

    $pdo = db();

    $stmt = $pdo->prepare('SELECT o.*, r.name AS restaurant_name, b.name AS branch_name
        FROM orders o
        JOIN restaurants r ON r.id = o.restaurant_id
        JOIN branches b ON b.id = o.branch_id
        WHERE o.id = :id');
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        api_json(['ok' => false, 'error' => 'Order not found'], 404);
    }

    if ($user['role'] === 'customer' && (int)$order['user_id'] !== (int)$user['id']) {
        api_json(['ok' => false, 'error' => 'Forbidden'], 403);
    }

    if ($user['role'] === 'driver' && (int)$order['driver_id'] !== (int)$user['id']) {
        api_json(['ok' => false, 'error' => 'Forbidden'], 403);
    }

    $stmt = $pdo->prepare('SELECT id, menu_item_id, name_snapshot, price_snapshot, qty, total FROM order_items WHERE order_id = :id');
    $stmt->execute([':id' => $orderId]);
    $items = $stmt->fetchAll();

    $driverLocation = null;
    if (!empty($order['driver_id'])) {
        $stmt = $pdo->prepare('SELECT lat, lng, updated_at FROM driver_locations WHERE driver_id = :id');
        $stmt->execute([':id' => $order['driver_id']]);
        $driverLocation = $stmt->fetch() ?: null;
    }

    api_json(['ok' => true, 'data' => [
        'order' => $order,
        'items' => $items,
        'driver_location' => $driverLocation,
    ]]);
}

function update_status(array $user): void
{
    $in = api_body_json();

    $orderId = (int)($in['order_id'] ?? 0);
    $status = trim((string)($in['status'] ?? ''));
    $driverId = isset($in['driver_id']) ? (int)$in['driver_id'] : null;

    $allowed = ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled'];
    if ($orderId <= 0 || !in_array($status, $allowed, true)) {
        api_json(['ok' => false, 'error' => 'Invalid order_id or status'], 422);
    }

    $pdo = db();

    $stmt = $pdo->prepare('SELECT id, user_id, driver_id FROM orders WHERE id = :id');
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch();
    if (!$order) {
        api_json(['ok' => false, 'error' => 'Order not found'], 404);
    }

    if ($user['role'] === 'driver' && (int)$order['driver_id'] !== (int)$user['id']) {
        api_json(['ok' => false, 'error' => 'Forbidden'], 403);
    }

    $pdo->beginTransaction();
    try {
        if ($user['role'] === 'admin' && $driverId !== null) {
            $pdo->prepare('UPDATE orders SET driver_id = :did WHERE id = :id')->execute([':did' => $driverId, ':id' => $orderId]);
        }

        $pdo->prepare('UPDATE orders SET status = :st, updated_at = NOW() WHERE id = :id')
            ->execute([':st' => $status, ':id' => $orderId]);

        // Notify customer
        $pdo->prepare('INSERT INTO notifications (recipient_role, recipient_id, title, body, data_json, is_read, created_at)
            VALUES ("customer", :uid, :t, :b, :d, 0, NOW())')
            ->execute([
                ':uid' => (int)$order['user_id'],
                ':t' => 'Order Update',
                ':b' => 'Your order #' . $orderId . ' is now ' . $status,
                ':d' => json_encode(['order_id' => $orderId, 'status' => $status], JSON_UNESCAPED_SLASHES),
            ]);

        $pdo->commit();

        api_json(['ok' => true, 'data' => ['order_id' => $orderId, 'status' => $status]]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function upload_proof(array $user): void
{
    $orderId = (int)($_POST['order_id'] ?? 0);
    if ($orderId <= 0) {
        api_json(['ok' => false, 'error' => 'Missing order_id'], 422);
    }

    $stmt = db()->prepare('SELECT id, driver_id, status FROM orders WHERE id = :id');
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch();
    if (!$order) {
        api_json(['ok' => false, 'error' => 'Order not found'], 404);
    }

    if ((int)$order['driver_id'] !== (int)$user['id']) {
        api_json(['ok' => false, 'error' => 'Forbidden'], 403);
    }

    if (!isset($_FILES['image']) || !is_array($_FILES['image'])) {
        api_json(['ok' => false, 'error' => 'Missing image file'], 422);
    }

    $file = $_FILES['image'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        api_json(['ok' => false, 'error' => 'Upload error'], 400);
    }

    $tmp = (string)$file['tmp_name'];
    $mime = mime_content_type($tmp) ?: '';
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    if (!isset($allowed[$mime])) {
        api_json(['ok' => false, 'error' => 'Invalid image type'], 415);
    }

    if (!is_dir(POD_UPLOAD_DIR)) {
        @mkdir(POD_UPLOAD_DIR, 0775, true);
    }

    $name = 'pod_' . $orderId . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $dest = POD_UPLOAD_DIR . '/' . $name;

    if (!move_uploaded_file($tmp, $dest)) {
        api_json(['ok' => false, 'error' => 'Failed to save file'], 500);
    }

    db()->prepare('UPDATE orders SET proof_of_delivery_path = :p, updated_at = NOW() WHERE id = :id')
        ->execute([':p' => 'uploads/proof/' . $name, ':id' => $orderId]);

    api_json(['ok' => true, 'data' => ['path' => 'uploads/proof/' . $name]]);
}
