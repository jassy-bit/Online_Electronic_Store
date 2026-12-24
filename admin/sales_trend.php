<?php

require_once __DIR__ . '/../demo_sales_config.php';

function sales_trend_start(DateTimeImmutable $today): DateTimeImmutable
{
    $september = $today->setDate((int)$today->format('Y'), 9, 14)->setTime(0, 0);
    return $september > $today ? $september->modify('-1 year') : $september;
}

/**
 * Ordinary least squares with one index per completed calendar day.
 */
function linear_regression(array $sales): ?array
{
    $values = array_values($sales);
    $count = count($values);
    if ($count < 3) {
        return null;
    }

    $meanX = ($count - 1) / 2;
    $meanY = array_sum($values) / $count;
    $covariance = $varianceX = $varianceY = 0.0;
    foreach ($values as $day => $salesAmount) {
        $x = $day - $meanX;
        $y = $salesAmount - $meanY;
        $covariance += $x * $y;
        $varianceX += $x * $x;
        $varianceY += $y * $y;
    }

    $slope = $covariance / $varianceX;
    $intercept = $meanY - $slope * $meanX;
    $fitted = [];
    for ($day = 0; $day < $count; $day++) {
        $fitted[] = $intercept + $slope * $day;
    }

    return [
        'slope' => $slope,
        'r_squared' => $varianceY > 0 ? min(1, ($covariance * $covariance) / ($varianceX * $varianceY)) : null,
        'fitted' => $fitted,
        'today_estimate' => $intercept + $slope * $count,
        'forecast' => max(0, $intercept + $slope * ($count + 1)),
    ];
}

function sales_trend(PDO $pdo, ?DateTimeImmutable $asOf = null, string $source = 'all'): array
{
    $zone = new DateTimeZone('Asia/Kathmandu');
    $asOf = ($asOf ?? new DateTimeImmutable('now', $zone))->setTimezone($zone);
    $today = $asOf->setTime(0, 0);
    $start = sales_trend_start($today);
    $weeklyStart = $today->modify('-13 days');
    $recentStart = $today->modify('-6 days')->format('Y-m-d');
    $sourceCondition = report_order_source($source);
    $stmt = $pdo->prepare("
        SELECT DATE(o.created_at) AS day, SUM(o.total_amount) AS revenue
        FROM orders o
        WHERE o.status = 'delivered' AND o.created_at >= ? AND o.created_at <= ? $sourceCondition
        GROUP BY DATE(o.created_at)
    ");
    $stmt->execute([min($start, $weeklyStart)->format('Y-m-d H:i:s'), $asOf->format('Y-m-d H:i:s')]);
    $revenue = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $comparison = ['recent' => 0.0, 'prior' => 0.0];
    $weeklyStartKey = $weeklyStart->format('Y-m-d');
    foreach ($revenue as $day => $amount) {
        if ($day >= $weeklyStartKey) {
            $comparison[$day >= $recentStart ? 'recent' : 'prior'] += (float)$amount;
        }
    }
    $comparison['change'] = $comparison['recent'] - $comparison['prior'];

    $sales = [];
    for ($day = $start; $day <= $today; $day = $day->modify('+1 day')) {
        $key = $day->format('Y-m-d');
        $sales[$key] = (float)($revenue[$key] ?? 0);
    }

    $completed = array_slice($sales, 0, -1);
    $daysWithSales = array_filter($completed, static fn(float $amount) => $amount > 0);
    $fit = null;
    $fitted = [];
    if (count($daysWithSales) >= 3) {
        $firstDay = array_key_first($daysWithSales);
        $offset = array_search($firstDay, array_keys($completed), true);
        $fit = linear_regression(array_slice($completed, $offset));
        $fitted = [...array_fill(0, $offset, null), ...$fit['fitted'], $fit['today_estimate']];
    }

    return [
        'sales' => $sales,
        'weekly' => $comparison,
        'start' => $start,
        'as_of' => $asOf,
        'forecast_day' => $today->modify('+1 day'),
        'fit' => $fit,
        'fitted' => $fitted,
    ];
}
