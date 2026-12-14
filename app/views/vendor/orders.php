<h1>Orders</h1>

<form method="get" class="filter-bar" aria-label="Filter orders">
    <div><label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All orders</option>
            <?php foreach ($statuses as $s): ?>
                <option value="<?= e($s) ?>"<?= $filter === $s ? ' selected' : '' ?>><?= e(ucfirst($s)) ?></option>
            <?php endforeach; ?>
        </select></div>
    <button class="btn" type="submit">Filter</button>
</form>

<?php if ($orders): ?>
<div class="table-wrap"><table>
    <caption class="sr-only">Orders for your products</caption>
    <thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Items</th><th scope="col">Method</th><th scope="col">Total</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
        <tr>
            <td>#<?= (int) $o['order_id'] ?><br><span class="muted small"><?= e(date('d M Y', strtotime($o['created_at']))) ?></span></td>
            <td><?= e($o['full_name']) ?><br><span class="muted small"><?= e($o['phone']) ?></span></td>
            <td><?php foreach ($items[$o['order_id']] ?? [] as $it): ?><?= (int) $it['quantity'] ?> &times; <?= e($it['title']) ?><br><?php endforeach; ?></td>
            <td><?= e(ucfirst($o['delivery_method'])) ?><?php if ($o['delivery_address']): ?><br><span class="muted small"><?= e($o['delivery_address']) ?></span><?php endif; ?></td>
            <td><?= e(money($o['total_amount'])) ?></td>
            <td><?= status_badge($o['status'], $o['delivery_method']) ?></td>
            <td class="row-actions">
            <?php foreach (vendor_transitions($o['status'], $o['delivery_method']) as $to => $label): ?>
                <form method="post"<?= $to === 'discarded' ? ' data-confirm="Discard order #' . (int) $o['order_id'] . '? The customer will be notified."' : '' ?>>
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= (int) $o['order_id'] ?>">
                    <input type="hidden" name="to" value="<?= e($to) ?>">
                    <button class="btn btn-small<?= $to === 'discarded' ? ' btn-danger' : '' ?>" type="submit"><?= e($label) ?></button>
                </form>
            <?php endforeach; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php else: ?>
    <p class="empty">No orders found.</p>
<?php endif; ?>
