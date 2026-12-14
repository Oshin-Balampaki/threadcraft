<h1>Reports</h1>
<?php report_filter_form($range); ?>

<div class="stats">
    <div class="stat"><span class="stat-num"><?= $added ?></span><span>Products added</span></div>
    <div class="stat"><span class="stat-num"><?= (int) $sold['units'] ?></span><span>Products sold</span></div>
    <div class="stat"><span class="stat-num"><?= e(money($sold['revenue'])) ?></span><span>Sales revenue</span></div>
</div>

<div class="two-col">
    <section class="section">
        <h2>Items sold</h2>
        <?php if ($soldItems): ?>
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">Product</th><th scope="col">Units</th><th scope="col">Revenue</th></tr></thead>
            <tbody><?php foreach ($soldItems as $s): ?>
                <tr><td><?= e($s['title']) ?></td><td><?= (int) $s['units'] ?></td><td><?= e(money($s['revenue'])) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
        <?php else: ?><p class="empty">No sales in this period.</p><?php endif; ?>
    </section>

    <section class="section">
        <h2>Most viewed products</h2>
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">Product</th><th scope="col">Views</th></tr></thead>
            <tbody><?php foreach ($mostViewed as $m): ?>
                <tr><td><?= e($m['title']) ?></td><td><?= (int) $m['views'] ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
        <p class="muted small">View counts are all-time totals.</p>
    </section>
</div>

<section class="section">
    <h2>Transaction report</h2>
    <?php if ($transactions): ?>
    <div class="table-wrap"><table>
        <caption class="sr-only">All transactions in the selected period</caption>
        <thead><tr><th scope="col">Order</th><th scope="col">Date</th><th scope="col">Customer</th><th scope="col">Total</th><th scope="col">Status</th></tr></thead>
        <tbody><?php foreach ($transactions as $t): ?>
            <tr>
                <td>#<?= (int) $t['order_id'] ?></td>
                <td><?= e(date('d M Y, H:i', strtotime($t['created_at']))) ?></td>
                <td><?= e($t['full_name']) ?></td>
                <td><?= e(money($t['total_amount'])) ?></td>
                <td><?= status_badge($t['status'], $t['delivery_method']) ?></td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php else: ?><p class="empty">No transactions in this period.</p><?php endif; ?>
</section>
