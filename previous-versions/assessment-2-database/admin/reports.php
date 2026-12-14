<?php
// Admin report - platform sales per vendor and per category for a chosen date range.
require_once __DIR__ . '/../includes/functions.php';

require_admin_login();
$range = report_range();
$win   = [$range['from'], $range['to_exclusive']];

$stmt = db()->prepare(
    "SELECT COUNT(DISTINCT o.order_id) AS orders, COALESCE(SUM(oi.quantity), 0) AS units, COALESCE(SUM(oi.subtotal), 0) AS revenue
     FROM orders o JOIN order_items oi ON oi.order_id = o.order_id
     WHERE o.status IN " . SALE_STATUSES . " AND o.created_at >= ? AND o.created_at < ?"
);
$stmt->execute($win);
$totals = $stmt->fetch();

$stmt = db()->prepare(
    "SELECT v.business_name, COUNT(DISTINCT o.order_id) AS orders, SUM(oi.quantity) AS units, SUM(oi.subtotal) AS revenue
     FROM orders o
     JOIN vendors v      ON v.vendor_id = o.vendor_id
     JOIN order_items oi ON oi.order_id = o.order_id
     WHERE o.status IN " . SALE_STATUSES . " AND o.created_at >= ? AND o.created_at < ?
     GROUP BY v.vendor_id, v.business_name ORDER BY revenue DESC"
);
$stmt->execute($win);
$byVendor = $stmt->fetchAll();

$stmt = db()->prepare(
    "SELECT c.name, SUM(oi.quantity) AS units, SUM(oi.subtotal) AS revenue
     FROM orders o
     JOIN order_items oi ON oi.order_id = o.order_id
     JOIN products p     ON p.product_id = oi.product_id
     JOIN categories c   ON c.category_id = p.category_id
     WHERE o.status IN " . SALE_STATUSES . " AND o.created_at >= ? AND o.created_at < ?
     GROUP BY c.category_id, c.name ORDER BY revenue DESC"
);
$stmt->execute($win);
$byCategory = $stmt->fetchAll();

$area = 'admin';
$pageTitle = 'Platform reports';
require __DIR__ . '/../includes/header.php';
?>
<h1>Platform reports</h1>
<?php report_filter_form($range); ?>

<div class="stats">
    <div class="stat"><span class="stat-num"><?= (int) $totals['orders'] ?></span><span>Confirmed orders</span></div>
    <div class="stat"><span class="stat-num"><?= (int) $totals['units'] ?></span><span>Units sold</span></div>
    <div class="stat"><span class="stat-num"><?= e(money($totals['revenue'])) ?></span><span>Revenue</span></div>
</div>

<div class="two-col">
    <section class="section">
        <h2>Sales by vendor</h2>
        <?php if ($byVendor): ?>
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">Vendor</th><th scope="col">Orders</th><th scope="col">Units</th><th scope="col">Revenue</th></tr></thead>
            <tbody><?php foreach ($byVendor as $r): ?>
                <tr><td><?= e($r['business_name']) ?></td><td><?= (int) $r['orders'] ?></td><td><?= (int) $r['units'] ?></td><td><?= e(money($r['revenue'])) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
        <?php else: ?><p class="empty">No confirmed sales in this period.</p><?php endif; ?>
    </section>
    <section class="section">
        <h2>Sales by category</h2>
        <?php if ($byCategory): ?>
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">Category</th><th scope="col">Units</th><th scope="col">Revenue</th></tr></thead>
            <tbody><?php foreach ($byCategory as $r): ?>
                <tr><td><?= e($r['name']) ?></td><td><?= (int) $r['units'] ?></td><td><?= e(money($r['revenue'])) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
        <?php else: ?><p class="empty">No confirmed sales in this period.</p><?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
