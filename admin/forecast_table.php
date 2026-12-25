<?php if (!isset($forecast, $columns)) exit; ?>
<div class="table-wrapper">
<table class="report-table">
    <thead><tr>
        <?php foreach ($columns as $label): ?><th><?= admin_e($label) ?></th><?php endforeach; ?>
    </tr></thead>
    <tbody>
    <?php foreach ($forecast as $row): ?>
        <tr>
        <?php foreach ($row as $index => $value): ?>
            <td><?= $index >= 4 ? number_format($value, 2) : admin_e($value) ?></td>
        <?php endforeach; ?>
        </tr>
    <?php endforeach; ?>
    <?php if (!$forecast): ?><tr><td colspan="7">No active products.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
