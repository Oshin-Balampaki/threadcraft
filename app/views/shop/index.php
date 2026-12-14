<h1>Shop all products</h1>

<form method="get" class="filter-bar" role="search" aria-label="Search and filter products">
    <div class="grow">
        <label for="q">Search</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="e.g. kurta, shawl, sandals">
    </div>
    <div>
        <label for="category">Category</label>
        <select id="category" name="category">
            <option value="0">All categories</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['category_id'] ?>"<?= $cat === (int) $c['category_id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="sort">Sort by</label>
        <select id="sort" name="sort">
            <option value="newest"<?= $sort === 'newest' ? ' selected' : '' ?>>Newest</option>
            <option value="price_asc"<?= $sort === 'price_asc' ? ' selected' : '' ?>>Price: low to high</option>
            <option value="price_desc"<?= $sort === 'price_desc' ? ' selected' : '' ?>>Price: high to low</option>
            <option value="popular"<?= $sort === 'popular' ? ' selected' : '' ?>>Most viewed</option>
        </select>
    </div>
    <button class="btn" type="submit">Apply filters</button>
</form>

<p class="muted" aria-live="polite"><?= count($products) ?> product<?= count($products) === 1 ? '' : 's' ?> found</p>

<?php if ($products): ?>
    <div class="grid">
        <?php foreach ($products as $p) { echo product_card($p); } ?>
    </div>
<?php else: ?>
    <div class="empty"><p>No products match your search. <a href="<?= e(url('products.php')) ?>">Clear filters</a></p></div>
<?php endif; ?>
