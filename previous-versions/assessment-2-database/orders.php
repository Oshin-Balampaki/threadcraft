<?php
// Customer order history - SELECT with a subquery for item counts.
require_once __DIR__ . '/includes/functions.php';

$uid = require_customer_login();

$stmt = db()->prepare(
    'SELECT o.*, v.business_name,
            (SELECT SUM(quantity) FROM order_items WHERE order_id = o.order_id) AS items
     FROM orders o JOIN vendors v ON v.vendor_id = o.vendor_id
     WHERE o.user_id = ? ORDER BY o.created_at DESC'
);
$stmt->execute([$uid]);
$orders = $stmt->fetchAll();

$pageTitle = 'My orders';
require __DIR__ . '/includes/header.php';
?>
<h1>My orders</h1>
<?php if ($orders): ?>
<div class="table-wrap"><table>
    <caption class="sr-only">Your orders</caption>
    <thead><tr><th scope="col">Order</th><th scope="col">Date</th><th scope="col">Vendor</th><th scope="col">Items</th><th scope="col">Method</th><th scope="col">Total</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Track</span></th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
        <tr>
            <td>#<?= (int) $o['order_id'] ?></td>
            <td><?= e(date('d M Y, H:i', strtotime($o['created_at']))) ?></td>
            <td><?= e($o['business_name']) ?></td>
            <td><?= (int) $o['items'] ?></td>
            <td><?= e(ucfirst($o['delivery_method'])) ?></td>
            <td><?= e(money($o['total_amount'])) ?></td>
            <td><?= status_badge($o['status'], $o['delivery_method']) ?></td>
            <td><a href="<?= e(url('order.php?id=' . $o['order_id'])) ?>">Track order</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php else: ?>
    <div class="empty"><p>No orders yet.</p><a class="btn" href="<?= e(url('products.php')) ?>">Start shopping</a></div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
