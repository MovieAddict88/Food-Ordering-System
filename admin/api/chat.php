<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $action = (string)($_GET['action'] ?? 'threads');

    if ($action === 'threads') {
        $threads = db()->query('SELECT c.id, c.type, c.user_id, c.driver_id, c.created_at,
                (SELECT message FROM messages m WHERE m.chat_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_message,
                (SELECT created_at FROM messages m WHERE m.chat_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_at
            FROM chats c
            ORDER BY c.id DESC
            LIMIT 100')->fetchAll();

        admin_api_json(['ok' => true, 'data' => ['threads' => $threads]]);
    }

    if ($action === 'messages') {
        $chatId = (int)($_GET['chat_id'] ?? 0);
        if ($chatId <= 0) {
            admin_api_json(['ok' => false, 'error' => 'Missing chat_id'], 422);
        }

        $stmt = db()->prepare('SELECT id, sender_role, sender_id, message, created_at, is_read FROM messages WHERE chat_id = :id ORDER BY id ASC LIMIT 200');
        $stmt->execute([':id' => $chatId]);

        admin_api_json(['ok' => true, 'data' => ['chat_id' => $chatId, 'messages' => $stmt->fetchAll()]]);
    }

    admin_api_json(['ok' => false, 'error' => 'Not found'], 404);
}

if ($method === 'POST') {
    $csrf = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? ''));
    if ($csrf === '' || !hash_equals((string)($_SESSION['csrf'] ?? ''), $csrf)) {
        admin_api_json(['ok' => false, 'error' => 'Invalid CSRF token'], 403);
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'send') {
        $chatId = (int)($_POST['chat_id'] ?? 0);
        $message = trim((string)($_POST['message'] ?? ''));
        if ($chatId <= 0 || $message === '') {
            admin_api_json(['ok' => false, 'error' => 'Missing chat_id or message'], 422);
        }

        db()->prepare('INSERT INTO messages (chat_id, sender_role, sender_id, message, created_at, is_read)
            VALUES (:cid, "admin", :sid, :msg, NOW(), 0)')
            ->execute([':cid' => $chatId, ':sid' => (int)($_SESSION['admin_id'] ?? 0), ':msg' => $message]);

        // Notify recipient based on chat
        $stmt = db()->prepare('SELECT type, user_id, driver_id FROM chats WHERE id = :id');
        $stmt->execute([':id' => $chatId]);
        $chat = $stmt->fetch();
        if ($chat) {
            if ($chat['type'] === 'admin-user' && !empty($chat['user_id'])) {
                db()->prepare('INSERT INTO notifications (recipient_role, recipient_id, title, body, data_json, is_read, created_at)
                    VALUES ("customer", :rid, "New message", :b, :d, 0, NOW())')
                    ->execute([
                        ':rid' => (int)$chat['user_id'],
                        ':b' => $message,
                        ':d' => json_encode(['chat_id' => $chatId], JSON_UNESCAPED_SLASHES),
                    ]);
            }
            if ($chat['type'] === 'admin-driver' && !empty($chat['driver_id'])) {
                db()->prepare('INSERT INTO notifications (recipient_role, recipient_id, title, body, data_json, is_read, created_at)
                    VALUES ("driver", :rid, "New message", :b, :d, 0, NOW())')
                    ->execute([
                        ':rid' => (int)$chat['driver_id'],
                        ':b' => $message,
                        ':d' => json_encode(['chat_id' => $chatId], JSON_UNESCAPED_SLASHES),
                    ]);
            }
        }

        admin_api_json(['ok' => true, 'data' => ['sent' => true]]);
    }

    admin_api_json(['ok' => false, 'error' => 'Not found'], 404);
}

admin_api_json(['ok' => false, 'error' => 'Method not allowed'], 405);
