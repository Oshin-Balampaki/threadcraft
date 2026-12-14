<?php $opts = ['daily' => 'Daily (today)', 'weekly' => 'Weekly (7 days)', 'monthly' => 'Monthly (30 days)', 'custom' => 'Custom range']; ?>
<form method="get" class="filter-bar" aria-label="Report date range">
    <div><label for="range">Period</label><select id="range" name="range" data-range-select>
    <?php foreach ($opts as $value => $text): ?>
        <option value="<?= e($value) ?>"<?= $range['type'] === $value ? ' selected' : '' ?>><?= e($text) ?></option>
    <?php endforeach; ?>
    </select></div>
    <div data-custom-dates><label for="from">From</label><input type="date" id="from" name="from" value="<?= e($range['from_date']) ?>"></div>
    <div data-custom-dates><label for="to">To</label><input type="date" id="to" name="to" value="<?= e($range['to_date']) ?>"></div>
    <button class="btn" type="submit">Generate report</button>
</form>
<p class="muted small">Showing: <strong><?= e($range['label']) ?></strong> (<?= e($range['from_date']) ?> to <?= e($range['to_date']) ?>)</p>
