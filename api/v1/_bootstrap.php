<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

$cfg = app_config();

date_default_timezone_set(($cfg['app']['timezone'] ?? APP_TIMEZONE) ?: APP_TIMEZONE);

ini_set('display_errors', '0');
error_reporting(E_ALL);

set_exception_handler(static function (Throwable $e): void {
    api_log('exception', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString(),
    ]);

    api_json(['ok' => false, 'error' => 'Internal server error'], 500);
});

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }

    throw new ErrorException($message, 0, $severity, $file, $line);
});

// HTTPS enforcement (opt-in)
$forceHttps = (bool)($cfg['app']['force_https'] ?? FORCE_HTTPS);
if ($forceHttps) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

    if (!$isHttps) {
        api_json(['ok' => false, 'error' => 'HTTPS required'], 403);
    }
}

// CORS (relaxed by default; restrict via settings if needed)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function api_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_body_json(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        api_json(['ok' => false, 'error' => 'Invalid JSON body'], 400);
    }

    return $data;
}

function api_param(string $key, $default = null)
{
    if (isset($_GET[$key])) {
        return $_GET[$key];
    }

    return $default;
}

function api_base_url(): string
{
    $cfg = app_config();
    $base = rtrim((string)($cfg['app']['base_url'] ?? ''), '/');
    if ($base !== '') {
        return $base;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    $scheme = $isHttps ? 'https' : 'http';

    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host;
}

function api_public_url(?string $path): ?string
{
    if (!$path) {
        return null;
    }

    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }

    return api_base_url() . '/' . ltrim($path, '/');
}

function api_log(string $event, array $context = []): void
{
    if (!is_dir(LOG_DIR)) {
        @mkdir(LOG_DIR, 0775, true);
    }

    $line = json_encode([
        'ts' => date('c'),
        'event' => $event,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
        'ua' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        'context' => $context,
    ], JSON_UNESCAPED_SLASHES);

    @file_put_contents(LOG_DIR . '/api.log', $line . "\n", FILE_APPEND);
}

function api_cache_get(string $key): ?array
{
    $file = CACHE_DIR . '/' . preg_replace('/[^a-zA-Z0-9_.-]/', '_', $key) . '.json';
    if (!is_file($file)) {
        return null;
    }

    $raw = file_get_contents($file);
    if ($raw === false) {
        return null;
    }

    $data = json_decode($raw, true);
    if (!is_array($data) || !isset($data['expires_at'], $data['payload'])) {
        return null;
    }

    if ((int)$data['expires_at'] < time()) {
        @unlink($file);
        return null;
    }

    return is_array($data['payload']) ? $data['payload'] : null;
}

function api_cache_set(string $key, array $payload, int $ttlSeconds = CACHE_TTL_SECONDS): void
{
    if (!is_dir(CACHE_DIR)) {
        @mkdir(CACHE_DIR, 0775, true);
    }

    $file = CACHE_DIR . '/' . preg_replace('/[^a-zA-Z0-9_.-]/', '_', $key) . '.json';
    $data = [
        'expires_at' => time() + $ttlSeconds,
        'payload' => $payload,
    ];

    @file_put_contents($file, json_encode($data, JSON_UNESCAPED_SLASHES));
}

function base64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode(string $data): string
{
    $data = strtr($data, '-_', '+/');
    $pad = strlen($data) % 4;
    if ($pad) {
        $data .= str_repeat('=', 4 - $pad);
    }

    $decoded = base64_decode($data, true);
    return $decoded === false ? '' : $decoded;
}

function jwt_encode(array $claims): string
{
    $cfg = app_config();
    $secret = (string)($cfg['jwt']['secret'] ?? 'CHANGE_ME');

    $header = ['alg' => 'HS256', 'typ' => 'JWT'];

    $segments = [
        base64url_encode(json_encode($header, JSON_UNESCAPED_SLASHES)),
        base64url_encode(json_encode($claims, JSON_UNESCAPED_SLASHES)),
    ];

    $signingInput = implode('.', $segments);
    $signature = hash_hmac('sha256', $signingInput, $secret, true);
    $segments[] = base64url_encode($signature);

    return implode('.', $segments);
}

function jwt_decode(string $token): array
{
    $cfg = app_config();
    $secret = (string)($cfg['jwt']['secret'] ?? 'CHANGE_ME');

    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        throw new RuntimeException('Invalid token');
    }

    [$h64, $p64, $s64] = $parts;
    $header = json_decode(base64url_decode($h64), true);
    $payload = json_decode(base64url_decode($p64), true);

    if (!is_array($header) || !is_array($payload) || ($header['alg'] ?? '') !== 'HS256') {
        throw new RuntimeException('Invalid token');
    }

    $sig = base64url_decode($s64);
    $expected = hash_hmac('sha256', $h64 . '.' . $p64, $secret, true);

    if (!hash_equals($expected, $sig)) {
        throw new RuntimeException('Invalid signature');
    }

    $now = time();
    if (isset($payload['exp']) && (int)$payload['exp'] < $now) {
        throw new RuntimeException('Token expired');
    }

    return $payload;
}

function api_bearer_token(): ?string
{
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['Authorization'] ?? null);
    if (!$hdr) {
        return null;
    }

    if (preg_match('/Bearer\s+(.*)$/i', $hdr, $m)) {
        return trim($m[1]);
    }

    return null;
}

/**
 * @return array{id:int,role:string,email:string,name:string}
 */
function api_require_auth(array $allowedRoles = []): array
{
    $token = api_bearer_token();
    if (!$token) {
        api_json(['ok' => false, 'error' => 'Unauthorized'], 401);
    }

    try {
        $claims = jwt_decode($token);
    } catch (Throwable $e) {
        api_json(['ok' => false, 'error' => 'Invalid token'], 401);
    }

    $userId = (int)($claims['sub'] ?? 0);
    if ($userId <= 0) {
        api_json(['ok' => false, 'error' => 'Invalid token'], 401);
    }

    $stmt = db()->prepare('SELECT id, role, email, name FROM users WHERE id = :id AND status = "active"');
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();

    if (!$user) {
        api_json(['ok' => false, 'error' => 'Unauthorized'], 401);
    }

    if ($allowedRoles && !in_array($user['role'], $allowedRoles, true)) {
        api_json(['ok' => false, 'error' => 'Forbidden'], 403);
    }

    /** @var array{id:int,role:string,email:string,name:string} $user */
    return $user;
}
