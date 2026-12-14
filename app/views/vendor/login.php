<section class="auth-card panel">
    <h1>Vendor login</h1>
    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form-stack">
        <?= csrf_field() ?>
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
        <button class="btn btn-block" type="submit">Log in</button>
    </form>
    <p class="muted">No vendor account? <a href="<?= e(url('vendor/register.php')) ?>">Register your business</a></p>
</section>
