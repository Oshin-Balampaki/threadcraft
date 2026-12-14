<?php
// Landing page - SELECT queries for recent, most purchased, most viewed and recommended products.
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Handcrafted Fashion, Sustainably Made';

$select = "SELECT p.*, c.name AS category, v.business_name
           FROM products p
           JOIN categories c ON c.category_id = p.category_id
           JOIN vendors v    ON v.vendor_id = p.vendor_id AND v.status = 'active'
           WHERE p.status = 'active'";

$recent = db()->query($select . ' ORDER BY p.created_at DESC, p.product_id DESC LIMIT 4')->fetchAll();
$viewed = db()->query($select . ' ORDER BY p.views DESC LIMIT 4')->fetchAll();

$purchased = db()->query(
    "SELECT p.*, c.name AS category, v.business_name, SUM(oi.quantity) AS sold
     FROM order_items oi
     JOIN orders o     ON o.order_id = oi.order_id AND o.status <> 'discarded'
     JOIN products p   ON p.product_id = oi.product_id AND p.status = 'active'
     JOIN categories c ON c.category_id = p.category_id
     JOIN vendors v    ON v.vendor_id = p.vendor_id AND v.status = 'active'
     GROUP BY p.product_id, c.name, v.business_name
     ORDER BY sold DESC, p.product_id LIMIT 4"
)->fetchAll();

$recommended = db()->query(
    "SELECT p.*, c.name AS category, v.business_name, AVG(r.rating) AS avg_rating, COUNT(r.review_id) AS reviews
     FROM reviews r
     JOIN products p   ON p.product_id = r.product_id AND p.status = 'active'
     JOIN categories c ON c.category_id = p.category_id
     JOIN vendors v    ON v.vendor_id = p.vendor_id AND v.status = 'active'
     GROUP BY p.product_id, c.name, v.business_name
     ORDER BY avg_rating DESC, reviews DESC LIMIT 4"
)->fetchAll();

function product_section(string $title, string $sub, array $products): void
{
    if (!$products) {
        return;
    }
    echo '<section class="section"><div class="section-head"><h2>' . e($title) . '</h2><p class="muted">' . e($sub) . '</p></div><div class="grid">';
    foreach ($products as $p) {
        echo product_card($p);
    }
    echo '</div></section>';
}

require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <p class="eyebrow">Sustainable collection</p>
    <h1>Handcrafted Fashion, <em>Sustainably Made</em></h1>
    <p class="lead">Shop clothing, accessories and footwear made by local Nepali artisans. Every purchase supports a small business.</p>
    <a class="btn btn-lg" href="<?= e(url('products.php')) ?>">Shop now</a>
</section>

<ul class="value-props" aria-label="Why shop with ThreadCraft">
    <li><strong>Cash on delivery</strong><span>Pay when your order arrives</span></li>
    <li><strong>Delivery or collection</strong><span>Choose what suits you</span></li>
    <li><strong>Local artisans</strong><span>Verified Nepali vendors</span></li>
    <li><strong>Track every order</strong><span>From accepted to delivered</span></li>
</ul>

<?php
product_section('New arrivals', 'Fresh from our vendors', $recent);
product_section('Most purchased', 'Customer favourites', $purchased);
product_section('Most viewed', 'What everyone is looking at', $viewed);
product_section('Recommended for you', 'Highest rated by customers', $recommended);
require __DIR__ . '/includes/footer.php';
