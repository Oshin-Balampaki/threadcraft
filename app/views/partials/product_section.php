<?php if ($products): ?>
<section class="section">
    <div class="section-head"><h2><?= e($title) ?></h2><p class="muted"><?= e($sub) ?></p></div>
    <div class="grid"><?php foreach ($products as $p) { echo product_card($p); } ?></div>
</section>
<?php endif; ?>
