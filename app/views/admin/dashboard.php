<h1>Platform overview</h1>
<div class="stats">
    <div class="stat"><span class="stat-num"><?= (int) $counts['customers'] ?></span><span>Customers</span></div>
    <div class="stat"><span class="stat-num"><?= (int) $counts['vendors'] ?></span><span>Vendors</span></div>
    <div class="stat"><span class="stat-num"><?= (int) $counts['products'] ?></span><span>Active products</span></div>
    <div class="stat"><span class="stat-num"><?= (int) $counts['orders'] ?></span><span>Total orders</span></div>
    <div class="stat"><span class="stat-num"><?= e(money($counts['revenue'])) ?></span><span>Confirmed sales</span></div>
</div>

<div class="two-col">
    <section class="section">
        <h2>Vendor performance</h2>
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">Vendor</th><th scope="col">Orders</th><th scope="col">Revenue</th></tr></thead>
            <tbody><?php foreach ($topVendors as $v): ?>
                <tr><td><?= e($v['business_name']) ?></td><td><?= (int) $v['orders'] ?></td><td><?= e(money($v['revenue'])) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </section>
    <section class="section">
        <h2>Latest orders</h2>
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Vendor</th><th scope="col">Status</th></tr></thead>
            <tbody><?php foreach ($recent as $o): ?>
                <tr><td>#<?= (int) $o['order_id'] ?></td><td><?= e($o['full_name']) ?></td><td><?= e($o['business_name']) ?></td><td><?= status_badge($o['status'], $o['delivery_method']) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </section>
</div>
