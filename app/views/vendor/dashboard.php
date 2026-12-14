<h1><?= e($vendorName) ?></h1>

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
