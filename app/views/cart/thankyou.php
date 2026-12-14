<section class="empty thanks">
    <h1>Thank you for your order!</h1>
    <p class="lead">Your order has been sent to the vendor<?= count($orders) > 1 ? 's' : '' ?>. Pay by cash when it arrives.</p>
    <?php foreach ($orders as $o): ?>
        <p>Order <strong>#<?= (int) $o['order_id'] ?></strong> from <?= e($o['business_name']) ?> &mdash; <?= e(money($o['total_amount'])) ?>
           &mdash; <a href="<?= e(url('order.php?id=' . $o['order_id'])) ?>">Track order</a></p>
    <?php endforeach; ?>
    <p><a class="btn" href="<?= e(url('products.php')) ?>">Continue shopping</a></p>
</section>
