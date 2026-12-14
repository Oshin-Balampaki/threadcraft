<?php
// Customer login - SELECT user, verify bcrypt hash, store identity in $_SESSION.
require_once __DIR__ . '/includes/functions.php';

if (customer_id() !== null) {
    redirect('dashboard.php');
}

$error = '';
$email = '';

if (is_post()) {
    verify_csrf();
    $email    = strtolower(post_str('email', 190));
    $password = (string) ($_POST['password'] ?? '');

    $user = authenticate($email, $password, 'customer');
    if ($user) {
        $_SESSION['user_id']   = (int) $user['user_id'];
        $_SESSION['user_name'] = $user['full_name'];
        flash('success', 'Welcome back, ' . $user['full_name'] . '!');

        // Only allow redirects to known customer pages.
        $allowed = ['checkout.php', 'cart.php', 'dashboard.php', 'orders.php', 'reports.php', 'profile.php'];
        $next = $_SESSION['after_login'] ?? 'dashboard.php';
        unset($_SESSION['after_login']);
        redirect(in_array($next, $allowed, true) ? $next : 'dashboard.php');
    }
    $error = login_locked()
        ? 'Too many failed attempts. Please wait a minute and try again.'
        : 'Incorrect email or password.';
}

$pageTitle = 'Log in';
require __DIR__ . '/includes/header.php';
?>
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
<?php require __DIR__ . '/includes/footer.php'; ?>
