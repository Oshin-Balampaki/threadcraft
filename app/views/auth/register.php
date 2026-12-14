<section class="auth-card panel">
    <h1>Create your account</h1>
    <?php foreach ($errors as $err): ?><div class="alert alert-error" role="alert"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" class="form-stack" novalidate>
        <?= csrf_field() ?>
        <label for="full_name">Full name</label>
        <input id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required autocomplete="name">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required autocomplete="email">
        <label for="phone">Phone</label>
        <input type="tel" id="phone" name="phone" value="<?= e($old['phone']) ?>" required autocomplete="tel">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required autocomplete="new-password" aria-describedby="pw-help">
        <small id="pw-help" class="muted">At least 8 characters, with a letter and a number.</small>
        <label for="confirm">Confirm password</label>
        <input type="password" id="confirm" name="confirm" required autocomplete="new-password">
        <button class="btn btn-block" type="submit">Register</button>
    </form>
    <p class="muted">Already registered? <a href="<?= e(url('login.php')) ?>">Log in</a> &middot; Selling products? <a href="<?= e(url('vendor/register.php')) ?>">Become a vendor</a></p>
</section>
