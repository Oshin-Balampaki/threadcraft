<?php
// Vendor dashboard - every query is filtered by the vendor_id stored in the session.
require_once __DIR__ . '/../includes/functions.php';

$vid = require_vendor_login();

$stmt = db()->prepare(
    "SELECT COUNT(*) AS products, COALESCE(SUM(stock), 0) AS stock
     FROM products WHERE vendor_id = ? AND status <> 'deleted'"
);
$stmt->execute([$vid]);
$prod = $stmt->fetch();

$stmt = db()->prepare(
    "SELECT SUM(status = 'pending') AS pending,
            COALESCE(SUM(CASE WHEN status IN " . SALE_STATUSES . " THEN total_amount END), 0) AS revenue
     FROM orders WHERE vendor_id = ?"
);
$stmt->execute([$vid]);
$ord = $stmt->fetch();

$stmt = db()->prepare(
    "SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi
     JOIN orders o ON o.order_id = oi.order_id
     WHERE o.vendor_id = ? AND o.status IN " . SALE_STATUSES
);
$stmt->execute([$vid]);
$unitsSold = (int) $stmt->fetchColumn();

$stmt = db()->prepare(
    'SELECT o.*, u.full_name FROM orders o JOIN users u ON u.user_id = o.user_id
     WHERE o.vendor_id = ? ORDER BY o.created_at DESC LIMIT 5'
);
$stmt->execute([$vid]);
$recent = $stmt->fetchAll();

$area = 'vendor';
$pageTitle = 'Vendor dashboard';
require __DIR__ . '/../includes/header.php';
?>
<h1><?= e($_SESSION['vendor_name']) ?></h1>

<div class="stats">
    <div class="stat"><span class="stat-num"><?= (int) $prod['products'] ?></span><span>Products listed</span></div>
    <div class="stat"><span class="stat-num"><?= $unitsSold ?></span><span>Units sold</span></div>
    <div class="stat"><span class="stat-num"><?= (int) $ord['pending'] ?></span><span>Orders to review</span></div>
    <div class="stat"><span class="stat-num"><?= e(money($ord['revenue'])) ?></span><span>Sales revenue</span></div>
</div>

<p class="actions">
    <a class="btn" href="<?= e(url('vendor/product_form.php')) ?>">+ Add product</a>
    <a class="btn btn-ghost" href="<?= e(url('vendor/orders.php')) ?>">Manage orders</a>
    <a class="btn btn-ghost" href="<?= e(url('vendor/reports.php')) ?>">View reports</a>
</p>

<section class="section">
    <h2>Recent orders</h2>
    <?php if ($recent): ?>
    <div class="table-wrap"><table>
        <thead><tr><th scope="col">Order</th><th scope="col">Date</th><th scope="col">Customer</th><th scope="col">Total</th><th scope="col">Status</th></tr></thead>
        <tbody>
        <?php foreach ($recent as $o): ?>
            <tr>
                <td>#<?= (int) $o['order_id'] ?></td>
                <td><?= e(date('d M Y, H:i', strtotime($o['created_at']))) ?></td>
                <td><?= e($o['full_name']) ?></td>
                <td><?= e(money($o['total_amount'])) ?></td>
                <td><?= status_badge($o['status'], $o['delivery_method']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php else: ?><p class="empty">No orders yet.</p><?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
