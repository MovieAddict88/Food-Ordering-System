<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    admin_api_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

// CSRF via header or post
$csrf = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? ''));
if ($csrf === '' || !hash_equals((string)($_SESSION['csrf'] ?? ''), $csrf)) {
    admin_api_json(['ok' => false, 'error' => 'Invalid CSRF token'], 403);
}

$action = (string)($_POST['action'] ?? '');

if ($action === 'update_status') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $status = trim((string)($_POST['status'] ?? ''));
    $allowed = ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled'];

    if ($orderId <= 0 || !in_array($status, $allowed, true)) {
        admin_api_json(['ok' => false, 'error' => 'Invalid order or status'], 422);
    }

    $pdo = db();
    $pdo->prepare('UPDATE orders SET status = :st, updated_at = NOW() WHERE id = :id')
        ->execute([':st' => $status, ':id' => $orderId]);

    admin_api_json(['ok' => true, 'data' => ['updated' => true]]);
}

if ($action === 'assign_driver') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $driverId = (int)($_POST['driver_id'] ?? 0);

    if ($orderId <= 0 || $driverId <= 0) {
        admin_api_json(['ok' => false, 'error' => 'Invalid order or driver'], 422);
    }

    $pdo = db();
    $pdo->prepare('UPDATE orders SET driver_id = :did, updated_at = NOW() WHERE id = :id')
        ->execute([':did' => $driverId, ':id' => $orderId]);

    admin_api_json(['ok' => true, 'data' => ['updated' => true]]);
}

admin_api_json(['ok' => false, 'error' => 'Not found'], 404);
