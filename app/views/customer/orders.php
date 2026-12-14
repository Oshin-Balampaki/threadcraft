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
