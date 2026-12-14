<?php
// Admin product moderation - UPDATE a product's status (activate / deactivate).
require_once __DIR__ . '/../includes/functions.php';

require_admin_login();

if (is_post()) {
    verify_csrf();
    $pid = (int) ($_POST['product_id'] ?? 0);
    $to  = ($_POST['to'] ?? '') === 'active' ? 'active' : 'inactive';

    $stmt = db()->prepare("UPDATE products SET status = ? WHERE product_id = ? AND status <> 'deleted'");
    $stmt->execute([$to, $pid]);
    flash($stmt->rowCount() ? 'success' : 'error',
          $stmt->rowCount() ? 'Product #' . $pid . ' is now ' . $to . '.' : 'No change was made.');
    redirect('admin/products.php');
}

$products = db()->query(
    "SELECT p.*, c.name AS category, v.business_name
     FROM products p JOIN categories c ON c.category_id = p.category_id JOIN vendors v ON v.vendor_id = p.vendor_id
     WHERE p.status <> 'deleted' ORDER BY v.business_name, p.title"
)->fetchAll();

$area = 'admin';
$pageTitle = 'Manage products';
require __DIR__ . '/../includes/header.php';
?>
<h1>All products</h1>
<div class="table-wrap"><table>
    <caption class="sr-only">Every product on the platform</caption>
    <thead><tr><th scope="col">Product</th><th scope="col">Vendor</th><th scope="col">Category</th><th scope="col">Price</th><th scope="col">Stock</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
    <tbody>
    <?php foreach ($products as $p): ?>
        <tr>
            <td class="cell-product"><img src="<?= e(image_src($p['image_url'])) ?>" alt="" width="56" height="56"><span><?= e($p['title']) ?></span></td>
            <td><?= e($p['business_name']) ?></td>
            <td><?= e($p['category']) ?></td>
            <td><?= e(money($p['price'])) ?></td>
            <td><?= (int) $p['stock'] ?></td>
            <td><span class="badge badge-<?= $p['status'] === 'active' ? 'delivered' : 'discarded' ?>"><?= e(ucfirst($p['status'])) ?></span></td>
            <td>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
                    <input type="hidden" name="to" value="<?= $p['status'] === 'active' ? 'inactive' : 'active' ?>">
                    <button class="btn btn-small<?= $p['status'] === 'active' ? ' btn-danger' : '' ?>" type="submit"><?= $p['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
