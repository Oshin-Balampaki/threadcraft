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
