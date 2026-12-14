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
echo \App\Core\View::partial('partials/product_section', ['title' => 'New arrivals', 'sub' => 'Fresh from our vendors', 'products' => $recent]);
echo \App\Core\View::partial('partials/product_section', ['title' => 'Most purchased', 'sub' => 'Customer favourites', 'products' => $purchased]);
echo \App\Core\View::partial('partials/product_section', ['title' => 'Most viewed', 'sub' => 'What everyone is looking at', 'products' => $viewed]);
echo \App\Core\View::partial('partials/product_section', ['title' => 'Recommended for you', 'sub' => 'Highest rated by customers', 'products' => $recommended]);
