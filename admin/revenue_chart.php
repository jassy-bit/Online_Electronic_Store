<?php
// Both reports provide rows containing month and revenue.
$highestRevenue = $revenueRows ? max(array_column($revenueRows, 'revenue')) : 0;
?>
<?php if (!$highestRevenue): ?>
    <p>No delivered order revenue in this period.</p>
<?php else: ?>
    <div class="revenue-chart">
        <?php foreach ($revenueRows as $row): ?>
            <?php $revenue = (float)$row['revenue']; ?>
            <div class="revenue-row">
                <span><?= htmlspecialchars($row['month'], ENT_QUOTES, 'UTF-8') ?></span>
                <meter min="0" max="<?= $highestRevenue ?>" value="<?= $revenue ?>" aria-label="<?= htmlspecialchars($row['month'], ENT_QUOTES, 'UTF-8') ?> revenue"></meter>
                <strong>Rs. <?= number_format($revenue, 2) ?></strong>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
