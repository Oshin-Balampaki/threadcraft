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
