<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

action_router();

function action_router(): void
{
    $action = (string)(api_param('action', '') ?? '');

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'update_location') {
        $user = api_require_auth(['driver']);
        update_location($user);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'location') {
        $user = api_require_auth(['customer', 'admin', 'driver']);
        get_location($user);
    }

    api_json(['ok' => false, 'error' => 'Not found'], 404);
}

function update_location(array $user): void
{
    $in = api_body_json();
    $lat = (float)($in['lat'] ?? 0);
    $lng = (float)($in['lng'] ?? 0);

    if ($lat === 0.0 && $lng === 0.0) {
        api_json(['ok' => false, 'error' => 'Missing lat/lng'], 422);
    }

    $pdo = db();
    $pdo->prepare('INSERT INTO driver_locations (driver_id, lat, lng, updated_at)
        VALUES (:id, :lat, :lng, NOW())
        ON DUPLICATE KEY UPDATE lat = VALUES(lat), lng = VALUES(lng), updated_at = NOW()')
        ->execute([':id' => $user['id'], ':lat' => $lat, ':lng' => $lng]);

    api_json(['ok' => true, 'data' => ['updated_at' => date('c')]]);
}

function get_location(array $user): void
{
    $driverId = (int)api_param('driver_id', 0);
    $orderId = (int)api_param('order_id', 0);

    $pdo = db();

    if ($orderId > 0) {
        $stmt = $pdo->prepare('SELECT id, user_id, driver_id FROM orders WHERE id = :id');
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

        $driverId = (int)$order['driver_id'];
    }

    if ($driverId <= 0) {
        api_json(['ok' => false, 'error' => 'Missing driver_id or order_id'], 422);
    }

    $stmt = $pdo->prepare('SELECT lat, lng, updated_at FROM driver_locations WHERE driver_id = :id');
    $stmt->execute([':id' => $driverId]);
    $loc = $stmt->fetch();
    if (!$loc) {
        api_json(['ok' => true, 'data' => ['location' => null]]);
    }

    api_json(['ok' => true, 'data' => ['location' => $loc]]);
}
