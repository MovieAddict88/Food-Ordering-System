<?php
// Simple installer for Food Ordering System
ini_set('display_errors', '1');
error_reporting(E_ALL);

session_start();

$errors = [];
$success = false;

function h($v) { return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }

function write_config($data, &$error): bool {
    $config = "<?php\n";
    $config .= "define('DB_HOST', '" . addslashes($data['db_host']) . "');\n";
    $config .= "define('DB_NAME', '" . addslashes($data['db_name']) . "');\n";
    $config .= "define('DB_USER', '" . addslashes($data['db_user']) . "');\n";
    $config .= "define('DB_PASS', '" . addslashes($data['db_pass']) . "');\n";
    $config .= "define('DB_CHARSET', 'utf8mb4');\n";
    $config .= "define('BASE_URL', '" . addslashes(rtrim($data['base_url'], '/')) . "');\n";
    $config .= "define('APP_NAME', '" . addslashes($data['app_name']) . "');\n";
    $config .= "define('APP_TIMEZONE', '" . addslashes($data['timezone']) . "');\n";
    $config .= "define('UPLOADS_DIR', __DIR__ . '/../public/uploads');\n";

    $path = __DIR__ . '/../app/config.php';
    if (@file_put_contents($path, $config) === false) {
        $error = 'Failed to write configuration to app/config.php. Check file permissions.';
        return false;
    }
    return true;
}

