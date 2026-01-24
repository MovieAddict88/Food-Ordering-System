<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

action_router();

function action_router(): void
{
    $action = (string)(api_param('action', '') ?? '');

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'list') {
        $user = api_require_auth(['customer', 'driver', 'admin']);
        list_notifications($user);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'mark_read') {
        $user = api_require_auth(['customer', 'driver', 'admin']);
        mark_read($user);
    }

    api_json(['ok' => false, 'error' => 'Not found'], 404);
}

function list_notifications(array $user): void
{
    $sinceId = max(0, (int)api_param('since_id', 0));
    $limit = min(50, max(1, (int)api_param('limit', 20)));

    $pdo = db();

    // For admins, recipient_id may be 0 (broadcast)
    $stmt = $pdo->prepare('SELECT id, title, body, data_json, is_read, created_at
        FROM notifications
        WHERE recipient_role = :role
          AND (:rid = 0 OR recipient_id = :rid OR recipient_id = 0)
          AND id > :since
        ORDER BY id DESC
        LIMIT :limit');

    $stmt->bindValue(':role', $user['role']);
    $stmt->bindValue(':rid', (int)$user['id'], PDO::PARAM_INT);
    $stmt->bindValue(':since', $sinceId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    $rows = $stmt->fetchAll();

    foreach ($rows as &$r) {
        $r['data'] = $r['data_json'] ? json_decode((string)$r['data_json'], true) : null;
        unset($r['data_json']);
    }

    api_json(['ok' => true, 'data' => ['notifications' => $rows]]);
}

function mark_read(array $user): void
{
    $in = api_body_json();
    $ids = $in['ids'] ?? [];
    if (!is_array($ids) || !$ids) {
        api_json(['ok' => false, 'error' => 'Missing ids'], 422);
    }

    $ids = array_values(array_filter(array_map('intval', $ids), static fn ($v) => $v > 0));
    if (!$ids) {
        api_json(['ok' => false, 'error' => 'Missing ids'], 422);
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $sql = "UPDATE notifications
        SET is_read = 1
        WHERE id IN ($placeholders)
          AND recipient_role = ?
          AND (recipient_id = ? OR recipient_id = 0)";

    $params = array_merge($ids, [$user['role'], (int)$user['id']]);

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    api_json(['ok' => true, 'data' => ['updated' => $stmt->rowCount()]]);
}
