<?php
// Vendor registration - INSERTs into users AND vendors inside one transaction.
require_once __DIR__ . '/../includes/functions.php';

if (vendor_id() !== null) {
    redirect('vendor/dashboard.php');
}

$types  = ['Tailor', 'Boutique', 'Artisan Cooperative', 'Footwear Maker', 'Accessories Maker'];
$errors = [];
$old = ['full_name' => '', 'email' => '', 'phone' => '', 'business_name' => '', 'business_type' => '', 'address' => ''];

if (is_post()) {
    verify_csrf();
    foreach (['full_name' => 120, 'phone' => 20, 'business_name' => 150, 'business_type' => 60, 'address' => 255] as $k => $max) {
        $old[$k] = post_str($k, $max);
    }
    $old['email'] = strtolower(post_str('email', 190));
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm'] ?? '');

    if (mb_strlen($old['full_name']) < 2)                     $errors[] = 'Please enter the owner\'s full name.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL))    $errors[] = 'Please enter a valid email address.';
    if (!preg_match('/^[0-9+\-\s]{7,20}$/', $old['phone']))   $errors[] = 'Please enter a valid phone number.';
    if (mb_strlen($old['business_name']) < 2)                 $errors[] = 'Please enter your business name.';
    if (!in_array($old['business_type'], $types, true))       $errors[] = 'Please choose a business type.';
    if (mb_strlen($old['address']) < 5)                       $errors[] = 'Please enter your business address.';
    if (!valid_password($password))                           $errors[] = 'Password must be at least 8 characters and include a letter and a number.';
    if ($password !== $confirm)                               $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO users (email, password_hash, full_name, phone, role) VALUES (?, ?, ?, ?, ?)')
                ->execute([$old['email'], password_hash($password, PASSWORD_DEFAULT), $old['full_name'], $old['phone'], 'vendor']);
            $userId = (int) $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO vendors (user_id, business_name, business_type, address) VALUES (?, ?, ?, ?)')
                ->execute([$userId, $old['business_name'], $old['business_type'], $old['address']]);
            $pdo->commit();

            flash('success', 'Your vendor account has been created. Please log in to start selling.');
            redirect('vendor/login.php');
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = ($e->errorInfo[1] ?? 0) === 1062
                ? 'That email is already registered.'
                : 'Sorry, we could not create your vendor account. Please try again.';
        }
    }
}

$area = 'vendor';
$pageTitle = 'Register your business';
require __DIR__ . '/../includes/header.php';
?>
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
<?php require __DIR__ . '/../includes/footer.php'; ?>
