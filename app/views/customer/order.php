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
