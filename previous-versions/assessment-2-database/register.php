<?php
// Customer registration - INSERT into users (password stored as a bcrypt hash).
require_once __DIR__ . '/includes/functions.php';

if (customer_id() !== null) {
    redirect('dashboard.php');
}

$errors = [];
$old = ['full_name' => '', 'email' => '', 'phone' => ''];

if (is_post()) {
    verify_csrf();
    $old['full_name'] = post_str('full_name', 120);
    $old['email']     = strtolower(post_str('email', 190));
    $old['phone']     = post_str('phone', 20);
    $password         = (string) ($_POST['password'] ?? '');
    $confirm          = (string) ($_POST['confirm'] ?? '');

    if (mb_strlen($old['full_name']) < 2)                          $errors[] = 'Please enter your full name.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL))         $errors[] = 'Please enter a valid email address.';
    if (!preg_match('/^[0-9+\-\s]{7,20}$/', $old['phone']))        $errors[] = 'Please enter a valid phone number.';
    if (!valid_password($password))                                $errors[] = 'Password must be at least 8 characters and include a letter and a number.';
    if ($password !== $confirm)                                    $errors[] = 'Passwords do not match.';

    if (!$errors) {
        try {
            db()->prepare('INSERT INTO users (email, password_hash, full_name, phone, role) VALUES (?, ?, ?, ?, ?)')
                ->execute([$old['email'], password_hash($password, PASSWORD_DEFAULT), $old['full_name'], $old['phone'], 'customer']);
            $newId = (int) db()->lastInsertId();

            session_regenerate_id(true);
            $_SESSION['user_id']   = $newId;
            $_SESSION['user_name'] = $old['full_name'];
            flash('success', 'Welcome to ThreadCraft, ' . $old['full_name'] . '! Your account is ready.');

            $next = $_SESSION['after_login'] ?? 'dashboard.php';
            unset($_SESSION['after_login']);
            redirect($next);
        } catch (PDOException $e) {
            $errors[] = ($e->errorInfo[1] ?? 0) === 1062
                ? 'That email is already registered. Try logging in instead.'
                : 'Sorry, we could not create your account. Please try again.';
        }
    }
}

$pageTitle = 'Create account';
require __DIR__ . '/includes/header.php';
?>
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
<?php require __DIR__ . '/includes/footer.php'; ?>
