<?php
// Admin login - role 'admin' only. Admin accounts are created in the database (no public sign-up).
require_once __DIR__ . '/../includes/functions.php';

if (admin_id() !== null) {
    redirect('admin/dashboard.php');
}

$error = '';
$email = '';

if (is_post()) {
    verify_csrf();
    $email    = strtolower(post_str('email', 190));
    $password = (string) ($_POST['password'] ?? '');

    $user = authenticate($email, $password, 'admin');
    if ($user) {
        $_SESSION['admin_id']   = (int) $user['user_id'];
        $_SESSION['admin_name'] = $user['full_name'];
        flash('success', 'Welcome, ' . $user['full_name'] . '.');
        redirect('admin/dashboard.php');
    }
    $error = login_locked()
        ? 'Too many failed attempts. Please wait a minute and try again.'
        : 'Incorrect email or password.';
}

$area = 'admin';
$pageTitle = 'Admin login';
require __DIR__ . '/../includes/header.php';
?>
<section class="auth-card panel">
    <h1>Admin login</h1>
    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form-stack">
        <?= csrf_field() ?>
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
        <button class="btn btn-block" type="submit">Log in</button>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
