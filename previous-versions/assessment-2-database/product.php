<?php
// Product detail - SELECT product, UPDATE view counter, INSERT / DELETE reviews.
require_once __DIR__ . '/includes/functions.php';

$id = (int) ($_GET['id'] ?? $_POST['product_id'] ?? 0);

$stmt = db()->prepare(
    "SELECT p.*, c.name AS category, v.business_name,
            (SELECT ROUND(AVG(rating), 1) FROM reviews WHERE product_id = p.product_id) AS avg_rating
     FROM products p
     JOIN categories c ON c.category_id = p.category_id
     JOIN vendors v    ON v.vendor_id = p.vendor_id AND v.status = 'active'
     WHERE p.product_id = ? AND p.status = 'active'"
);
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product not found';
    require __DIR__ . '/includes/header.php';
    echo '<div class="empty"><h1>Product not found</h1><p><a href="' . e(url('products.php')) . '">Back to shop</a></p></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

/* ---- Review actions (INSERT / DELETE) ---- */
if (is_post()) {
    verify_csrf();
    $uid = require_customer_login();
    $action = $_POST['action'] ?? '';

    if ($action === 'review') {
        $rating  = (int) ($_POST['rating'] ?? 0);
        $comment = post_str('comment', 500);

        if ($rating < 1 || $rating > 5 || mb_strlen($comment) < 5) {
            flash('error', 'Please choose a rating (1-5) and write at least 5 characters.');
        } else {
            try {
                db()->prepare('INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)')
                    ->execute([$id, $uid, $rating, $comment]);
                flash('success', 'Thanks! Your review has been posted.');
            } catch (PDOException $e) {
                // 1062 = duplicate entry: unique (product_id, user_id)
                flash('error', ($e->errorInfo[1] ?? 0) === 1062
                    ? 'You have already reviewed this product. Delete your review to write a new one.'
                    : 'Sorry, your review could not be saved.');
            }
        }
    } elseif ($action === 'delete_review') {
        db()->prepare('DELETE FROM reviews WHERE review_id = ? AND user_id = ?')
            ->execute([(int) ($_POST['review_id'] ?? 0), $uid]);
        flash('success', 'Your review was deleted.');
    }
    redirect('product.php?id=' . $id);
}

/* ---- Count a view once per visitor session (UPDATE) ---- */
if (empty($_SESSION['viewed'][$id])) {
    db()->prepare('UPDATE products SET views = views + 1 WHERE product_id = ?')->execute([$id]);
    $_SESSION['viewed'][$id] = true;
    $product['views']++;
}

$reviewStmt = db()->prepare(
    'SELECT r.*, u.full_name FROM reviews r JOIN users u ON u.user_id = r.user_id
     WHERE r.product_id = ? ORDER BY r.created_at DESC'
);
$reviewStmt->execute([$id]);
$reviews = $reviewStmt->fetchAll();

$relatedStmt = db()->prepare(
    "SELECT p.*, c.name AS category, v.business_name
     FROM products p
     JOIN categories c ON c.category_id = p.category_id
     JOIN vendors v    ON v.vendor_id = p.vendor_id AND v.status = 'active'
     WHERE p.category_id = ? AND p.product_id <> ? AND p.status = 'active'
     ORDER BY p.views DESC LIMIT 4"
);
$relatedStmt->execute([$product['category_id'], $id]);
$related = $relatedStmt->fetchAll();

$pageTitle = $product['title'];
require __DIR__ . '/includes/header.php';
?>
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
<?php require __DIR__ . '/includes/footer.php'; ?>
