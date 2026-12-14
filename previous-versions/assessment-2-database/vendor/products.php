<?php
// Vendor product list - SELECT own products, DELETE (or soft-delete) on request.
require_once __DIR__ . '/../includes/functions.php';

$vid = require_vendor_login();

if (is_post()) {
    verify_csrf();
    $pid = (int) ($_POST['product_id'] ?? 0);

    $stmt = db()->prepare('SELECT title FROM products WHERE product_id = ? AND vendor_id = ?');
    $stmt->execute([$pid, $vid]);                 // ownership check
    $title = $stmt->fetchColumn();

    if ($title === false) {
        flash('error', 'Product not found.');
    } else {
        $stmt = db()->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = ?');
        $stmt->execute([$pid]);

        if ((int) $stmt->fetchColumn() === 0) {
            // Never ordered: safe to remove the row completely.
            db()->prepare('DELETE FROM products WHERE product_id = ? AND vendor_id = ?')->execute([$pid, $vid]);
            flash('success', '"' . $title . '" was deleted.');
        } else {
            // Has order history: hide it instead, so past orders stay intact.
            db()->prepare("UPDATE products SET status = 'deleted' WHERE product_id = ? AND vendor_id = ?")->execute([$pid, $vid]);
            flash('success', '"' . $title . '" was removed from the store (kept in order history).');
        }
    }
    redirect('vendor/products.php');
}

$stmt = db()->prepare(
    "SELECT p.*, c.name AS category FROM products p
     JOIN categories c ON c.category_id = p.category_id
     WHERE p.vendor_id = ? AND p.status <> 'deleted' ORDER BY p.created_at DESC, p.product_id DESC"
);
$stmt->execute([$vid]);
$products = $stmt->fetchAll();

$area = 'vendor';
$pageTitle = 'My products';
require __DIR__ . '/../includes/header.php';
?>
<div class="title-row">
    <h1>My products</h1>
    <a class="btn" href="<?= e(url('vendor/product_form.php')) ?>">+ Add product</a>
</div>

<?php if ($products): ?>
<div class="table-wrap"><table>
    <caption class="sr-only">Products you have added</caption>
    <thead><tr><th scope="col">Product</th><th scope="col">Category</th><th scope="col">Price</th><th scope="col">Stock</th><th scope="col">Views</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($products as $p): ?>
        <tr>
            <td class="cell-product"><img src="<?= e(image_src($p['image_url'])) ?>" alt="" width="56" height="56"><span><?= e($p['title']) ?></span></td>
            <td><?= e($p['category']) ?></td>
            <td><?= e(money($p['price'])) ?></td>
            <td><?= (int) $p['stock'] ?></td>
            <td><?= (int) $p['views'] ?></td>
            <td><span class="badge badge-<?= $p['status'] === 'active' ? 'delivered' : 'discarded' ?>"><?= e(ucfirst($p['status'])) ?></span></td>
            <td class="row-actions">
                <a class="btn btn-small btn-ghost" href="<?= e(url('vendor/product_form.php?id=' . $p['product_id'])) ?>">Edit</a>
                <form method="post" data-confirm="Delete &quot;<?= e($p['title']) ?>&quot;?">
                    <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
                    <button class="btn btn-small btn-danger" type="submit">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php else: ?>
    <div class="empty"><p>You have not added any products yet.</p><a class="btn" href="<?= e(url('vendor/product_form.php')) ?>">Add your first product</a></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
