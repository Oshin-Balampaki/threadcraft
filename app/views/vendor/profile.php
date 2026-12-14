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
