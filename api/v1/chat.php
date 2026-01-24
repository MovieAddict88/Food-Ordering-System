<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

action_router();

function action_router(): void
{
    $action = (string)(api_param('action', '') ?? '');

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'threads') {
        $user = api_require_auth(['customer', 'driver']);
        list_threads($user);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'messages') {
        $user = api_require_auth(['customer', 'driver']);
        list_messages($user);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'send') {
        $user = api_require_auth(['customer', 'driver']);
        send_message($user);
    }

    api_json(['ok' => false, 'error' => 'Not found'], 404);
}

function get_or_create_thread(array $user): array
{
    $pdo = db();

    if ($user['role'] === 'customer') {
        $stmt = $pdo->prepare('SELECT * FROM chats WHERE type = "admin-user" AND user_id = :uid LIMIT 1');
        $stmt->execute([':uid' => $user['id']]);
        $chat = $stmt->fetch();
        if ($chat) {
            return $chat;
        }

        $pdo->prepare('INSERT INTO chats (type, admin_id, user_id, driver_id, created_at) VALUES ("admin-user", 0, :uid, NULL, NOW())')
            ->execute([':uid' => $user['id']]);
        $id = (int)$pdo->lastInsertId();
        return ['id' => $id, 'type' => 'admin-user', 'user_id' => $user['id']];
    }

    $stmt = $pdo->prepare('SELECT * FROM chats WHERE type = "admin-driver" AND driver_id = :did LIMIT 1');
    $stmt->execute([':did' => $user['id']]);
    $chat = $stmt->fetch();
    if ($chat) {
        return $chat;
    }

    $pdo->prepare('INSERT INTO chats (type, admin_id, user_id, driver_id, created_at) VALUES ("admin-driver", 0, NULL, :did, NOW())')
        ->execute([':did' => $user['id']]);
    $id = (int)$pdo->lastInsertId();
    return ['id' => $id, 'type' => 'admin-driver', 'driver_id' => $user['id']];
}

function list_threads(array $user): void
{
    $chat = get_or_create_thread($user);
    api_json(['ok' => true, 'data' => ['threads' => [$chat]]]);
}

function list_messages(array $user): void
{
    $chatId = (int)api_param('chat_id', 0);

    $chat = get_or_create_thread($user);
    if ($chatId <= 0) {
        $chatId = (int)$chat['id'];
    }

    if ((int)$chat['id'] !== $chatId) {
        api_json(['ok' => false, 'error' => 'Forbidden'], 403);
    }

    $stmt = db()->prepare('SELECT id, sender_role, sender_id, message, created_at, is_read
        FROM messages
        WHERE chat_id = :cid
        ORDER BY id ASC
        LIMIT 200');
    $stmt->execute([':cid' => $chatId]);

    api_json(['ok' => true, 'data' => ['chat_id' => $chatId, 'messages' => $stmt->fetchAll()]]);
}

function send_message(array $user): void
{
    $in = api_body_json();
    $message = trim((string)($in['message'] ?? ''));

    if ($message === '') {
        api_json(['ok' => false, 'error' => 'Message is required'], 422);
    }

    $chat = get_or_create_thread($user);

    db()->prepare('INSERT INTO messages (chat_id, sender_role, sender_id, message, created_at, is_read)
        VALUES (:cid, :role, :sid, :msg, NOW(), 0)')
        ->execute([
            ':cid' => (int)$chat['id'],
            ':role' => $user['role'],
            ':sid' => (int)$user['id'],
            ':msg' => $message,
        ]);

    // Notify admins of new message
    db()->prepare('INSERT INTO notifications (recipient_role, recipient_id, title, body, data_json, is_read, created_at)
        VALUES ("admin", 0, :t, :b, :d, 0, NOW())')
        ->execute([
            ':t' => 'New message',
            ':b' => 'New message from ' . $user['role'] . ' #' . $user['id'],
            ':d' => json_encode(['chat_id' => (int)$chat['id']], JSON_UNESCAPED_SLASHES),
        ]);

    api_json(['ok' => true, 'data' => ['sent' => true]]);
}
