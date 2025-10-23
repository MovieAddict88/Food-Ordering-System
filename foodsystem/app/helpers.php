<?php

function base_url(string $path = ''): string
{
    $base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
    $path = ltrim($path, '/');
    return $base . ($path ? '/' . $path : '');
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf_token'];
}

function csrf_check(string $token): bool
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function currency_format(float $amount, string $symbol = '₱'): string
{
    return $symbol . number_format($amount, 2);
}

function random_order_code(): string
{
    return strtoupper(bin2hex(random_bytes(3))) . '-' . strtoupper(bin2hex(random_bytes(2)));
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function is_ajax(): bool
{
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function input(string $key, $default = null)
{
    if (isset($_POST[$key])) return is_string($_POST[$key]) ? trim($_POST[$key]) : $_POST[$key];
    if (isset($_GET[$key])) return is_string($_GET[$key]) ? trim($_GET[$key]) : $_GET[$key];
    return $default;
}

function post_param(string $key, $default = null)
{
    if (isset($_POST[$key])) return is_string($_POST[$key]) ? trim($_POST[$key]) : $_POST[$key];
    return $default;
}

function get_param(string $key, $default = null)
{
    if (isset($_GET[$key])) return is_string($_GET[$key]) ? trim($_GET[$key]) : $_GET[$key];
    return $default;
}

function json($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function abort(int $status = 400, string $message = ''): void
{
    http_response_code($status);
    if ($message === '') {
        $message = 'Request failed with status ' . $status;
    }
    header('Content-Type: text/plain; charset=UTF-8');
    echo $message;
    exit;
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    if (!empty($_SESSION['_flash'][$key])) {
        $m = (string)$_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $m;
    }
    return null;
}

function with_old(array $data): void
{
    $_SESSION['_old_input'] = $data;
}

function old(string $key, $default = '')
{
    return $_SESSION['_old_input'][$key] ?? $default;
}

function clear_old(): void
{
    unset($_SESSION['_old_input']);
}

function setting(string $key, $default = null)
{
    static $cache = [];
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    if (!class_exists('Database')) {
        return $default;
    }
    $row = Database::fetch('SELECT `value` FROM settings WHERE `key` = ? LIMIT 1', [$key]);
    $cache[$key] = $row['value'] ?? $default;
    return $cache[$key];
}

function setting_set(string $key, $value): bool
{
    if (!class_exists('Database')) {
        return false;
    }
    $ok = Database::execute('REPLACE INTO settings (`key`, `value`) VALUES (?, ?)', [$key, (string)$value]);
    return $ok;
}

function asset_url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return base_url($path);
}

function current_url(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    return $scheme . '://' . $host . $uri;
}

function redirect_back(?string $fallback = null): void
{
    $url = $_SERVER['HTTP_REFERER'] ?? ($fallback ?? base_url('/'));
    redirect($url);
}

function sanitize_filename(string $name): string
{
    $name = preg_replace('/[^A-Za-z0-9_\.-]+/', '_', $name);
    return trim($name, '_');
}

function upload_file(array $file, array $options = []): array
{
    $dir = $options['dir'] ?? (defined('UPLOADS_DIR') ? UPLOADS_DIR : sys_get_temp_dir());
    $maxSize = (int)($options['max_size'] ?? 5 * 1024 * 1024);
    $allowed = $options['allowed'] ?? ['jpg','jpeg','png','gif','webp','pdf'];
    $prefix = $options['prefix'] ?? '';

    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'Invalid upload parameters'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Upload error code ' . $file['error']];
    }
    if ($file['size'] > $maxSize) {
        return ['ok' => false, 'error' => 'File too large'];
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) {
        return ['ok' => false, 'error' => 'Invalid file type'];
    }
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $base = sanitize_filename(pathinfo($file['name'], PATHINFO_FILENAME));
    $filename = ($prefix ? $prefix . '_' : '') . $base . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $target = rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
    if (!@move_uploaded_file($file['tmp_name'], $target)) {
        return ['ok' => false, 'error' => 'Failed to move uploaded file'];
    }
    return ['ok' => true, 'path' => $target, 'filename' => $filename];
}
