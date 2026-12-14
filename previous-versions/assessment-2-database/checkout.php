<?php
// Checkout - login required. INSERTs orders + order_items and UPDATEs stock inside ONE transaction.
require_once __DIR__ . '/includes/functions.php';

$uid   = require_customer_login();
$lines = load_cart();

if (!$lines) {
    flash('info', 'Your cart is empty.');
    redirect('products.php');
}

$total  = round(array_sum(array_column($lines, 'line_total')), 2);
$errors = [];
$method = 'delivery';
$address = '';

if (is_post()) {
    verify_csrf();
    $method  = in_array($_POST['delivery_method'] ?? '', ['delivery', 'collection'], true) ? $_POST['delivery_method'] : 'delivery';
    $address = post_str('delivery_address', 255);

    if ($method === 'delivery' && mb_strlen($address) < 10) {
        $errors[] = 'Please enter a full delivery address (at least 10 characters).';
    }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            $insOrder = $pdo->prepare(
                'INSERT INTO orders (user_id, vendor_id, total_amount, delivery_method, delivery_address, payment_method)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $insItem = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)'
            );
            // Only decrements when enough stock remains - prevents overselling.
            $decStock = $pdo->prepare(
                "UPDATE products SET stock = stock - ? WHERE product_id = ? AND stock >= ? AND status = 'active'"
            );

            $byVendor = [];
            foreach ($lines as $l) {
                $byVendor[$l['vendor_id']][] = $l;     // one order per vendor
            }

            $orderIds = [];
            foreach ($byVendor as $vendorId => $vLines) {
                $vTotal = round(array_sum(array_column($vLines, 'line_total')), 2);
                $insOrder->execute([$uid, $vendorId, $vTotal, $method, $method === 'delivery' ? $address : null, 'cod']);
                $orderId = (int) $pdo->lastInsertId();
                $orderIds[] = $orderId;

                foreach ($vLines as $l) {
                    $decStock->execute([$l['qty'], $l['product_id'], $l['qty']]);
                    if ($decStock->rowCount() !== 1) {
                        throw new RuntimeException('"' . $l['title'] . '" just sold out or has less stock than your cart.');
                    }
                    $insItem->execute([$orderId, $l['product_id'], $l['qty'], $l['price'], $l['line_total']]);
                }
            }

            $pdo->commit();
            $_SESSION['cart'] = [];
            $_SESSION['last_orders'] = $orderIds;
            flash('success', 'Order placed successfully! The vendor will confirm it shortly.');
            redirect('thankyou.php');
        } catch (RuntimeException $e) {
            $pdo->rollBack();
            $errors[] = $e->getMessage();
            $lines = load_cart();
            $total = round(array_sum(array_column($lines, 'line_total')), 2);
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log('Checkout failed: ' . $e->getMessage());
            $errors[] = 'Sorry, we could not place your order. Please try again.';
        }
    }
}

$pageTitle = 'Checkout';
require __DIR__ . '/includes/header.php';
?>
<h1>Checkout</h1>

<?php foreach ($errors as $err): ?><div class="alert alert-error" role="alert"><?= e($err) ?></div><?php endforeach; ?>

<div class="two-col">
    <form method="post" class="panel form-stack" novalidate>
        <?= csrf_field() ?>
        <fieldset>
            <legend>How would you like to receive your order?</legend>
            <label class="choice"><input type="radio" name="delivery_method" value="delivery" <?= $method === 'delivery' ? 'checked' : '' ?> data-toggle-address> Home delivery</label>
            <label class="choice"><input type="radio" name="delivery_method" value="collection" <?= $method === 'collection' ? 'checked' : '' ?> data-toggle-address> Collect from the vendor</label>
        </fieldset>

        <div id="address-box">
            <label for="delivery_address">Delivery address</label>
            <textarea id="delivery_address" name="delivery_address" rows="3" maxlength="255" placeholder="Street, area, city"><?= e($address) ?></textarea>
        </div>

        <div class="notice"><strong>Payment: Cash on delivery.</strong> You pay when you receive or collect your order. Please do not enter any card or bank details on this site.</div>
        <button class="btn btn-lg" type="submit">Place order (<?= e(money($total)) ?>)</button>
    </form>

    <aside class="panel" aria-label="Order summary">
        <h2>Order summary</h2>
        <ul class="summary">
        <?php foreach ($lines as $l): ?>
            <li><span><?= (int) $l['qty'] ?> &times; <?= e($l['title']) ?><br><span class="muted small"><?= e($l['business_name']) ?></span></span><strong><?= e(money($l['line_total'])) ?></strong></li>
        <?php endforeach; ?>
        </ul>
        <p class="summary-total"><span>Total</span><strong><?= e(money($total)) ?></strong></p>
        <p class="muted small">Items from different vendors are split into separate orders so each vendor can confirm theirs.</p>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
