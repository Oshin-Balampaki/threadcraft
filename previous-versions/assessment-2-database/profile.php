<?php
// Customer profile - UPDATE name/phone and (optionally) change password.
require_once __DIR__ . '/includes/functions.php';

$uid = require_customer_login();
$errors = [];

if (is_post()) {
    verify_csrf();

    if (($_POST['action'] ?? '') === 'profile') {
        $name  = post_str('full_name', 120);
        $phone = post_str('phone', 20);
        if (mb_strlen($name) < 2 || !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
            $errors[] = 'Please enter a valid name and phone number.';
        } else {
            db()->prepare('UPDATE users SET full_name = ?, phone = ? WHERE user_id = ?')->execute([$name, $phone, $uid]);
            $_SESSION['user_name'] = $name;
            flash('success', 'Your profile has been updated.');
            redirect('profile.php');
        }
    } elseif (($_POST['action'] ?? '') === 'password') {
        $current = (string) ($_POST['current'] ?? '');
        $new     = (string) ($_POST['new'] ?? '');
        $stmt = db()->prepare('SELECT password_hash FROM users WHERE user_id = ?');
        $stmt->execute([$uid]);
        if (!password_verify($current, (string) $stmt->fetchColumn())) {
            $errors[] = 'Your current password is incorrect.';
        } elseif (!valid_password($new)) {
            $errors[] = 'New password must be at least 8 characters with a letter and a number.';
        } else {
            db()->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            flash('success', 'Your password has been changed.');
            redirect('profile.php');
        }
    }
}

$stmt = db()->prepare('SELECT full_name, email, phone FROM users WHERE user_id = ?');
$stmt->execute([$uid]);
$user = $stmt->fetch();

$pageTitle = 'Edit profile';
require __DIR__ . '/includes/header.php';
?>
<h1>Edit profile</h1>
<?php foreach ($errors as $err): ?><div class="alert alert-error" role="alert"><?= e($err) ?></div><?php endforeach; ?>

<div class="two-col">
    <form method="post" class="panel form-stack">
        <?= csrf_field() ?><input type="hidden" name="action" value="profile">
        <h2>Your details</h2>
        <label for="full_name">Full name</label>
        <input id="full_name" name="full_name" value="<?= e($user['full_name']) ?>" required>
        <label for="email">Email (cannot be changed)</label>
        <input id="email" value="<?= e($user['email']) ?>" disabled>
        <label for="phone">Phone</label>
        <input type="tel" id="phone" name="phone" value="<?= e($user['phone']) ?>" required>
        <button class="btn" type="submit">Save changes</button>
    </form>

    <form method="post" class="panel form-stack">
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <h2>Change password</h2>
        <label for="current">Current password</label>
        <input type="password" id="current" name="current" required autocomplete="current-password">
        <label for="new">New password</label>
        <input type="password" id="new" name="new" required autocomplete="new-password">
        <button class="btn" type="submit">Change password</button>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
