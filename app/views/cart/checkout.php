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
