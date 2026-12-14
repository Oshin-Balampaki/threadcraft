<section class="auth-card panel wide">
    <h1>Become a ThreadCraft vendor</h1>
    <p class="muted">Register your business to list products and receive orders.</p>
    <?php foreach ($errors as $err): ?><div class="alert alert-error" role="alert"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" class="form-stack" novalidate>
        <?= csrf_field() ?>
        <h2>Owner details</h2>
        <label for="full_name">Owner full name</label>
        <input id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required autocomplete="name">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required autocomplete="email">
        <label for="phone">Phone</label>
        <input type="tel" id="phone" name="phone" value="<?= e($old['phone']) ?>" required autocomplete="tel">

        <h2>Business details</h2>
        <label for="business_name">Business name</label>
        <input id="business_name" name="business_name" value="<?= e($old['business_name']) ?>" required>
        <label for="business_type">Business type</label>
        <select id="business_type" name="business_type" required>
            <option value="">Choose...</option>
            <?php foreach ($types as $t): ?>
                <option<?= $old['business_type'] === $t ? ' selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="address">Business address</label>
        <input id="address" name="address" value="<?= e($old['address']) ?>" required>

        <h2>Account security</h2>
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required autocomplete="new-password" aria-describedby="pw-help">
        <small id="pw-help" class="muted">At least 8 characters, with a letter and a number.</small>
        <label for="confirm">Confirm password</label>
        <input type="password" id="confirm" name="confirm" required autocomplete="new-password">
        <button class="btn btn-block" type="submit">Register business</button>
    </form>
    <p class="muted">Already a vendor? <a href="<?= e(url('vendor/login.php')) ?>">Vendor login</a></p>
</section>
