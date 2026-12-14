<?php
// Confirmation page after checkout (uses the order ids kept in $_SESSION).
require_once __DIR__ . '/includes/functions.php';

$uid = require_customer_login();
$ids = array_map('intval', $_SESSION['last_orders'] ?? []);

$orders = [];
if ($ids) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(
        "SELECT o.*, v.business_name FROM orders o JOIN vendors v ON v.vendor_id = o.vendor_id
         WHERE o.order_id IN ($in) AND o.user_id = ? ORDER BY o.order_id"
    );
    $stmt->execute([...$ids, $uid]);
    $orders = $stmt->fetchAll();
}

$pageTitle = 'Thank you';
require __DIR__ . '/includes/header.php';
?>
<section class="empty thanks">
    <h1>Thank you for your order!</h1>
    <p class="lead">Your order has been sent to the vendor<?= count($orders) > 1 ? 's' : '' ?>. Pay by cash when it arrives.</p>
    <?php foreach ($orders as $o): ?>
        <p>Order <strong>#<?= (int) $o['order_id'] ?></strong> from <?= e($o['business_name']) ?> &mdash; <?= e(money($o['total_amount'])) ?>
           &mdash; <a href="<?= e(url('order.php?id=' . $o['order_id'])) ?>">Track order</a></p>
    <?php endforeach; ?>
    <p><a class="btn" href="<?= e(url('products.php')) ?>">Continue shopping</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
