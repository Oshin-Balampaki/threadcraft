<?php
// Customer report - totals + transaction list for a daily / weekly / monthly / custom date range.
require_once __DIR__ . '/includes/functions.php';

$uid   = require_customer_login();
$range = report_range();

$stmt = db()->prepare(
    "SELECT COUNT(DISTINCT o.order_id) AS orders,
            COALESCE(SUM(oi.quantity), 0) AS products,
            COALESCE(SUM(oi.subtotal), 0) AS spent
     FROM orders o JOIN order_items oi ON oi.order_id = o.order_id
     WHERE o.user_id = ? AND o.status <> 'discarded'
       AND o.created_at >= ? AND o.created_at < ?"
);
$stmt->execute([$uid, $range['from'], $range['to_exclusive']]);
$totals = $stmt->fetch();

$stmt = db()->prepare(
    'SELECT o.*, v.business_name,
            (SELECT SUM(quantity) FROM order_items WHERE order_id = o.order_id) AS items
     FROM orders o JOIN vendors v ON v.vendor_id = o.vendor_id
     WHERE o.user_id = ? AND o.created_at >= ? AND o.created_at < ?
     ORDER BY o.created_at DESC'
);
$stmt->execute([$uid, $range['from'], $range['to_exclusive']]);
$transactions = $stmt->fetchAll();

$pageTitle = 'My reports';
require __DIR__ . '/includes/header.php';
?>
<h1>My reports</h1>
<?php report_filter_form($range); ?>

<div class="stats">
    <div class="stat"><span class="stat-num"><?= (int) $totals['products'] ?></span><span>Total products ordered</span></div>
    <div class="stat"><span class="stat-num"><?= (int) $totals['orders'] ?></span><span>Orders placed</span></div>
    <div class="stat"><span class="stat-num"><?= e(money($totals['spent'])) ?></span><span>Total spent</span></div>
</div>

<section class="section">
    <h2>Transaction report</h2>
    <?php if ($transactions): ?>
    <div class="table-wrap"><table>
        <caption class="sr-only">Transactions in the selected period</caption>
        <thead><tr><th scope="col">Order</th><th scope="col">Date</th><th scope="col">Vendor</th><th scope="col">Items</th><th scope="col">Total</th><th scope="col">Status</th></tr></thead>
        <tbody>
        <?php foreach ($transactions as $t): ?>
            <tr>
                <td><a href="<?= e(url('order.php?id=' . $t['order_id'])) ?>">#<?= (int) $t['order_id'] ?></a></td>
                <td><?= e(date('d M Y, H:i', strtotime($t['created_at']))) ?></td>
                <td><?= e($t['business_name']) ?></td>
                <td><?= (int) $t['items'] ?></td>
                <td><?= e(money($t['total_amount'])) ?></td>
                <td><?= status_badge($t['status'], $t['delivery_method']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php else: ?>
        <p class="empty">No transactions in this period.</p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
