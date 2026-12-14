<?php
// Shopping cart - stored in $_SESSION['cart'] as [product_id => quantity].
require_once __DIR__ . '/includes/functions.php';

if (is_post()) {
    verify_csrf();
    $cart   = cart_items();
    $action = $_POST['action'] ?? (isset($_POST['remove']) ? 'remove' : 'update');

    if ($action === 'add') {
        $pid = (int) ($_POST['product_id'] ?? 0);
        $qty = max(1, (int) ($_POST['qty'] ?? 1));

        $stmt = db()->prepare(
            "SELECT p.product_id, p.title, p.stock FROM products p
             JOIN vendors v ON v.vendor_id = p.vendor_id AND v.status = 'active'
             WHERE p.product_id = ? AND p.status = 'active'"
        );
        $stmt->execute([$pid]);
        $p = $stmt->fetch();

        if (!$p || (int) $p['stock'] < 1) {
            flash('error', 'Sorry, that product is not available.');
        } else {
            $cart[$pid] = min((int) $p['stock'], ($cart[$pid] ?? 0) + $qty);
            flash('success', '"' . $p['title'] . '" was added to your cart.');
        }
    } elseif ($action === 'remove') {
        unset($cart[(int) $_POST['remove']]);
        flash('info', 'Item removed from your cart.');
    } else {   // update quantities
        $stock = [];
        foreach (load_cart() as $line) {
            $stock[$line['product_id']] = (int) $line['stock'];
        }
        foreach ((array) ($_POST['qty'] ?? []) as $pid => $q) {
            $pid = (int) $pid;
            $q   = (int) $q;
            if ($q <= 0) {
                unset($cart[$pid]);
            } elseif (isset($stock[$pid])) {
                $cart[$pid] = min($q, $stock[$pid]);
            }
        }
        flash('success', 'Cart updated.');
    }

    $_SESSION['cart'] = $cart;
    redirect('cart.php');
}

$lines = load_cart();
$total = array_sum(array_column($lines, 'line_total'));

$pageTitle = 'Your cart';
require __DIR__ . '/includes/header.php';
?>
<h1>Your cart</h1>

<?php if (!$lines): ?>
    <div class="empty">
        <p>Your cart is empty.</p>
        <a class="btn" href="<?= e(url('products.php')) ?>">Browse products</a>
    </div>
<?php else: ?>
<form method="post">
    <?= csrf_field() ?>
    <button type="submit" name="update" value="1" class="sr-only" tabindex="-1">Update cart</button>
    <div class="table-wrap">
    <table>
        <caption class="sr-only">Items in your cart</caption>
        <thead><tr><th scope="col">Product</th><th scope="col">Price</th><th scope="col">Qty</th><th scope="col">Subtotal</th><th scope="col"><span class="sr-only">Remove</span></th></tr></thead>
        <tbody>
        <?php foreach ($lines as $l): ?>
            <tr>
                <td class="cell-product">
                    <img src="<?= e(image_src($l['image_url'])) ?>" alt="" width="56" height="56">
                    <span><a href="<?= e(url('product.php?id=' . $l['product_id'])) ?>"><?= e($l['title']) ?></a><br><span class="muted small">by <?= e($l['business_name']) ?></span></span>
                </td>
                <td><?= e(money($l['price'])) ?></td>
                <td><label class="sr-only" for="q<?= (int) $l['product_id'] ?>">Quantity for <?= e($l['title']) ?></label>
                    <input type="number" class="qty" id="q<?= (int) $l['product_id'] ?>" name="qty[<?= (int) $l['product_id'] ?>]" value="<?= (int) $l['qty'] ?>" min="0" max="<?= (int) $l['stock'] ?>"></td>
                <td><?= e(money($l['line_total'])) ?></td>
                <td><button class="btn btn-small btn-danger" type="submit" name="remove" value="<?= (int) $l['product_id'] ?>" formnovalidate>Remove</button></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th scope="row" colspan="3">Total</th><td colspan="2"><strong><?= e(money($total)) ?></strong></td></tr></tfoot>
    </table>
    </div>
    <div class="actions">
        <button class="btn btn-ghost" type="submit" name="update" value="1">Update cart</button>
        <a class="btn" href="<?= e(url('checkout.php')) ?>">Proceed to checkout</a>
    </div>
</form>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
