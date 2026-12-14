<section class="auth-card panel">
    <h1>Log in</h1>
    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form-stack">
        <?= csrf_field() ?>
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
        <button class="btn btn-block" type="submit">Log in</button>
    </form>
    <p class="muted">New customer? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
    <p class="muted small">Vendor? <a href="<?= e(url('vendor/login.php')) ?>">Vendor login</a></p>
</section>
