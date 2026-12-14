<?php
/**
 * header.php - shared page header + navigation.
 * Set $pageTitle and (optionally) $area = 'customer' | 'vendor' | 'admin' before including.
 */
$area      = $area ?? 'customer';
$pageTitle = $pageTitle ?? 'ThreadCraft';
$current   = basename($_SERVER['SCRIPT_NAME']);

function nav_link(string $file, string $label, string $current, string $path = ''): string
{
    $active = $current === $file ? ' aria-current="page" class="active"' : '';
    return '<li><a href="' . e(url($path . $file)) . '"' . $active . '>' . e($label) . '</a></li>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | ThreadCraft</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%231A1A2E'/%3E%3Cpath d='M9 10h14M16 10v13' stroke='%23E94560' stroke-width='3' stroke-linecap='round'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <script src="<?= e(url('assets/js/main.js')) ?>" defer></script>
</head>
<body class="area-<?= e($area) ?>">
<a class="skip-link" href="#main">Skip to main content</a>

<header class="site-header">
    <div class="container header-row">
        <a class="logo" href="<?= e(url($area === 'vendor' ? 'vendor/dashboard.php' : ($area === 'admin' ? 'admin/dashboard.php' : 'index.php'))) ?>">
            Thread<span>Craft</span><?php if ($area !== 'customer'): ?><small><?= $area === 'vendor' ? 'Vendor' : 'Admin' ?></small><?php endif; ?>
        </a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-nav">Menu</button>
        <nav id="main-nav" aria-label="Main navigation">
            <ul>
            <?php if ($area === 'vendor'): ?>
                <?php if (vendor_id() !== null): ?>
                    <?= nav_link('dashboard.php', 'Dashboard', $current, 'vendor/') ?>
                    <?= nav_link('products.php', 'My Products', $current, 'vendor/') ?>
                    <?= nav_link('product_form.php', 'Add Product', $current, 'vendor/') ?>
                    <?= nav_link('orders.php', 'Orders', $current, 'vendor/') ?>
                    <?= nav_link('reports.php', 'Reports', $current, 'vendor/') ?>
                    <?= nav_link('profile.php', 'Business', $current, 'vendor/') ?>
                    <li><a href="<?= e(url('index.php')) ?>">View store</a></li>
                    <li><a class="btn btn-small" href="<?= e(url('vendor/logout.php')) ?>">Log out</a></li>
                <?php else: ?>
                    <?= nav_link('login.php', 'Vendor login', $current, 'vendor/') ?>
                    <?= nav_link('register.php', 'Register business', $current, 'vendor/') ?>
                    <li><a href="<?= e(url('index.php')) ?>">Back to store</a></li>
                <?php endif; ?>
            <?php elseif ($area === 'admin'): ?>
                <?php if (admin_id() !== null): ?>
                    <?= nav_link('dashboard.php', 'Dashboard', $current, 'admin/') ?>
                    <?= nav_link('products.php', 'Products', $current, 'admin/') ?>
                    <?= nav_link('orders.php', 'Orders', $current, 'admin/') ?>
                    <?= nav_link('reports.php', 'Reports', $current, 'admin/') ?>
                    <li><a class="btn btn-small" href="<?= e(url('admin/logout.php')) ?>">Log out</a></li>
                <?php else: ?>
                    <li><a href="<?= e(url('index.php')) ?>">Back to store</a></li>
                <?php endif; ?>
            <?php else: ?>
                <?= nav_link('index.php', 'Home', $current) ?>
                <?= nav_link('products.php', 'Shop', $current) ?>
                <li><a href="<?= e(url('cart.php')) ?>"<?= $current === 'cart.php' ? ' aria-current="page" class="active"' : '' ?>>Cart <span class="cart-badge" aria-label="<?= cart_count() ?> items in cart"><?= cart_count() ?></span></a></li>
                <?php if (customer_id() !== null): ?>
                    <?= nav_link('dashboard.php', 'My Account', $current) ?>
                    <li><a class="btn btn-small" href="<?= e(url('logout.php')) ?>">Log out</a></li>
                <?php else: ?>
                    <?= nav_link('login.php', 'Login', $current) ?>
                    <?= nav_link('register.php', 'Register', $current) ?>
                    <li><a class="btn btn-small btn-gold" href="<?= e(url('vendor/register.php')) ?>">Become a Vendor</a></li>
                <?php endif; ?>
            <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main id="main" class="container">
<?php foreach (pull_flashes() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($f['message']) ?></div>
<?php endforeach; ?>
