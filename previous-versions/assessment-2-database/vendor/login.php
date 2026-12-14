<?php
// Vendor login - separate from customer login. Stores vendor_id in $_SESSION.
require_once __DIR__ . '/../includes/functions.php';

if (vendor_id() !== null) {
    redirect('vendor/dashboard.php');
}

$error = '';
$email = '';

if (is_post()) {
    verify_csrf();
    $email    = strtolower(post_str('email', 190));
    $password = (string) ($_POST['password'] ?? '');

    $user = authenticate($email, $password, 'vendor');
    if ($user) {
        $stmt = db()->prepare('SELECT vendor_id, business_name, status FROM vendors WHERE user_id = ?');
        $stmt->execute([$user['user_id']]);
        $vendor = $stmt->fetch();

        if (!$vendor || $vendor['status'] !== 'active') {
            $error = 'This vendor account is suspended. Please contact the ThreadCraft admin.';
        } else {
            $_SESSION['vendor_id']   = (int) $vendor['vendor_id'];
            $_SESSION['vendor_name'] = $vendor['business_name'];
            flash('success', 'Welcome back, ' . $vendor['business_name'] . '!');
            redirect('vendor/dashboard.php');
        }
    } else {
        $error = login_locked()
            ? 'Too many failed attempts. Please wait a minute and try again.'
            : 'Incorrect email or password.';
    }
}

$area = 'vendor';
$pageTitle = 'Vendor login';
require __DIR__ . '/../includes/header.php';
?>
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
<?php require __DIR__ . '/../includes/footer.php'; ?>
