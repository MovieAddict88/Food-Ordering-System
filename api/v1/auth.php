<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

action_router();

function action_router(): void
{
    $action = (string)(api_param('action', '') ?? '');

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'register') {
        register();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'login') {
        login();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'me') {
        $user = api_require_auth(['customer', 'driver', 'admin']);
        api_json(['ok' => true, 'data' => ['user' => $user]]);
    }

    api_json(['ok' => false, 'error' => 'Not found'], 404);
}

function register(): void
{
    $in = api_body_json();

    $name = trim((string)($in['name'] ?? ''));
    $email = strtolower(trim((string)($in['email'] ?? '')));
    $phone = trim((string)($in['phone'] ?? ''));
    $password = (string)($in['password'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        api_json(['ok' => false, 'error' => 'Missing required fields'], 422);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        api_json(['ok' => false, 'error' => 'Invalid email'], 422);
    }

    if (strlen($password) < 8) {
        api_json(['ok' => false, 'error' => 'Password must be at least 8 characters'], 422);
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        if ($stmt->fetch()) {
            $pdo->rollBack();
            api_json(['ok' => false, 'error' => 'Email already registered'], 409);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare('INSERT INTO users (role, name, email, phone, password_hash, status, created_at) VALUES ("customer", :name, :email, :phone, :hash, "active", NOW())');
        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':phone' => $phone,
            ':hash' => $hash,
        ]);

        $userId = (int)$pdo->lastInsertId();
        $pdo->commit();

        issue_token_and_respond($userId);
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function login(): void
{
    $in = api_body_json();

    $email = strtolower(trim((string)($in['email'] ?? '')));
    $password = (string)($in['password'] ?? '');

    if ($email === '' || $password === '') {
        api_json(['ok' => false, 'error' => 'Missing email or password'], 422);
    }

    $stmt = db()->prepare('SELECT id, password_hash, status FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $row = $stmt->fetch();

    if (!$row || ($row['status'] ?? '') !== 'active') {
        api_json(['ok' => false, 'error' => 'Invalid credentials'], 401);
    }

    if (!password_verify($password, (string)$row['password_hash'])) {
        api_json(['ok' => false, 'error' => 'Invalid credentials'], 401);
    }

    issue_token_and_respond((int)$row['id']);
}

function issue_token_and_respond(int $userId): void
{
    $cfg = app_config();

    $stmt = db()->prepare('SELECT id, role, email, name FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();
    if (!$user) {
        api_json(['ok' => false, 'error' => 'User not found'], 404);
    }

    $now = time();
    $ttl = (int)($cfg['jwt']['ttl_seconds'] ?? 60 * 60 * 24 * 7);

    $token = jwt_encode([
        'iss' => (string)($cfg['jwt']['issuer'] ?? 'food-delivery'),
        'sub' => $userId,
        'role' => $user['role'],
        'iat' => $now,
        'exp' => $now + $ttl,
    ]);

    api_json([
        'ok' => true,
        'data' => [
            'token' => $token,
            'user' => $user,
        ],
    ]);
}
