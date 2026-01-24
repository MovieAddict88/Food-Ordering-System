<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

admin_require_login();

$page = (string)($_GET['page'] ?? 'dashboard');

$active = match ($page) {
    'orders' => 'orders',
    'restaurants' => 'restaurants',
    'menu' => 'menu',
    'drivers' => 'drivers',
    'customers' => 'customers',
    'finance' => 'finance',
    'chat' => 'chat',
    'settings' => 'settings',
    default => 'dashboard',
};

admin_render_header(ucfirst($active), $active);

switch ($page) {
    case 'orders':
        render_orders();
        break;
    case 'restaurants':
        render_restaurants();
        break;
    case 'menu':
        render_menu();
        break;
    case 'drivers':
        render_drivers();
        break;
    case 'customers':
        render_customers();
        break;
    case 'finance':
        render_finance();
        break;
    case 'chat':
        render_chat();
        break;
    case 'settings':
        render_settings();
        break;
    default:
        render_dashboard();
        break;
}

admin_render_footer();

function render_dashboard(): void
{
    ?>
    <div class="grid" data-live-stats>
        <div class="col-12">
            <h1 class="h1">Dashboard</h1>
            <p class="muted">Real-time stats (polling) and quick system health overview.</p>
        </div>

        <div class="col-3 col-4">
            <div class="card kpi">
                <div class="label">Orders Today</div>
                <div class="value" data-kpi="orders_today">—</div>
            </div>
        </div>
        <div class="col-3 col-4">
            <div class="card kpi">
                <div class="label">Revenue Today</div>
                <div class="value" data-kpi="revenue_today">—</div>
            </div>
        </div>
        <div class="col-3 col-4">
            <div class="card kpi">
                <div class="label">Pending Orders</div>
                <div class="value" data-kpi="pending_orders">—</div>
            </div>
        </div>
        <div class="col-3 col-4">
            <div class="card kpi">
                <div class="label">Active Drivers</div>
                <div class="value" data-kpi="active_drivers">—</div>
            </div>
        </div>

        <div class="col-12">
            <div class="card" style="padding:18px">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px">
                    <div>
                        <div class="h1" style="font-size:18px">Sales (last 7 days)</div>
                        <div class="muted" style="font-size:13px">Uses Chart.js</div>
                    </div>
                    <a class="btn" href="dashboard.php?page=finance">Open Finance</a>
                </div>
                <div style="height:300px;margin-top:10px">
                    <canvas id="salesChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

    <script>
      (function(){
        const ctx = document.getElementById('salesChart');
        if(!ctx || !window.Chart) return;
        window.__salesChart = new Chart(ctx, {
          type: 'line',
          data: {labels: [], datasets: [{label: 'Revenue', data: [], borderColor: '#6366f1', tension: 0.25}]},
          options: {responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}}}
        });
      })();
    </script>
    <?php
}

