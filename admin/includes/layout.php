<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function admin_render_header(string $title, string $active = ''): void
{
    $user = admin_current_user();

    ?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body>
<div class="header">
    <div class="header-inner">
        <div class="brand">
            <span><?= e(APP_NAME) ?></span>
            <span class="badge">Admin</span>
        </div>
        <?php if ($user): ?>
            <nav class="nav">
                <a class="<?= $active === 'dashboard' ? 'active' : '' ?>" href="dashboard.php">Dashboard</a>
                <a class="<?= $active === 'orders' ? 'active' : '' ?>" href="dashboard.php?page=orders">Orders</a>
                <a class="<?= $active === 'restaurants' ? 'active' : '' ?>" href="dashboard.php?page=restaurants">Restaurants</a>
                <a class="<?= $active === 'menu' ? 'active' : '' ?>" href="dashboard.php?page=menu">Menu</a>
                <a class="<?= $active === 'drivers' ? 'active' : '' ?>" href="dashboard.php?page=drivers">Drivers</a>
                <a class="<?= $active === 'customers' ? 'active' : '' ?>" href="dashboard.php?page=customers">Customers</a>
                <a class="<?= $active === 'finance' ? 'active' : '' ?>" href="dashboard.php?page=finance">Finance</a>
                <a class="<?= $active === 'chat' ? 'active' : '' ?>" href="dashboard.php?page=chat">Chat</a>
                <a class="<?= $active === 'settings' ? 'active' : '' ?>" href="dashboard.php?page=settings">Settings</a>
            </nav>
            <div class="actions">
                <button class="btn" type="button" data-toggle-theme>Theme</button>
                <a class="btn" href="logout.php">Logout</a>
            </div>
        <?php endif; ?>
    </div>
</div>
<div class="container">
<?php
}

function admin_render_footer(): void
{
    ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" integrity="sha256-f7mDciScOZud2sCwFrRnG9b+gNGDqS7jKx1T0+uWZlA=" crossorigin="anonymous"></script>
<script src="assets/js/admin.js"></script>
</body>
</html>
<?php
}
