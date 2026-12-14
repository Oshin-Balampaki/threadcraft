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
