<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$currency = (string)(db()->query('SELECT value FROM settings WHERE `key` = "default_currency" LIMIT 1')->fetchColumn() ?: DEFAULT_CURRENCY);

$ordersToday = (int)(db()->query('SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()')->fetchColumn() ?: 0);
$pendingOrders = (int)(db()->query('SELECT COUNT(*) FROM orders WHERE status IN ("pending","confirmed","preparing")')->fetchColumn() ?: 0);
$revenueToday = (float)(db()->query('SELECT IFNULL(SUM(total),0) FROM orders WHERE status = "delivered" AND DATE(created_at) = CURDATE()')->fetchColumn() ?: 0);
$activeDrivers = (int)(db()->query('SELECT COUNT(*) FROM driver_locations WHERE updated_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)')->fetchColumn() ?: 0);

// Last 7 days revenue
$rows = db()->query('SELECT DATE(created_at) AS d, IFNULL(SUM(total),0) AS rev
    FROM orders
    WHERE status = "delivered" AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)
    ORDER BY d ASC')->fetchAll();

$map = [];
foreach ($rows as $r) {
    $map[$r['d']] = (float)$r['rev'];
}

$labels = [];
$values = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime('-' . $i . ' day'));
    $labels[] = date('M j', strtotime($d));
    $values[] = round((float)($map[$d] ?? 0), 2);
}

$symbol = match ($currency) {
    'PHP' => '₱',
    'USD' => '$',
    'EUR' => '€',
    'JPY' => '¥',
    default => $currency,
};

admin_api_json([
    'ok' => true,
    'data' => [
        'orders_today' => $ordersToday,
        'pending_orders' => $pendingOrders,
        'revenue_today' => $revenueToday,
        'revenue_today_formatted' => $symbol . ' ' . number_format($revenueToday, 2),
        'active_drivers' => $activeDrivers,
        'sales' => ['labels' => $labels, 'values' => $values],
    ],
]);
