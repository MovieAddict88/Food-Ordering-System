<?php
// Bootstrap the application

// Show errors during development; you may disable for production
ini_set('display_errors', '1');
error_reporting(E_ALL);

// Ensure consistent UTF-8 internal encoding
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}
if (function_exists('mb_http_output')) {
    mb_http_output('UTF-8');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Resolve paths
define('BASE_PATH', dirname(__DIR__));

// Load configuration; if missing, redirect to installer
$configPath = __DIR__ . '/config.php';
if (!file_exists($configPath)) {
    // Try to redirect to installer if running via web
    if (PHP_SAPI !== 'cli') {
        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $uri  = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
        // Find project root from /public or /admin
        $projectRoot = preg_replace('#/(public|admin)$#', '', $uri);
        header('Location: ' . $proto . '://' . $host . $projectRoot . '/install/');
        exit;
    }
    die('Configuration not found. Please run the installer at /install');
}

require_once $configPath;

if (defined('APP_TIMEZONE') && APP_TIMEZONE) {
    date_default_timezone_set(APP_TIMEZONE);
} else {
    date_default_timezone_set('UTC');
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Auth.php';

// Ensure uploads directory exists
if (!defined('UPLOADS_DIR')) {
    define('UPLOADS_DIR', __DIR__ . '/../public/uploads');
}
if (!is_dir(UPLOADS_DIR)) {
    @mkdir(UPLOADS_DIR, 0775, true);
}

// Set default headers for security and caching hints where appropriate in web context
if (PHP_SAPI !== 'cli') {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

