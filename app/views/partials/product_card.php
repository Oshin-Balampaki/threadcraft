<article class="card product-card">
    <a href="<?= e(url('product.php?id=' . $p['product_id'])) ?>" class="card-img">
        <img src="<?= e(image_src($p['image_url'])) ?>" alt="<?= e($p['title']) ?>, <?= e($p['category']) ?> by <?= e($p['business_name']) ?>" loading="lazy">
    </a>
    <div class="card-body">
        <span class="eyebrow"><?= e($p['category']) ?></span>
        <h3><a href="<?= e(url('product.php?id=' . $p['product_id'])) ?>"><?= e($p['title']) ?></a></h3>
        <p class="muted small">by <?= e($p['business_name']) ?></p>
        <p class="price"><?= e(money($p['price'])) ?></p>
        <?php if ((int) $p['stock'] > 0): ?>
        <form method="post" action="<?= e(url('cart.php')) ?>"><?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
            <input type="hidden" name="qty" value="1">
            <button class="btn btn-block" type="submit">Add to cart</button></form>
        <?php else: ?>
        <p class="badge badge-discarded">Out of stock</p>
        <?php endif; ?>
    </div>
</article>
