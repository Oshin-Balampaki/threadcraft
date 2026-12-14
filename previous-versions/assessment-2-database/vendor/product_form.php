<?php
// Add / edit product - INSERT (new) or UPDATE (existing, only if it belongs to this vendor).
require_once __DIR__ . '/../includes/functions.php';

$vid = require_vendor_login();
$id  = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$product = ['title' => '', 'description' => '', 'price' => '', 'stock' => '', 'category_id' => '', 'image_url' => '', 'status' => 'active'];

if ($id > 0) {
    $stmt = db()->prepare("SELECT * FROM products WHERE product_id = ? AND vendor_id = ? AND status <> 'deleted'");
    $stmt->execute([$id, $vid]);
    $found = $stmt->fetch();
    if (!$found) {
        flash('error', 'Product not found.');
        redirect('vendor/products.php');
    }
    $product = $found;
}

$categories = db()->query('SELECT category_id, name FROM categories ORDER BY name')->fetchAll();
$errors = [];

if (is_post()) {
    verify_csrf();
    $product['title']       = post_str('title', 120);
    $product['description'] = post_str('description', 2000);
    $product['price']       = post_str('price', 12);
    $product['stock']       = post_str('stock', 6);
    $product['category_id'] = (int) ($_POST['category_id'] ?? 0);
    $product['image_url']   = post_str('image_url', 255);
    $product['status']      = ($_POST['status'] ?? '') === 'inactive' ? 'inactive' : 'active';

    $validCategory = in_array($product['category_id'], array_map('intval', array_column($categories, 'category_id')), true);
    $image = $product['image_url'] !== '' ? $product['image_url'] : 'assets/img/placeholder.svg';

    if (mb_strlen($product['title']) < 3)                                   $errors[] = 'Title must be at least 3 characters.';
    if (mb_strlen($product['description']) < 10)                            $errors[] = 'Please write a description of at least 10 characters.';
    if (!is_numeric($product['price']) || (float) $product['price'] <= 0)   $errors[] = 'Price must be a number greater than 0.';
    if (!ctype_digit($product['stock']))                                    $errors[] = 'Stock must be a whole number (0 or more).';
    if (!$validCategory)                                                    $errors[] = 'Please choose a category.';
    if (!preg_match('#^(https?://|assets/img/)#i', $image))                 $errors[] = 'Image must be a web link (https://...) or leave it blank.';

    if (!$errors) {
        if ($id > 0) {
            db()->prepare(
                'UPDATE products SET category_id = ?, title = ?, description = ?, price = ?, stock = ?, image_url = ?, status = ?
                 WHERE product_id = ? AND vendor_id = ?'
            )->execute([$product['category_id'], $product['title'], $product['description'], $product['price'],
                        $product['stock'], $image, $product['status'], $id, $vid]);
            flash('success', '"' . $product['title'] . '" was updated.');
        } else {
            db()->prepare(
                'INSERT INTO products (vendor_id, category_id, title, description, price, stock, image_url, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$vid, $product['category_id'], $product['title'], $product['description'], $product['price'],
                        $product['stock'], $image, $product['status']]);
            flash('success', '"' . $product['title'] . '" was added to your store.');
        }
        redirect('vendor/products.php');
    }
}

$area = 'vendor';
$pageTitle = $id > 0 ? 'Edit product' : 'Add product';
require __DIR__ . '/../includes/header.php';
?>
<h1><?= e($pageTitle) ?></h1>
<?php foreach ($errors as $err): ?><div class="alert alert-error" role="alert"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" class="panel form-stack narrow" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">

    <label for="title">Product title</label>
    <input id="title" name="title" value="<?= e($product['title']) ?>" maxlength="120" required>

    <label for="category_id">Category</label>
    <select id="category_id" name="category_id" required>
        <option value="">Choose...</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['category_id'] ?>"<?= (int) $product['category_id'] === (int) $c['category_id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="description">Description</label>
    <textarea id="description" name="description" rows="4" maxlength="2000" required><?= e($product['description']) ?></textarea>

    <div class="row-2">
        <div><label for="price">Price (Rs.)</label>
             <input id="price" name="price" type="number" step="0.01" min="0.01" value="<?= e($product['price']) ?>" required></div>
        <div><label for="stock">Stock quantity</label>
             <input id="stock" name="stock" type="number" min="0" value="<?= e($product['stock']) ?>" required></div>
    </div>

    <label for="image_url">Image link (optional)</label>
    <input id="image_url" name="image_url" value="<?= e($product['image_url'] === 'assets/img/placeholder.svg' ? '' : $product['image_url']) ?>" placeholder="https://... (credit the source in your product description)">

    <label for="status">Visibility</label>
    <select id="status" name="status">
        <option value="active"<?= $product['status'] === 'active' ? ' selected' : '' ?>>Active (shown in the store)</option>
        <option value="inactive"<?= $product['status'] === 'inactive' ? ' selected' : '' ?>>Inactive (hidden)</option>
    </select>

    <div class="actions">
        <button class="btn" type="submit"><?= $id > 0 ? 'Save changes' : 'Add product' ?></button>
        <a class="btn btn-ghost" href="<?= e(url('vendor/products.php')) ?>">Cancel</a>
    </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
