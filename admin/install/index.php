<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/constants.php';

ini_set('display_errors', '0');
error_reporting(E_ALL);

$installed = is_file(__DIR__ . '/../../config/app.php');

function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function generate_secret(int $len = 48): string
{
    return bin2hex(random_bytes((int)ceil($len / 2)));
}

$errors = [];
$success = null;

$defaults = [
    'db_host' => 'localhost',
    'db_name' => 'food_delivery',
    'db_user' => 'root',
    'db_pass' => '',
    'base_url' => '',
    'admin_name' => 'Administrator',
    'admin_email' => 'admin@example.com',
    'admin_password' => '',
    'jwt_secret' => generate_secret(),
    'default_currency' => DEFAULT_CURRENCY,
    'tax_rate' => '0',
];

$in = $defaults;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$installed) {
    $in = [
        'db_host' => trim((string)($_POST['db_host'] ?? '')),
        'db_name' => trim((string)($_POST['db_name'] ?? '')),
        'db_user' => trim((string)($_POST['db_user'] ?? '')),
        'db_pass' => (string)($_POST['db_pass'] ?? ''),
        'base_url' => rtrim(trim((string)($_POST['base_url'] ?? '')), '/'),
        'admin_name' => trim((string)($_POST['admin_name'] ?? '')),
        'admin_email' => strtolower(trim((string)($_POST['admin_email'] ?? ''))),
        'admin_password' => (string)($_POST['admin_password'] ?? ''),
        'jwt_secret' => trim((string)($_POST['jwt_secret'] ?? '')),
        'default_currency' => strtoupper(trim((string)($_POST['default_currency'] ?? DEFAULT_CURRENCY))),
        'tax_rate' => trim((string)($_POST['tax_rate'] ?? '0')),
    ];

    if ($in['db_host'] === '' || $in['db_name'] === '' || $in['db_user'] === '') {
        $errors[] = 'Database host, name, and user are required.';
    }

    if ($in['admin_name'] === '' || $in['admin_email'] === '' || $in['admin_password'] === '') {
        $errors[] = 'Admin name, email, and password are required.';
    }

    if (!filter_var($in['admin_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Admin email is invalid.';
    }

    if (strlen($in['admin_password']) < 8) {
        $errors[] = 'Admin password must be at least 8 characters.';
    }

    if ($in['jwt_secret'] === '' || strlen($in['jwt_secret']) < 32) {
        $errors[] = 'JWT secret must be at least 32 characters.';
    }

    if (!$errors) {
        try {
            $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $in['db_host'], $in['db_name']);
            $pdo = new PDO($dsn, $in['db_user'], $in['db_pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);

            $pdo->exec('SET sql_mode = "STRICT_ALL_TABLES"');

            run_schema($pdo);

            $hash = password_hash($in['admin_password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (role, name, email, phone, password_hash, status, created_at)
                VALUES ("admin", :name, :email, "", :hash, "active", NOW())');
            $stmt->execute([':name' => $in['admin_name'], ':email' => $in['admin_email'], ':hash' => $hash]);

            upsert_setting($pdo, 'default_currency', $in['default_currency']);
            upsert_setting($pdo, 'tax_rate', $in['tax_rate']);

            $config = [
                'db' => [
                    'host' => $in['db_host'],
                    'name' => $in['db_name'],
                    'user' => $in['db_user'],
                    'pass' => $in['db_pass'],
                    'charset' => 'utf8mb4',
                ],
                'app' => [
                    'base_url' => $in['base_url'],
                    'force_https' => false,
                    'timezone' => APP_TIMEZONE,
                    'default_currency' => $in['default_currency'],
                ],
                'jwt' => [
                    'secret' => $in['jwt_secret'],
                    'issuer' => 'food-delivery',
                    'ttl_seconds' => 60 * 60 * 24 * 7,
                ],
                // Optional payment keys
                'payments' => [
                    'stripe_secret' => '',
                    'paypal_client_id' => '',
                    'paymaya_public_key' => '',
                    'gcash_merchant_id' => '',
                ],
            ];

            $export = "<?php\n\nreturn " . var_export($config, true) . ";\n";

            if (!@file_put_contents(__DIR__ . '/../../config/app.php', $export)) {
                throw new RuntimeException('Failed to write config/app.php. Check file permissions.');
            }

            // Ensure storage dirs exist
            @mkdir(__DIR__ . '/../../storage/cache', 0775, true);
            @mkdir(__DIR__ . '/../../storage/logs', 0775, true);
            @mkdir(__DIR__ . '/../../uploads/menu', 0775, true);
            @mkdir(__DIR__ . '/../../uploads/proof', 0775, true);

            $success = 'Installation completed. You can now log in.';
            $installed = true;
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
}

function upsert_setting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare('INSERT INTO settings (`key`, value) VALUES (:k, :v) ON DUPLICATE KEY UPDATE value = VALUES(value)');
    $stmt->execute([':k' => $key, ':v' => $value]);
}

function run_schema(PDO $pdo): void
{
    $pdo->exec('CREATE TABLE IF NOT EXISTS users (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        role VARCHAR(20) NOT NULL,
        name VARCHAR(120) NOT NULL,
        email VARCHAR(190) NOT NULL,
        phone VARCHAR(40) NOT NULL DEFAULT "",
        password_hash VARCHAR(255) NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT "active",
        created_at DATETIME NOT NULL,
        UNIQUE KEY uniq_users_email (email),
        KEY idx_users_role (role)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $pdo->exec('CREATE TABLE IF NOT EXISTS restaurants (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        description TEXT,
        image_path VARCHAR(255) NULL,
        address VARCHAR(255) NOT NULL DEFAULT "",
        lat DECIMAL(10,7) NOT NULL DEFAULT 0,
        lng DECIMAL(10,7) NOT NULL DEFAULT 0,
        rating DECIMAL(3,2) NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL,
        KEY idx_restaurants_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $pdo->exec('CREATE TABLE IF NOT EXISTS branches (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        restaurant_id INT UNSIGNED NOT NULL,
        name VARCHAR(150) NOT NULL,
        address VARCHAR(255) NOT NULL DEFAULT "",
        lat DECIMAL(10,7) NOT NULL DEFAULT 0,
        lng DECIMAL(10,7) NOT NULL DEFAULT 0,
        delivery_fee_base DECIMAL(10,2) NOT NULL DEFAULT 0,
        delivery_fee_per_km DECIMAL(10,2) NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_branches_restaurant (restaurant_id),
        KEY idx_branches_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $pdo->exec('CREATE TABLE IF NOT EXISTS categories (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        restaurant_id INT UNSIGNED NOT NULL,
        name VARCHAR(120) NOT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        UNIQUE KEY uniq_category (restaurant_id, name),
        KEY idx_categories_restaurant (restaurant_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $pdo->exec('CREATE TABLE IF NOT EXISTS menu_items (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        restaurant_id INT UNSIGNED NOT NULL,
        category_id INT UNSIGNED NULL,
        name VARCHAR(150) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        currency CHAR(3) NOT NULL DEFAULT "PHP",
        image_path VARCHAR(255) NULL,
        stock_qty INT NOT NULL DEFAULT -1,
        is_available TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_menu_items_restaurant (restaurant_id),
        KEY idx_menu_items_category (category_id),
        KEY idx_menu_items_available (is_available)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $pdo->exec('CREATE TABLE IF NOT EXISTS orders (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        restaurant_id INT UNSIGNED NOT NULL,
        branch_id INT UNSIGNED NOT NULL,
        driver_id INT UNSIGNED NULL,
        status VARCHAR(30) NOT NULL DEFAULT "pending",
        payment_method VARCHAR(30) NOT NULL DEFAULT "cash",
        subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
        delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
        tax DECIMAL(10,2) NOT NULL DEFAULT 0,
        total DECIMAL(10,2) NOT NULL DEFAULT 0,
        currency CHAR(3) NOT NULL DEFAULT "PHP",
        delivery_address VARCHAR(255) NOT NULL DEFAULT "",
        delivery_lat DECIMAL(10,7) NOT NULL DEFAULT 0,
        delivery_lng DECIMAL(10,7) NOT NULL DEFAULT 0,
        notes TEXT,
        proof_of_delivery_path VARCHAR(255) NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        KEY idx_orders_user (user_id),
        KEY idx_orders_driver (driver_id),
        KEY idx_orders_status (status),
        KEY idx_orders_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $pdo->exec('CREATE TABLE IF NOT EXISTS order_items (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        order_id INT UNSIGNED NOT NULL,
        menu_item_id INT UNSIGNED NOT NULL,
        name_snapshot VARCHAR(150) NOT NULL,
        price_snapshot DECIMAL(10,2) NOT NULL,
        qty INT NOT NULL,
        total DECIMAL(10,2) NOT NULL,
        KEY idx_order_items_order (order_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $pdo->exec('CREATE TABLE IF NOT EXISTS driver_locations (
        driver_id INT UNSIGNED PRIMARY KEY,
        lat DECIMAL(10,7) NOT NULL,
        lng DECIMAL(10,7) NOT NULL,
        updated_at DATETIME NOT NULL,
        KEY idx_driver_locations_updated (updated_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $pdo->exec('CREATE TABLE IF NOT EXISTS chats (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        type VARCHAR(30) NOT NULL,
        admin_id INT UNSIGNED NOT NULL DEFAULT 0,
        user_id INT UNSIGNED NULL,
        driver_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL,
        KEY idx_chats_type (type),
        KEY idx_chats_user (user_id),
        KEY idx_chats_driver (driver_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $pdo->exec('CREATE TABLE IF NOT EXISTS messages (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        chat_id INT UNSIGNED NOT NULL,
        sender_role VARCHAR(20) NOT NULL,
        sender_id INT UNSIGNED NOT NULL,
        message TEXT NOT NULL,
        created_at DATETIME NOT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        KEY idx_messages_chat (chat_id),
        KEY idx_messages_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $pdo->exec('CREATE TABLE IF NOT EXISTS notifications (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        recipient_role VARCHAR(20) NOT NULL,
        recipient_id INT UNSIGNED NOT NULL DEFAULT 0,
        title VARCHAR(120) NOT NULL,
        body TEXT NOT NULL,
        data_json TEXT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL,
        KEY idx_notifications_recipient (recipient_role, recipient_id),
        KEY idx_notifications_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $pdo->exec('CREATE TABLE IF NOT EXISTS expenses (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        branch_id INT UNSIGNED NULL,
        type VARCHAR(60) NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        currency CHAR(3) NOT NULL DEFAULT "PHP",
        note VARCHAR(255) NOT NULL DEFAULT "",
        expense_date DATE NOT NULL,
        KEY idx_expenses_date (expense_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $pdo->exec('CREATE TABLE IF NOT EXISTS settings (
        `key` VARCHAR(80) PRIMARY KEY,
        value TEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Installer - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="container">
    <div class="card" style="padding:18px">
        <h1 class="h1">Installer</h1>
        <p class="muted">One-time setup wizard for database, admin account, and core settings.</p>

        <?php if ($installed): ?>
            <div class="notice">System is already installed. <a href="../index.php">Go to login</a>.</div>
            <?php if ($success): ?><div class="notice" style="margin-top:10px"><?= e($success) ?></div><?php endif; ?>
        <?php else: ?>
            <?php if ($errors): ?>
                <div class="notice error" style="margin-bottom:12px">
                    <strong>Installation failed</strong>
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php elseif ($success): ?>
                <div class="notice" style="margin-bottom:12px"><?= e($success) ?> <a href="../index.php">Login</a></div>
            <?php endif; ?>

            <form method="post" autocomplete="off">
                <h2 class="h1" style="font-size:18px;margin-top:0">Database</h2>
                <div class="form-row">
                    <div>
                        <label>DB Host</label>
                        <input name="db_host" value="<?= e($in['db_host']) ?>" required>
                    </div>
                    <div>
                        <label>DB Name</label>
                        <input name="db_name" value="<?= e($in['db_name']) ?>" required>
                    </div>
                </div>
                <div class="form-row" style="margin-top:10px">
                    <div>
                        <label>DB User</label>
                        <input name="db_user" value="<?= e($in['db_user']) ?>" required>
                    </div>
                    <div>
                        <label>DB Password</label>
                        <input name="db_pass" value="<?= e($in['db_pass']) ?>" type="password">
                    </div>
                </div>

                <h2 class="h1" style="font-size:18px;margin-top:16px">Application</h2>
                <div style="margin-bottom:10px">
                    <label>Base URL (optional, e.g. https://yourdomain.com)</label>
                    <input name="base_url" value="<?= e($in['base_url']) ?>">
                </div>

                <div class="form-row">
                    <div>
                        <label>Default Currency (ISO code)</label>
                        <input name="default_currency" value="<?= e($in['default_currency']) ?>">
                    </div>
                    <div>
                        <label>Tax Rate (%)</label>
                        <input name="tax_rate" value="<?= e($in['tax_rate']) ?>" type="number" step="0.01">
                    </div>
                </div>

                <h2 class="h1" style="font-size:18px;margin-top:16px">Security</h2>
                <div style="margin-bottom:10px">
                    <label>JWT Secret</label>
                    <input name="jwt_secret" value="<?= e($in['jwt_secret']) ?>" required>
                </div>

                <h2 class="h1" style="font-size:18px;margin-top:16px">Admin Account</h2>
                <div class="form-row">
                    <div>
                        <label>Name</label>
                        <input name="admin_name" value="<?= e($in['admin_name']) ?>" required>
                    </div>
                    <div>
                        <label>Email</label>
                        <input name="admin_email" value="<?= e($in['admin_email']) ?>" type="email" required>
                    </div>
                </div>
                <div style="margin-top:10px">
                    <label>Password</label>
                    <input name="admin_password" type="password" required>
                </div>

                <button class="btn primary" type="submit" style="margin-top:14px">Install</button>
            </form>
        <?php endif; ?>

        <div class="muted" style="margin-top:16px;font-size:13px">
            InfinityFree tip: if non-browser clients are blocked, configure the Android app's backend URL and enable the security challenge helper (adds browser-like headers).
        </div>
    </div>
</div>
</body>
</html>
