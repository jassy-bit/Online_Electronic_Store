<?php
$fit = $trend['fit'];
$asOf = $trend['as_of'];
$forecastLabel = $trend['forecast_day']->format('d M Y');
$labels = array_keys($trend['sales']);
$chartData = [
    'labels' => $fit ? [...$labels, $trend['forecast_day']->format('Y-m-d')] : $labels,
    'sales' => array_values($trend['sales']),
    'fitted' => $trend['fitted'],
    'forecast' => $fit['forecast'] ?? null,
];
$trendOrdersLink = 'orders.php?' . http_build_query([
    'from' => $trend['start']->format('Y-m-d'),
    'to' => $asOf->format('Y-m-d'),
    'source' => $trendSource,
]);
?>
<section class="report-box section-gap" id="trend">
    <h3>Sales trends</h3>
    <p>Delivered revenue by order placement date, including shipping.</p>
    <dl class="report-metrics">
        <div><dt>Last 7 days including today</dt><dd>Rs. <?= number_format($trend['weekly']['recent'], 2) ?></dd></div>
        <div><dt>Previous 7 days</dt><dd>Rs. <?= number_format($trend['weekly']['prior'], 2) ?></dd></div>
        <div><dt>Revenue change</dt><dd><?= $trend['weekly']['change'] < 0 ? '&minus;' : ($trend['weekly']['change'] > 0 ? '+' : '') ?>Rs. <?= number_format(abs($trend['weekly']['change']), 2) ?></dd></div>
    </dl>
    <h3>Daily sales and linear regression</h3>
    <p><?= $trend['start']->format('d M Y') ?> through <?= $asOf->format('d M Y, H:i:s') ?> Nepal time.
        Days with zero revenue have no recorded delivered orders. <a href="<?= report_e($trendOrdersLink) ?>">View order dates and times</a>.</p>
    <?php if ($fit): ?>
        <p>The fit starts on the first completed day with sales and uses complete days through yesterday. Today’s actual revenue is shown so far.</p>
        <dl class="report-metrics">
            <div><dt><?= $forecastLabel ?> forecast</dt><dd>Rs. <?= number_format($fit['forecast'], 2) ?></dd></div>
            <div><dt>Daily change</dt><dd><?= $fit['slope'] < 0 ? '&minus;' : '+' ?> Rs. <?= number_format(abs($fit['slope']), 2) ?></dd></div>
            <div><dt>Model fit (R-squared)</dt><dd><?= $fit['r_squared'] === null ? 'Flat sales' : number_format($fit['r_squared'], 2) ?></dd></div>
        </dl>
    <?php else: ?>
        <p>A forecast appears after at least three completed days with delivered sales in this date range.</p>
    <?php endif; ?>
    <canvas id="sales-trend-chart" class="sales-trend-chart"
            data-series="<?= report_e(json_encode($chartData)) ?>" role="img"
            aria-label="Daily sales chart. Values are available in the daily revenue table."></canvas>
    <p class="trend-legend"><span>Actual revenue</span><?php if ($fit): ?> <span>Fitted trend and forecast</span><?php endif; ?></p>
    <script src="sales_trend_chart.js" defer></script>
    <details>
        <summary>Daily revenue table</summary>
        <div class="table-wrapper">
            <table class="report-table">
                <thead><tr><th scope="col">Order date</th><th scope="col">Actual revenue</th><?php if ($fit): ?><th scope="col">Model estimate</th><?php endif; ?></tr></thead>
                <tbody>
                    <?php foreach ($labels as $index => $day): ?>
                        <tr>
                            <th scope="row"><time datetime="<?= report_e($day) ?>"><?= date('d M Y', strtotime($day)) ?></time></th>
                            <td class="amount">Rs. <?= number_format($trend['sales'][$day], 2) ?></td>
                            <?php if ($fit): ?>
                                <td><?= $trend['fitted'][$index] === null ? '&mdash;' : 'Rs. ' . number_format($trend['fitted'][$index], 2) ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($fit): ?>
                        <tr>
                            <th scope="row"><?= $forecastLabel ?> forecast</th>
                            <td>&mdash;</td>
                            <td class="amount">Rs. <?= number_format($fit['forecast'], 2) ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </details>
</section>
