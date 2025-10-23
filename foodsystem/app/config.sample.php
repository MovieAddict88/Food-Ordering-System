<?php
// Copy this file to config.php after installation.

define('DB_HOST', 'localhost');
define('DB_NAME', 'foodsystem');
define('DB_USER', 'root');
define('DB_PASS', '');
// Recommended utf8mb4 for full Unicode support
define('DB_CHARSET', 'utf8mb4');

// Base URL of the public web root. Example: http://localhost/foodsystem/public
// The installer will write this value for you.
define('BASE_URL', 'http://localhost/foodsystem/public');

// Application settings
define('APP_NAME', 'Food Ordering System');
// Set in installer
define('APP_TIMEZONE', 'UTC');

// File upload directories (relative to project root)
// For simplicity, we keep uploads web-accessible under public/uploads
// Ensure the directory is writable by the web server
define('UPLOADS_DIR', __DIR__ . '/../public/uploads');

