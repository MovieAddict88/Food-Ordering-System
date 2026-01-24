<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

$cfg = app_config();

date_default_timezone_set(($cfg['app']['timezone'] ?? APP_TIMEZONE) ?: APP_TIMEZONE);

ini_set('display_errors', '0');
error_reporting(E_ALL);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function admin_is_logged_in(): bool
{
    return isset($_SESSION['admin_id']) && (int)$_SESSION['admin_id'] > 0;
}

function admin_current_user(): ?array
{
    if (!admin_is_logged_in()) {
        return null;
    }

    $stmt = db()->prepare('SELECT id, role, email, name FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int)$_SESSION['admin_id']]);
    $u = $stmt->fetch();

    return $u ?: null;
}

function admin_require_login(): void
{
    if (!admin_is_logged_in()) {
        header('Location: index.php');
        exit;
    }

    $u = admin_current_user();
    if (!$u || ($u['role'] ?? '') !== 'admin') {
        session_destroy();
        header('Location: index.php');
        exit;
    }
}

function admin_csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return (string)$_SESSION['csrf'];
}

function admin_verify_csrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || $token === '' || !hash_equals((string)($_SESSION['csrf'] ?? ''), $token)) {
        http_response_code(403);
        echo 'Invalid CSRF token';
        exit;
    }
}

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
