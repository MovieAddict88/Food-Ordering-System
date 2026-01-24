<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    admin_api_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$csrf = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? ''));
if ($csrf === '' || !hash_equals((string)($_SESSION['csrf'] ?? ''), $csrf)) {
    admin_api_json(['ok' => false, 'error' => 'Invalid CSRF token'], 403);
}

$title = trim((string)($_POST['title'] ?? ''));
$body = trim((string)($_POST['body'] ?? ''));
$role = trim((string)($_POST['recipient_role'] ?? 'customer'));
$recipientId = (int)($_POST['recipient_id'] ?? 0); // 0 = broadcast

if ($title === '' || $body === '') {
    admin_api_json(['ok' => false, 'error' => 'Missing title or body'], 422);
}

if (!in_array($role, ['customer', 'driver', 'admin'], true)) {
    admin_api_json(['ok' => false, 'error' => 'Invalid role'], 422);
}

$stmt = db()->prepare('INSERT INTO notifications (recipient_role, recipient_id, title, body, data_json, is_read, created_at)
    VALUES (:role, :rid, :t, :b, NULL, 0, NOW())');
$stmt->execute([':role' => $role, ':rid' => $recipientId, ':t' => $title, ':b' => $body]);

admin_api_json(['ok' => true, 'data' => ['sent' => true]]);
