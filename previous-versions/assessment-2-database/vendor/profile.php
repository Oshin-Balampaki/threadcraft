<?php
// Vendor business details - UPDATE vendors + users in one transaction.
require_once __DIR__ . '/../includes/functions.php';

$vid = require_vendor_login();
$types  = ['Tailor', 'Boutique', 'Artisan Cooperative', 'Footwear Maker', 'Accessories Maker'];
$errors = [];

if (is_post()) {
    verify_csrf();
    $owner    = post_str('full_name', 120);
    $phone    = post_str('phone', 20);
    $business = post_str('business_name', 150);
    $type     = post_str('business_type', 60);
    $address  = post_str('address', 255);

    if (mb_strlen($owner) < 2 || mb_strlen($business) < 2 || mb_strlen($address) < 5
        || !in_array($type, $types, true) || !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
        $errors[] = 'Please complete every field with valid details.';
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE vendors SET business_name = ?, business_type = ?, address = ? WHERE vendor_id = ?')
            ->execute([$business, $type, $address, $vid]);
        $pdo->prepare('UPDATE users u JOIN vendors v ON v.user_id = u.user_id SET u.full_name = ?, u.phone = ? WHERE v.vendor_id = ?')
            ->execute([$owner, $phone, $vid]);
        $pdo->commit();

        $_SESSION['vendor_name'] = $business;
        flash('success', 'Your business details were saved.');
        redirect('vendor/profile.php');
    }
}

$stmt = db()->prepare(
    'SELECT v.*, u.full_name, u.email, u.phone FROM vendors v JOIN users u ON u.user_id = v.user_id WHERE v.vendor_id = ?'
);
$stmt->execute([$vid]);
$v = $stmt->fetch();

$area = 'vendor';
$pageTitle = 'Business details';
require __DIR__ . '/../includes/header.php';
?>
<h1>Business details</h1>
<?php foreach ($errors as $err): ?><div class="alert alert-error" role="alert"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" class="panel form-stack narrow">
    <?= csrf_field() ?>
    <label for="business_name">Business name</label>
    <input id="business_name" name="business_name" value="<?= e($v['business_name']) ?>" required>
    <label for="business_type">Business type</label>
    <select id="business_type" name="business_type" required>
        <?php foreach ($types as $t): ?><option<?= $v['business_type'] === $t ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
    </select>
    <label for="address">Business address</label>
    <input id="address" name="address" value="<?= e($v['address']) ?>" required>
    <label for="full_name">Owner name</label>
    <input id="full_name" name="full_name" value="<?= e($v['full_name']) ?>" required>
    <label for="email">Email (cannot be changed)</label>
    <input id="email" value="<?= e($v['email']) ?>" disabled>
    <label for="phone">Phone</label>
    <input type="tel" id="phone" name="phone" value="<?= e($v['phone']) ?>" required>
    <button class="btn" type="submit">Save changes</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
