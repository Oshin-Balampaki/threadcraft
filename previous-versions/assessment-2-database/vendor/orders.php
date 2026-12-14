<?php
// Vendor order management - accept / discard requests and move orders through the status flow.
require_once __DIR__ . '/../includes/functions.php';

$vid = require_vendor_login();

if (is_post()) {
    verify_csrf();
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $newStatus = (string) ($_POST['to'] ?? '');

    $pdo = db();
    try {
        $pdo->beginTransaction();

        // Lock the row; filtering by vendor_id stops a vendor touching someone else's order.
        $stmt = $pdo->prepare('SELECT status, delivery_method FROM orders WHERE order_id = ? AND vendor_id = ? FOR UPDATE');
        $stmt->execute([$orderId, $vid]);
        $order = $stmt->fetch();

        if (!$order || !array_key_exists($newStatus, vendor_transitions($order['status'], $order['delivery_method']))) {
            $pdo->rollBack();
            flash('error', 'That change is not allowed for this order.');
        } else {
            $pdo->prepare('UPDATE orders SET status = ? WHERE order_id = ? AND vendor_id = ?')
                ->execute([$newStatus, $orderId, $vid]);

            if ($newStatus === 'discarded') {
                // Put the reserved stock back on the shelf.
                $pdo->prepare(
                    'UPDATE products p JOIN order_items oi ON oi.product_id = p.product_id
                     SET p.stock = p.stock + oi.quantity WHERE oi.order_id = ?'
                )->execute([$orderId]);
            }
            $pdo->commit();
            flash('success', 'Order #' . $orderId . ' is now: ' . status_label($newStatus, $order['delivery_method']) . '.');
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Order update failed: ' . $e->getMessage());
        flash('error', 'Sorry, the order could not be updated.');
    }
    redirect('vendor/orders.php' . (isset($_GET['status']) ? '?status=' . urlencode((string) $_GET['status']) : ''));
}

$statuses = ['pending', 'accepted', 'ready', 'shipped', 'delivered', 'discarded'];
$filter   = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';

$sql = 'SELECT o.*, u.full_name, u.phone FROM orders o JOIN users u ON u.user_id = o.user_id WHERE o.vendor_id = ?';
$params = [$vid];
if ($filter !== '') {
    $sql .= ' AND o.status = ?';
    $params[] = $filter;
}
$stmt = db()->prepare($sql . ' ORDER BY o.created_at DESC');
$stmt->execute($params);
$orders = $stmt->fetchAll();

$items = [];
if ($orders) {
    $ids = array_column($orders, 'order_id');
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(
        "SELECT oi.*, p.title FROM order_items oi JOIN products p ON p.product_id = oi.product_id
         WHERE oi.order_id IN ($in)"
    );
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $row) {
        $items[$row['order_id']][] = $row;
    }
}

$area = 'vendor';
$pageTitle = 'Orders';
require __DIR__ . '/../includes/header.php';
?>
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
<?php require __DIR__ . '/../includes/footer.php'; ?>