function run_migrations(PDO $pdo, &$error): bool {
    $sql = [];
    $sql[] = "CREATE TABLE IF NOT EXISTS users (\n        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,\n        name VARCHAR(100) NOT NULL,\n        email VARCHAR(150) NOT NULL UNIQUE,\n        password_hash VARCHAR(255) NOT NULL,\n        role ENUM('admin','staff') NOT NULL DEFAULT 'admin',\n        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $sql[] = "CREATE TABLE IF NOT EXISTS categories (\n        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,\n        name VARCHAR(100) NOT NULL,\n        description VARCHAR(255) NULL,\n        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $sql[] = "CREATE TABLE IF NOT EXISTS products (\n        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,\n        category_id INT UNSIGNED NULL,\n        name VARCHAR(150) NOT NULL,\n        description TEXT NULL,\n        price DECIMAL(10,2) NOT NULL DEFAULT 0.00,\n        image_path VARCHAR(255) NULL,\n        is_active TINYINT(1) NOT NULL DEFAULT 1,\n        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,\n        updated_at TIMESTAMP NULL DEFAULT NULL,\n        INDEX idx_cat (category_id),\n        CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $sql[] = "CREATE TABLE IF NOT EXISTS orders (\n        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,\n        code VARCHAR(20) NOT NULL UNIQUE,\n        customer_name VARCHAR(150) NOT NULL,\n        customer_phone VARCHAR(50) NOT NULL,\n        customer_email VARCHAR(150) NULL,\n        delivery_address TEXT NULL,\n        status ENUM('pending','paid','preparing','out_for_delivery','completed','cancelled') NOT NULL DEFAULT 'pending',\n        payment_method ENUM('GCASH','PAYMAYA') NOT NULL,\n        payment_status ENUM('unpaid','pending_verification','paid','failed','refunded') NOT NULL DEFAULT 'pending_verification',\n        total DECIMAL(10,2) NOT NULL DEFAULT 0.00,\n        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $sql[] = "CREATE TABLE IF NOT EXISTS order_items (\n        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,\n        order_id INT UNSIGNED NOT NULL,\n        product_id INT UNSIGNED NOT NULL,\n        quantity INT UNSIGNED NOT NULL DEFAULT 1,\n        unit_price DECIMAL(10,2) NOT NULL,\n        total_price DECIMAL(10,2) NOT NULL,\n        INDEX idx_order (order_id),\n        INDEX idx_product (product_id),\n        CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,\n        CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $sql[] = "CREATE TABLE IF NOT EXISTS payments (\n        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,\n        order_id INT UNSIGNED NOT NULL,\n        method ENUM('GCASH','PAYMAYA') NOT NULL,\n        amount DECIMAL(10,2) NOT NULL,\n        reference_number VARCHAR(100) NULL,\n        receipt_image_path VARCHAR(255) NULL,\n        status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',\n        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,\n        verified_at TIMESTAMP NULL DEFAULT NULL,\n        INDEX idx_order (order_id),\n        CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $sql[] = "CREATE TABLE IF NOT EXISTS settings (\n        `key` VARCHAR(100) PRIMARY KEY,\n        `value` TEXT NULL\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $sql[] = "CREATE TABLE IF NOT EXISTS order_status_logs (\n        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,\n        order_id INT UNSIGNED NOT NULL,\n        old_status VARCHAR(30) NULL,\n        new_status VARCHAR(30) NOT NULL,\n        note VARCHAR(255) NULL,\n        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,\n        INDEX idx_order (order_id),\n        CONSTRAINT fk_status_logs_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    try {
        foreach ($sql as $statement) {
            $pdo->exec($statement);
        }
    } catch (Throwable $e) {
        $error = 'Migration error: ' . $e->getMessage();
        return false;
    }

    // Seed default settings
    $settings = [
        'store_name' => 'Food Ordering System',
        'gcash_instructions' => 'Send payment to our GCash number and upload receipt.',
        'paymaya_instructions' => 'Send payment to our PayMaya and upload receipt.',
        'currency_symbol' => '₱',
    ];
    $stmt = $pdo->prepare('REPLACE INTO settings (`key`, `value`) VALUES (?, ?)');
    foreach ($settings as $k => $v) {
        $stmt->execute([$k, $v]);
    }

    // Seed a sample category and product if none
    $hasProducts = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    if ($hasProducts === 0) {
        $pdo->exec("INSERT INTO categories (name, description) VALUES ('Burgers','Handcrafted burgers'), ('Drinks','Refreshing beverages')");
        $pdo->exec("INSERT INTO products (category_id, name, description, price, is_active) VALUES (1,'Classic Burger','Beef patty with lettuce and tomato',149.00,1),(1,'Cheese Burger','Beef patty with cheese',169.00,1),(2,'Iced Tea','Chilled iced tea',49.00,1)");
    }

    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db_host = trim($_POST['db_host'] ?? '');
    $db_name = trim($_POST['db_name'] ?? '');
    $db_user = trim($_POST['db_user'] ?? '');
    $db_pass = (string)($_POST['db_pass'] ?? '');
    $base_url = trim($_POST['base_url'] ?? '');
    $app_name = trim($_POST['app_name'] ?? 'Food Ordering System');
    $timezone = trim($_POST['timezone'] ?? 'Asia/Manila');

    $admin_name = trim($_POST['admin_name'] ?? '');
    $admin_email = trim($_POST['admin_email'] ?? '');
    $admin_password = (string)($_POST['admin_password'] ?? '');

    if ($db_host === '' || $db_name === '' || $db_user === '') $errors[] = 'Database credentials are required';
    if ($base_url === '') $errors[] = 'Base URL is required';
    if (!filter_var($admin_email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid admin email is required';
    if (strlen($admin_password) < 6) $errors[] = 'Admin password must be at least 6 characters';

    if (!$errors) {
        try {
            $dsn = 'mysql:host=' . $db_host . ';charset=utf8mb4';
            $pdo = new PDO($dsn, $db_user, $db_pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            // Create DB if not exists
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`','``',$db_name) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $pdo->exec('USE `' . str_replace('`','``',$db_name) . '`');

            if (!run_migrations($pdo, $err)) {
                $errors[] = $err;
            } else {
                // Create admin user if not exists
                $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
                $stmt->execute([$admin_email]);
                if (!$stmt->fetch()) {
                    $hash = password_hash($admin_password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,\'admin\')');
                    $stmt->execute([$admin_name ?: 'Administrator', $admin_email, $hash]);
                }

                if (!write_config([
                    'db_host' => $db_host,
                    'db_name' => $db_name,
                    'db_user' => $db_user,
                    'db_pass' => $db_pass,
                    'base_url' => $base_url,
                    'app_name' => $app_name,
                    'timezone' => $timezone,
                ], $cfgErr)) {
                    $errors[] = $cfgErr;
                } else {
                    $success = true;
                }
            }
        } catch (Throwable $e) {
            $errors[] = 'Connection failed: ' . $e->getMessage();
        }
    }
}

$guessedBase = '';
if (empty($_POST['base_url'])) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $uri = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    $root = preg_replace('#/install$#', '', $uri);
    $guessedBase = $scheme . '://' . $host . $root . '/public';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Installer - Food Ordering System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-header"><strong>Food Ordering System - Installer</strong></div>
        <div class="card-body">
          <?php if ($success): ?>
            <div class="alert alert-success">Installation completed successfully.</div>
            <p>
              <a href="<?php echo h(rtrim($_POST['base_url'],'/')); ?>/../admin/login.php" class="btn btn-primary">Go to Admin Login</a>
              <a href="<?php echo h(rtrim($_POST['base_url'],'/')); ?>/" class="btn btn-secondary">Open Website</a>
            </p>
          <?php else: ?>
            <?php if ($errors): ?>
              <div class="alert alert-danger">
                <ul class="mb-0">
                  <?php foreach ($errors as $e): ?><li><?php echo h($e); ?></li><?php endforeach; ?>
                </ul>
              </div>
            <?php endif; ?>
            <form method="post">
              <h5 class="mt-2">Application</h5>
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label">App Name</label>
                  <input type="text" name="app_name" class="form-control" value="<?php echo h($_POST['app_name'] ?? 'Food Ordering System'); ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Base URL (public)</label>
                  <input type="url" name="base_url" class="form-control" value="<?php echo h($_POST['base_url'] ?? $guessedBase); ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Timezone</label>
                  <input type="text" name="timezone" class="form-control" value="<?php echo h($_POST['timezone'] ?? 'Asia/Manila'); ?>" required>
                </div>
              </div>

              <h5 class="mt-4">Database</h5>
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label">DB Host</label>
                  <input type="text" name="db_host" class="form-control" value="<?php echo h($_POST['db_host'] ?? 'localhost'); ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label">DB Name</label>
                  <input type="text" name="db_name" class="form-control" value="<?php echo h($_POST['db_name'] ?? 'foodsystem'); ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label">DB User</label>
                  <input type="text" name="db_user" class="form-control" value="<?php echo h($_POST['db_user'] ?? 'root'); ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label">DB Password</label>
                  <input type="password" name="db_pass" class="form-control" value="<?php echo h($_POST['db_pass'] ?? ''); ?>">
                </div>
              </div>

              <h5 class="mt-4">Admin Account</h5>
              <div class="row g-3">
                <div class="col-md-4">
                  <label class="form-label">Name</label>
                  <input type="text" name="admin_name" class="form-control" value="<?php echo h($_POST['admin_name'] ?? 'Administrator'); ?>" required>
                </div>
                <div class="col-md-4">
                  <label class="form-label">Email</label>
                  <input type="email" name="admin_email" class="form-control" value="<?php echo h($_POST['admin_email'] ?? 'admin@example.com'); ?>" required>
                </div>
                <div class="col-md-4">
                  <label class="form-label">Password</label>
                  <input type="password" name="admin_password" class="form-control" required>
                </div>
              </div>

              <div class="mt-4">
                <button class="btn btn-success">Install</button>
              </div>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
