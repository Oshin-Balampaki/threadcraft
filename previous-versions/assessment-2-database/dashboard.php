<?php
// Customer dashboard - aggregate SELECT queries (COUNT / SUM) for the logged-in customer.
require_once __DIR__ . '/includes/functions.php';

$uid = require_customer_login();

$stmt = db()->prepare(
    "SELECT COUNT(*) AS orders,
            SUM(status IN ('pending','accepted','ready','shipped')) AS active,
            COALESCE(SUM(CASE WHEN status <> 'discarded' THEN total_amount END), 0) AS spent
     FROM orders WHERE user_id = ?"
);
$stmt->execute([$uid]);
$stats = $stmt->fetch();

$stmt = db()->prepare(
    "SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi
     JOIN orders o ON o.order_id = oi.order_id
     WHERE o.user_id = ? AND o.status <> 'discarded'"
);
$stmt->execute([$uid]);
$itemsOrdered = (int) $stmt->fetchColumn();

$stmt = db()->prepare(
    'SELECT o.*, v.business_name FROM orders o JOIN vendors v ON v.vendor_id = o.vendor_id
     WHERE o.user_id = ? ORDER BY o.created_at DESC LIMIT 5'
);
$stmt->execute([$uid]);
$recent = $stmt->fetchAll();

$pageTitle = 'My account';
require __DIR__ . '/includes/header.php';
?>
<h1>Hello, <?= e($_SESSION['user_name'] ?? 'there') ?></h1>

<div class="stats">
    <div class="stat"><span class="stat-num"><?= (int) $stats['orders'] ?></span><span>Total orders</span></div>
    <div class="stat"><span class="stat-num"><?= (int) $stats['active'] ?></span><span>In progress</span></div>
    <div class="stat"><span class="stat-num"><?= $itemsOrdered ?></span><span>Products ordered</span></div>
    <div class="stat"><span class="stat-num"><?= e(money($stats['spent'])) ?></span><span>Total spent</span></div>
</div>

<p class="actions">
    <a class="btn" href="<?= e(url('orders.php')) ?>">My orders</a>
    <a class="btn btn-ghost" href="<?= e(url('reports.php')) ?>">My reports</a>
    <a class="btn btn-ghost" href="<?= e(url('profile.php')) ?>">Edit profile</a>
    <a class="btn btn-ghost" href="<?= e(url('products.php')) ?>">Keep shopping</a>
</p>

<section class="section">
    <h2>Recent orders</h2>
    <?php if ($recent): ?>
    <div class="table-wrap"><table>
        <thead><tr><th scope="col">Order</th><th scope="col">Date</th><th scope="col">Vendor</th><th scope="col">Total</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Track</span></th></tr></thead>
        <tbody>
        <?php foreach ($recent as $o): ?>
            <tr>
                <td>#<?= (int) $o['order_id'] ?></td>
                <td><?= e(date('d M Y', strtotime($o['created_at']))) ?></td>
                <td><?= e($o['business_name']) ?></td>
                <td><?= e(money($o['total_amount'])) ?></td>
                <td><?= status_badge($o['status'], $o['delivery_method']) ?></td>
                <td><a href="<?= e(url('order.php?id=' . $o['order_id'])) ?>">Track</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php else: ?>
        <p class="empty">You have not placed any orders yet. <a href="<?= e(url('products.php')) ?>">Start shopping</a></p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
