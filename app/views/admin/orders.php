<h1>All orders</h1>
<form method="get" class="filter-bar" aria-label="Filter orders">
    <div><label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All orders</option>
            <?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>"<?= $filter === $s ? ' selected' : '' ?>><?= e(ucfirst($s)) ?></option><?php endforeach; ?>
        </select></div>
    <button class="btn" type="submit">Filter</button>
</form>

<div class="table-wrap"><table>
    <caption class="sr-only">Orders across all vendors</caption>
    <thead><tr><th scope="col">Order</th><th scope="col">Date</th><th scope="col">Customer</th><th scope="col">Vendor</th><th scope="col">Items</th><th scope="col">Total</th><th scope="col">Status</th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
        <tr>
            <td>#<?= (int) $o['order_id'] ?></td>
            <td><?= e(date('d M Y, H:i', strtotime($o['created_at']))) ?></td>
            <td><?= e($o['full_name']) ?></td>
            <td><?= e($o['business_name']) ?></td>
            <td><?= (int) $o['items'] ?></td>
            <td><?= e(money($o['total_amount'])) ?></td>
            <td><?= status_badge($o['status'], $o['delivery_method']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php if (!$orders): ?><p class="empty">No orders found.</p><?php endif; ?>
