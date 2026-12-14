<?php
// Admin dashboard - platform-wide totals using aggregate SELECT queries.
require_once __DIR__ . '/../includes/functions.php';

require_admin_login();
$pdo = db();

$counts = $pdo->query(
    "SELECT (SELECT COUNT(*) FROM users WHERE role = 'customer') AS customers,
            (SELECT COUNT(*) FROM vendors)                         AS vendors,
            (SELECT COUNT(*) FROM products WHERE status = 'active') AS products,
            (SELECT COUNT(*) FROM orders)                          AS orders,
            (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status IN " . SALE_STATUSES . ") AS revenue"
)->fetch();

$topVendors = $pdo->query(
    "SELECT v.business_name, COUNT(o.order_id) AS orders, COALESCE(SUM(o.total_amount), 0) AS revenue
     FROM vendors v LEFT JOIN orders o ON o.vendor_id = v.vendor_id AND o.status IN " . SALE_STATUSES . "
     GROUP BY v.vendor_id, v.business_name ORDER BY revenue DESC"
)->fetchAll();

$recent = $pdo->query(
    'SELECT o.*, u.full_name, v.business_name FROM orders o
     JOIN users u ON u.user_id = o.user_id JOIN vendors v ON v.vendor_id = o.vendor_id
     ORDER BY o.created_at DESC LIMIT 6'
)->fetchAll();

$area = 'admin';
$pageTitle = 'Admin dashboard';
require __DIR__ . '/../includes/header.php';
?>
<h1>Platform overview</h1>
<div class="stats">
    <div class="stat"><span class="stat-num"><?= (int) $counts['customers'] ?></span><span>Customers</span></div>
    <div class="stat"><span class="stat-num"><?= (int) $counts['vendors'] ?></span><span>Vendors</span></div>
    <div class="stat"><span class="stat-num"><?= (int) $counts['products'] ?></span><span>Active products</span></div>
    <div class="stat"><span class="stat-num"><?= (int) $counts['orders'] ?></span><span>Total orders</span></div>
    <div class="stat"><span class="stat-num"><?= e(money($counts['revenue'])) ?></span><span>Confirmed sales</span></div>
</div>

<div class="two-col">
    <section class="section">
        <h2>Vendor performance</h2>
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">Vendor</th><th scope="col">Orders</th><th scope="col">Revenue</th></tr></thead>
            <tbody><?php foreach ($topVendors as $v): ?>
                <tr><td><?= e($v['business_name']) ?></td><td><?= (int) $v['orders'] ?></td><td><?= e(money($v['revenue'])) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </section>
    <section class="section">
        <h2>Latest orders</h2>
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Vendor</th><th scope="col">Status</th></tr></thead>
            <tbody><?php foreach ($recent as $o): ?>
                <tr><td>#<?= (int) $o['order_id'] ?></td><td><?= e($o['full_name']) ?></td><td><?= e($o['business_name']) ?></td><td><?= status_badge($o['status'], $o['delivery_method']) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
