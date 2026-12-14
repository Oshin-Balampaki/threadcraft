<h1>Platform reports</h1>
<?php report_filter_form($range); ?>

<div class="stats">
    <div class="stat"><span class="stat-num"><?= (int) $totals['orders'] ?></span><span>Confirmed orders</span></div>
    <div class="stat"><span class="stat-num"><?= (int) $totals['units'] ?></span><span>Units sold</span></div>
    <div class="stat"><span class="stat-num"><?= e(money($totals['revenue'])) ?></span><span>Revenue</span></div>
</div>

<div class="two-col">
    <section class="section">
        <h2>Sales by vendor</h2>
        <?php if ($byVendor): ?>
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">Vendor</th><th scope="col">Orders</th><th scope="col">Units</th><th scope="col">Revenue</th></tr></thead>
            <tbody><?php foreach ($byVendor as $r): ?>
                <tr><td><?= e($r['business_name']) ?></td><td><?= (int) $r['orders'] ?></td><td><?= (int) $r['units'] ?></td><td><?= e(money($r['revenue'])) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
        <?php else: ?><p class="empty">No confirmed sales in this period.</p><?php endif; ?>
    </section>
    <section class="section">
        <h2>Sales by category</h2>
        <?php if ($byCategory): ?>
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">Category</th><th scope="col">Units</th><th scope="col">Revenue</th></tr></thead>
            <tbody><?php foreach ($byCategory as $r): ?>
                <tr><td><?= e($r['name']) ?></td><td><?= (int) $r['units'] ?></td><td><?= e(money($r['revenue'])) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
        <?php else: ?><p class="empty">No confirmed sales in this period.</p><?php endif; ?>
    </section>
</div>