function render_orders(): void
{
    $status = trim((string)($_GET['status'] ?? ''));
    $params = [];
    $where = '';
    if ($status !== '') {
        $where = 'WHERE o.status = :st';
        $params[':st'] = $status;
    }

    $stmt = db()->prepare("SELECT o.id, o.status, o.total, o.currency, o.created_at, u.name AS customer_name, r.name AS restaurant_name
        FROM orders o
        JOIN users u ON u.id = o.user_id
        JOIN restaurants r ON r.id = o.restaurant_id
        $where
        ORDER BY o.id DESC
        LIMIT 200");
    $stmt->execute($params);
    $orders = $stmt->fetchAll();

    ?>
    <div class="grid">
        <div class="col-12">
            <h1 class="h1">Orders</h1>
            <p class="muted">Track, monitor, and update order statuses.</p>
        </div>

        <div class="col-12">
            <div class="card" style="padding:18px">
                <form method="get" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">
                    <input type="hidden" name="page" value="orders">
                    <div>
                        <label>Status filter</label>
                        <select name="status">
                            <option value="">All</option>
                            <?php foreach (['pending','confirmed','preparing','out_for_delivery','delivered','cancelled'] as $st): ?>
                                <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="btn" type="submit">Apply</button>
                </form>

                <div style="overflow:auto;margin-top:14px">
                    <table class="table">
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Restaurant</th>
                            <th>Status</th>
                            <th>Total</th>
                            <th>Created</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($orders as $o): ?>
                            <tr>
                                <td>#<?= (int)$o['id'] ?></td>
                                <td><?= e((string)$o['customer_name']) ?></td>
                                <td><?= e((string)$o['restaurant_name']) ?></td>
                                <td><?= e((string)$o['status']) ?></td>
                                <td><?= e((string)$o['currency']) ?> <?= number_format((float)$o['total'], 2) ?></td>
                                <td><?= e((string)$o['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="muted" style="font-size:13px;margin-top:10px">For status updates, use the Admin API in <code>admin/api/orders.php</code> (AJAX-ready) or extend this page.</div>
            </div>
        </div>
    </div>
    <?php
}

function render_restaurants(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_restaurant') {
        admin_verify_csrf();
        $name = trim((string)($_POST['name'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $addr = trim((string)($_POST['address'] ?? ''));

        if ($name !== '') {
            db()->prepare('INSERT INTO restaurants (name, description, address, image_path, lat, lng, rating, is_active, created_at)
                VALUES (:n, :d, :a, NULL, 0, 0, 0, 1, NOW())')
                ->execute([':n' => $name, ':d' => $desc, ':a' => $addr]);
        }

        header('Location: dashboard.php?page=restaurants');
        exit;
    }

    $restaurants = db()->query('SELECT id, name, address, is_active, created_at FROM restaurants ORDER BY id DESC LIMIT 100')->fetchAll();

    ?>
    <div class="grid">
        <div class="col-12">
            <h1 class="h1">Restaurants</h1>
            <p class="muted">Multi-branch restaurant management.</p>
        </div>

        <div class="col-6">
            <div class="card" style="padding:18px">
                <h2 class="h1" style="font-size:18px">Add Restaurant</h2>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= e(admin_csrf_token()) ?>">
                    <input type="hidden" name="action" value="create_restaurant">
                    <div style="margin-bottom:10px">
                        <label>Name</label>
                        <input name="name" required>
                    </div>
                    <div style="margin-bottom:10px">
                        <label>Description</label>
                        <textarea name="description" rows="3"></textarea>
                    </div>
                    <div style="margin-bottom:10px">
                        <label>Address</label>
                        <input name="address">
                    </div>
                    <button class="btn primary" type="submit">Create</button>
                </form>
            </div>
        </div>

        <div class="col-6">
            <div class="card" style="padding:18px; overflow:auto">
                <h2 class="h1" style="font-size:18px">Recent Restaurants</h2>
                <table class="table">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Address</th>
                        <th>Active</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($restaurants as $r): ?>
                        <tr>
                            <td><?= (int)$r['id'] ?></td>
                            <td><?= e((string)$r['name']) ?></td>
                            <td><?= e((string)$r['address']) ?></td>
                            <td><?= (int)$r['is_active'] ? 'Yes' : 'No' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="muted" style="font-size:13px">Branch creation/editing can be extended via <code>admin/api/restaurants.php</code>.</div>
            </div>
        </div>
    </div>
    <?php
}

function render_menu(): void
{
    $restaurants = db()->query('SELECT id, name FROM restaurants ORDER BY name ASC')->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_item') {
        admin_verify_csrf();
        $rid = (int)($_POST['restaurant_id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $price = (float)($_POST['price'] ?? 0);
        $currency = strtoupper(trim((string)($_POST['currency'] ?? DEFAULT_CURRENCY)));

        if ($rid > 0 && $name !== '' && $price > 0) {
            db()->prepare('INSERT INTO menu_items (restaurant_id, category_id, name, description, price, currency, image_path, stock_qty, is_available)
                VALUES (:rid, NULL, :n, "", :p, :c, NULL, -1, 1)')
                ->execute([':rid' => $rid, ':n' => $name, ':p' => $price, ':c' => $currency]);
        }

        header('Location: dashboard.php?page=menu');
        exit;
    }

    $items = db()->query('SELECT mi.id, mi.name, mi.price, mi.currency, r.name AS restaurant_name FROM menu_items mi JOIN restaurants r ON r.id = mi.restaurant_id ORDER BY mi.id DESC LIMIT 200')->fetchAll();

    ?>
    <div class="grid">
        <div class="col-12">
            <h1 class="h1">Menu</h1>
            <p class="muted">Categories, inventory, and item management.</p>
        </div>

        <div class="col-6">
            <div class="card" style="padding:18px">
                <h2 class="h1" style="font-size:18px">Add Menu Item</h2>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= e(admin_csrf_token()) ?>">
                    <input type="hidden" name="action" value="create_item">

                    <div class="form-row">
                        <div>
                            <label>Restaurant</label>
                            <select name="restaurant_id" required>
                                <?php foreach ($restaurants as $r): ?>
                                    <option value="<?= (int)$r['id'] ?>"><?= e((string)$r['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label>Currency</label>
                            <select name="currency">
                                <?php foreach (['PHP','USD','EUR','JPY'] as $cur): ?>
                                    <option value="<?= e($cur) ?>" <?= $cur === 'PHP' ? 'selected' : '' ?>><?= e($cur) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div style="margin-top:10px">
                        <label>Name</label>
                        <input name="name" required>
                    </div>
                    <div style="margin-top:10px">
                        <label>Price</label>
                        <input name="price" type="number" step="0.01" required>
                    </div>

                    <button class="btn primary" type="submit" style="margin-top:12px">Create</button>
                </form>
            </div>
        </div>

        <div class="col-6">
            <div class="card" style="padding:18px; overflow:auto">
                <h2 class="h1" style="font-size:18px">Recent Items</h2>
                <table class="table">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Restaurant</th>
                        <th>Name</th>
                        <th>Price</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td><?= (int)$it['id'] ?></td>
                            <td><?= e((string)$it['restaurant_name']) ?></td>
                            <td><?= e((string)$it['name']) ?></td>
                            <td><?= e((string)$it['currency']) ?> <?= number_format((float)$it['price'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php
}

function render_drivers(): void
{
    $drivers = db()->query('SELECT id, name, email, phone, created_at FROM users WHERE role = "driver" ORDER BY id DESC LIMIT 200')->fetchAll();
    $locations = db()->query('SELECT driver_id, lat, lng, updated_at FROM driver_locations')->fetchAll();
    $locMap = [];
    foreach ($locations as $l) {
        $locMap[(int)$l['driver_id']] = $l;
    }

    ?>
    <div class="grid">
        <div class="col-12">
            <h1 class="h1">Drivers</h1>
            <p class="muted">Driver accounts and last-known locations (self-hosted tracking).</p>
        </div>

        <div class="col-12">
            <div class="card" style="padding:18px; overflow:auto">
                <table class="table">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Last Location</th>
                        <th>Updated</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($drivers as $d):
                        $loc = $locMap[(int)$d['id']] ?? null;
                        ?>
                        <tr>
                            <td><?= (int)$d['id'] ?></td>
                            <td><?= e((string)$d['name']) ?></td>
                            <td><?= e((string)$d['email']) ?></td>
                            <td><?= e((string)$d['phone']) ?></td>
                            <td>
                                <?php if ($loc): ?>
                                    <?= number_format((float)$loc['lat'], 5) ?>, <?= number_format((float)$loc['lng'], 5) ?>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $loc ? e((string)$loc['updated_at']) : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="muted" style="font-size:13px">Drivers update location via <code>api/v1/drivers.php?action=update_location</code>.</div>
            </div>
        </div>
    </div>
    <?php
}

function render_customers(): void
{
    $customers = db()->query('SELECT id, name, email, phone, created_at FROM users WHERE role = "customer" ORDER BY id DESC LIMIT 200')->fetchAll();

    ?>
    <div class="grid">
        <div class="col-12">
            <h1 class="h1">Customers</h1>
            <p class="muted">Customer management and communication.</p>
        </div>

        <div class="col-12">
            <div class="card" style="padding:18px; overflow:auto">
                <table class="table">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Joined</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($customers as $c): ?>
                        <tr>
                            <td><?= (int)$c['id'] ?></td>
                            <td><?= e((string)$c['name']) ?></td>
                            <td><?= e((string)$c['email']) ?></td>
                            <td><?= e((string)$c['phone']) ?></td>
                            <td><?= e((string)$c['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php
}

function render_finance(): void
{
    $currency = (string)(db()->query('SELECT value FROM settings WHERE `key` = "default_currency" LIMIT 1')->fetchColumn() ?: DEFAULT_CURRENCY);

    $rev30 = (float)(db()->query('SELECT IFNULL(SUM(total),0) FROM orders WHERE status = "delivered" AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)')->fetchColumn() ?: 0);
    $exp30 = (float)(db()->query('SELECT IFNULL(SUM(amount),0) FROM expenses WHERE expense_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)')->fetchColumn() ?: 0);
    $profit = $rev30 - $exp30;

    ?>
    <div class="grid">
        <div class="col-12">
            <h1 class="h1">Finance</h1>
            <p class="muted">Revenue statistics, expenses, and profit/loss reports.</p>
        </div>

        <div class="col-4">
            <div class="card kpi">
                <div class="label">Revenue (30d)</div>
                <div class="value"><?= e($currency) ?> <?= number_format($rev30, 2) ?></div>
            </div>
        </div>
        <div class="col-4">
            <div class="card kpi">
                <div class="label">Expenses (30d)</div>
                <div class="value"><?= e($currency) ?> <?= number_format($exp30, 2) ?></div>
            </div>
        </div>
        <div class="col-4">
            <div class="card kpi">
                <div class="label">Profit/Loss (30d)</div>
                <div class="value"><?= e($currency) ?> <?= number_format($profit, 2) ?></div>
            </div>
        </div>

        <div class="col-12">
            <div class="card" style="padding:18px">
                <div class="muted">Extend with branch-level P&L, cost categories, and exports. Chart data is available via <code>admin/api/stats.php</code>.</div>
            </div>
        </div>
    </div>
    <?php
}

function render_chat(): void
{
    $threads = db()->query('SELECT c.id, c.type, c.user_id, c.driver_id, c.created_at,
            (SELECT message FROM messages m WHERE m.chat_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_message,
            (SELECT created_at FROM messages m WHERE m.chat_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_at
        FROM chats c
        ORDER BY c.id DESC
        LIMIT 100')->fetchAll();

    ?>
    <div class="grid">
        <div class="col-12">
            <h1 class="h1">Chat</h1>
            <p class="muted">Self-hosted messaging (admin-to-user / admin-to-driver). Use <code>admin/api/chat.php</code> for AJAX workflows.</p>
        </div>

        <div class="col-12">
            <div class="card" style="padding:18px; overflow:auto">
                <table class="table">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Type</th>
                        <th>User</th>
                        <th>Driver</th>
                        <th>Last message</th>
                        <th>Last at</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($threads as $t): ?>
                        <tr>
                            <td><?= (int)$t['id'] ?></td>
                            <td><?= e((string)$t['type']) ?></td>
                            <td><?= e((string)($t['user_id'] ?? '—')) ?></td>
                            <td><?= e((string)($t['driver_id'] ?? '—')) ?></td>
                            <td><?= e((string)($t['last_message'] ?? '')) ?></td>
                            <td><?= e((string)($t['last_at'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php
}

function render_settings(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_settings') {
        admin_verify_csrf();
        $currency = strtoupper(trim((string)($_POST['default_currency'] ?? DEFAULT_CURRENCY)));
        $taxRate = trim((string)($_POST['tax_rate'] ?? '0'));

        $pdo = db();
        $pdo->beginTransaction();
        try {
            upsert_setting($pdo, 'default_currency', $currency);
            upsert_setting($pdo, 'tax_rate', $taxRate);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        header('Location: dashboard.php?page=settings');
        exit;
    }

    $currency = (string)(db()->query('SELECT value FROM settings WHERE `key` = "default_currency" LIMIT 1')->fetchColumn() ?: DEFAULT_CURRENCY);
    $taxRate = (string)(db()->query('SELECT value FROM settings WHERE `key` = "tax_rate" LIMIT 1')->fetchColumn() ?: '0');

    ?>
    <div class="grid">
        <div class="col-12">
            <h1 class="h1">Settings</h1>
            <p class="muted">Currency management, tax configurations, and core system settings.</p>
        </div>

        <div class="col-6">
            <div class="card" style="padding:18px">
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= e(admin_csrf_token()) ?>">
                    <input type="hidden" name="action" value="save_settings">

                    <div style="margin-bottom:12px">
                        <label>Default currency (ISO code)</label>
                        <input name="default_currency" value="<?= e($currency) ?>" placeholder="PHP">
                    </div>

                    <div style="margin-bottom:12px">
                        <label>Tax rate (%)</label>
                        <input name="tax_rate" value="<?= e($taxRate) ?>" type="number" step="0.01">
                    </div>

                    <button class="btn primary" type="submit">Save</button>
                </form>

                <div class="muted" style="font-size:13px;margin-top:12px">Payment keys can be configured in <code>config/app.php</code> under <code>payments</code>.</div>
            </div>
        </div>
    </div>

    <?php
}

function upsert_setting(PDO $pdo, string $key, string $value): void
{
    $pdo->prepare('INSERT INTO settings (`key`, value) VALUES (:k, :v) ON DUPLICATE KEY UPDATE value = VALUES(value)')
        ->execute([':k' => $key, ':v' => $value]);
}
