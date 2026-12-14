<?php
// Order tracking - the query filters on user_id too, so customers can only open their own orders (prevents IDOR).
require_once __DIR__ . '/includes/functions.php';

$uid = require_customer_login();
$id  = (int) ($_GET['id'] ?? 0);

$stmt = db()->prepare(
    'SELECT o.*, v.business_name, v.address AS vendor_address
     FROM orders o JOIN vendors v ON v.vendor_id = o.vendor_id
     WHERE o.order_id = ? AND o.user_id = ?'
);
$stmt->execute([$id, $uid]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    flash('error', 'Order not found.');
    redirect('orders.php');
}

$stmt = db()->prepare(
    'SELECT oi.*, p.title, p.image_url FROM order_items oi
     JOIN products p ON p.product_id = oi.product_id WHERE oi.order_id = ?'
);
$stmt->execute([$id]);
$items = $stmt->fetchAll();

$steps = $order['delivery_method'] === 'collection'
    ? ['pending', 'accepted', 'ready', 'delivered']
    : ['pending', 'accepted', 'ready', 'shipped', 'delivered'];
$currentIdx = array_search($order['status'], $steps, true);

$pageTitle = 'Order #' . $order['order_id'];
require __DIR__ . '/includes/header.php';
?>
<nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?= e(url('orders.php')) ?>">My orders</a> / Order #<?= (int) $order['order_id'] ?></nav>
<h1>Order #<?= (int) $order['order_id'] ?> <?= status_badge($order['status'], $order['delivery_method']) ?></h1>
<p class="muted">Placed <?= e(date('d M Y, H:i', strtotime($order['created_at']))) ?> from <strong><?= e($order['business_name']) ?></strong>
   &middot; <?= e(ucfirst($order['delivery_method'])) ?> &middot; Cash on delivery</p>

<?php if ($order['status'] === 'discarded'): ?>
    <div class="alert alert-error" role="alert">The vendor could not fulfil this order. No payment is due.</div>
<?php else: ?>
    <ol class="tracker" aria-label="Order progress">
    <?php foreach ($steps as $i => $s): ?>
        <li class="<?= $i < $currentIdx ? 'done' : ($i === $currentIdx ? 'current' : '') ?>"<?= $i === $currentIdx ? ' aria-current="step"' : '' ?>>
            <?= e(status_label($s, $order['delivery_method'])) ?>
        </li>
    <?php endforeach; ?>
    </ol>
<?php endif; ?>

<div class="table-wrap"><table>
    <caption class="sr-only">Items in this order</caption>
    <thead><tr><th scope="col">Product</th><th scope="col">Price</th><th scope="col">Qty</th><th scope="col">Subtotal</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
        <tr>
            <td class="cell-product"><img src="<?= e(image_src($it['image_url'])) ?>" alt="" width="56" height="56"><span><?= e($it['title']) ?></span></td>
            <td><?= e(money($it['unit_price'])) ?></td>
            <td><?= (int) $it['quantity'] ?></td>
            <td><?= e(money($it['subtotal'])) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th scope="row" colspan="3">Total</th><td><strong><?= e(money($order['total_amount'])) ?></strong></td></tr></tfoot>
</table></div>

<p class="muted">
    <?php if ($order['delivery_method'] === 'delivery'): ?>
        Delivering to: <?= e($order['delivery_address']) ?>
    <?php else: ?>
        Collect from: <?= e($order['business_name']) ?>, <?= e($order['vendor_address']) ?>
    <?php endif; ?>
</p>
<?php require __DIR__ . '/includes/footer.php'; ?>
