<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

action_router();

function action_router(): void
{
    $action = (string)(api_param('action', 'list') ?? 'list');

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'list') {
        list_restaurants();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'detail') {
        restaurant_detail();
    }

    api_json(['ok' => false, 'error' => 'Not found'], 404);
}

function list_restaurants(): void
{
    $page = max(1, (int)api_param('page', 1));
    $perPage = min(50, max(1, (int)api_param('per_page', 20)));
    $q = trim((string)api_param('q', ''));

    $cacheKey = 'restaurants_list_' . md5(json_encode([$page, $perPage, $q]));
    $cached = api_cache_get($cacheKey);
    if ($cached) {
        api_json(['ok' => true, 'data' => $cached]);
    }

    $where = 'WHERE r.is_active = 1';
    $params = [];
    if ($q !== '') {
        $where .= ' AND (r.name LIKE :q OR r.description LIKE :q)';
        $params[':q'] = '%' . $q . '%';
    }

    $offset = ($page - 1) * $perPage;

    $stmt = db()->prepare("SELECT r.id, r.name, r.description, r.image_path, r.address, r.rating, r.created_at
        FROM restaurants r
        $where
        ORDER BY r.name ASC
        LIMIT :limit OFFSET :offset");
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $restaurants = $stmt->fetchAll();
    foreach ($restaurants as &$r) {
        $r['image_url'] = api_public_url($r['image_path'] ?? null);
    }

    $payload = [
        'page' => $page,
        'per_page' => $perPage,
        'restaurants' => $restaurants,
    ];

    api_cache_set($cacheKey, $payload);

    api_json(['ok' => true, 'data' => $payload]);
}

function restaurant_detail(): void
{
    $id = (int)api_param('id', 0);
    if ($id <= 0) {
        api_json(['ok' => false, 'error' => 'Missing id'], 422);
    }

    $cacheKey = 'restaurant_detail_' . $id;
    $cached = api_cache_get($cacheKey);
    if ($cached) {
        api_json(['ok' => true, 'data' => $cached]);
    }

    $pdo = db();

    $stmt = $pdo->prepare('SELECT id, name, description, image_path, address, lat, lng, rating, is_active FROM restaurants WHERE id = :id AND is_active = 1');
    $stmt->execute([':id' => $id]);
    $restaurant = $stmt->fetch();
    if (!$restaurant) {
        api_json(['ok' => false, 'error' => 'Restaurant not found'], 404);
    }
    $restaurant['image_url'] = api_public_url($restaurant['image_path'] ?? null);

    $stmt = $pdo->prepare('SELECT id, name, address, lat, lng, delivery_fee_base, delivery_fee_per_km, is_active FROM branches WHERE restaurant_id = :id AND is_active = 1 ORDER BY name ASC');
    $stmt->execute([':id' => $id]);
    $branches = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT id, name, sort_order FROM categories WHERE restaurant_id = :id ORDER BY sort_order ASC, name ASC');
    $stmt->execute([':id' => $id]);
    $categories = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT id, category_id, name, description, price, currency, image_path, stock_qty, is_available FROM menu_items WHERE restaurant_id = :id AND is_available = 1 ORDER BY name ASC');
    $stmt->execute([':id' => $id]);
    $items = $stmt->fetchAll();
    foreach ($items as &$it) {
        $it['image_url'] = api_public_url($it['image_path'] ?? null);
    }

    $payload = [
        'restaurant' => $restaurant,
        'branches' => $branches,
        'categories' => $categories,
        'menu_items' => $items,
    ];

    api_cache_set($cacheKey, $payload, 30);

    api_json(['ok' => true, 'data' => $payload]);
}
