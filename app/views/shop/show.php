<nav aria-label="Breadcrumb" class="breadcrumb">
    <a href="<?= e(url('products.php')) ?>">Shop</a> / <?= e($product['category']) ?> / <?= e($product['title']) ?>
</nav>

<section class="detail">
    <img src="<?= e(image_src($product['image_url'])) ?>" alt="<?= e($product['title']) ?>, <?= e($product['category']) ?> by <?= e($product['business_name']) ?>">
    <div>
        <span class="eyebrow"><?= e($product['category']) ?></span>
        <h1><?= e($product['title']) ?></h1>
        <p class="muted">Sold by <?= e($product['business_name']) ?></p>
        <?php if ($product['avg_rating'] !== null): ?>
            <p class="rating" aria-label="Average rating <?= e($product['avg_rating']) ?> out of 5"><?= e(stars((float) $product['avg_rating'])) ?> <span class="muted small"><?= e($product['avg_rating']) ?> (<?= count($reviews) ?>)</span></p>
        <?php endif; ?>
        <p class="price price-lg"><?= e(money($product['price'])) ?></p>
        <p><?= nl2br(e($product['description'])) ?></p>
        <p class="muted small">Stock: <?= (int) $product['stock'] ?> available &middot; Views: <?= (int) $product['views'] ?></p>

        <?php if ((int) $product['stock'] > 0): ?>
        <form method="post" action="<?= e(url('cart.php')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
            <label for="qty">Quantity</label>
            <input type="number" id="qty" name="qty" value="1" min="1" max="<?= (int) $product['stock'] ?>" class="qty">
            <button class="btn" type="submit">Add to cart</button>
        </form>
        <?php else: ?>
            <p class="badge badge-discarded">Out of stock</p>
        <?php endif; ?>
    </div>
</section>

<section class="section" aria-labelledby="reviews-h">
    <h2 id="reviews-h">Customer reviews (<?= count($reviews) ?>)</h2>

    <?php if (customer_id() !== null): ?>
    <form method="post" class="panel form-stack">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="review">
        <input type="hidden" name="product_id" value="<?= (int) $id ?>">
        <label for="rating">Rating</label>
        <select id="rating" name="rating" required>
            <option value="">Choose...</option>
            <?php for ($i = 5; $i >= 1; $i--): ?>
                <option value="<?= $i ?>"><?= $i ?> - <?= e(stars($i)) ?></option>
            <?php endfor; ?>
        </select>
        <label for="comment">Comment</label>
        <textarea id="comment" name="comment" rows="3" maxlength="500" required placeholder="Share your thoughts..."></textarea>
        <button class="btn" type="submit">Submit review</button>
    </form>
    <?php else: ?>
        <p class="panel"><a href="<?= e(url('login.php')) ?>">Log in</a> to write a review.</p>
    <?php endif; ?>

    <?php foreach ($reviews as $r): ?>
        <article class="review">
            <p><strong><?= e($r['full_name']) ?></strong> <span class="rating"><?= e(stars((int) $r['rating'])) ?></span>
               <span class="muted small"><?= e(date('d M Y', strtotime($r['created_at']))) ?></span></p>
            <p><?= e($r['comment']) ?></p>
            <?php if (customer_id() === (int) $r['user_id']): ?>
                <form method="post" data-confirm="Delete your review?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_review">
                    <input type="hidden" name="product_id" value="<?= (int) $id ?>">
                    <input type="hidden" name="review_id" value="<?= (int) $r['review_id'] ?>">
                    <button class="btn btn-small btn-danger" type="submit">Delete my review</button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
    <?php if (!$reviews): ?><p class="muted">No reviews yet. Be the first!</p><?php endif; ?>
</section>

<?php if ($related): ?>
<section class="section">
    <h2>You may also like</h2>
    <div class="grid"><?php foreach ($related as $p) { echo product_card($p); } ?></div>
</section>
<?php endif; ?>
