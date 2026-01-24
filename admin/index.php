<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

if (!is_file(__DIR__ . '/../config/app.php')) {
    header('Location: install/index.php');
    exit;
}

if (admin_is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = db()->prepare('SELECT id, password_hash, role, status FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $u = $stmt->fetch();

        if (!$u || ($u['role'] ?? '') !== 'admin' || ($u['status'] ?? '') !== 'active') {
            $error = 'Invalid credentials.';
        } elseif (!password_verify($password, (string)$u['password_hash'])) {
            $error = 'Invalid credentials.';
        } else {
            $_SESSION['admin_id'] = (int)$u['id'];
            header('Location: dashboard.php');
            exit;
        }
    }
}

admin_render_header('Admin Login');
?>

<div class="grid">
    <div class="col-12">
        <h1 class="h1">Admin Login</h1>
        <p class="muted">Sign in to manage restaurants, orders, drivers, finances, and messaging.</p>
    </div>

    <div class="col-6">
        <div class="card" style="padding:18px">
            <?php if ($error): ?>
                <div class="notice error" style="margin-bottom:12px"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" autocomplete="off">
                <div style="margin-bottom:12px">
                    <label>Email</label>
                    <input name="email" type="email" required>
                </div>
                <div style="margin-bottom:12px">
                    <label>Password</label>
                    <input name="password" type="password" required>
                </div>
                <button class="btn primary" type="submit">Login</button>
            </form>

            <div style="margin-top:14px" class="muted">
                If you haven't installed the system yet, run <a href="install/index.php">Installer</a>.
            </div>
        </div>
    </div>
</div>

<?php admin_render_footer();
