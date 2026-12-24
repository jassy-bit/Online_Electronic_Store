<?php
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../shop_functions.php';
require_once __DIR__ . '/../inventory_analytics.php';
require_once __DIR__ . '/../recommendations.php';
require_once __DIR__ . '/purchase_analysis.php';
require_once __DIR__ . '/sales_trend.php';
require_once __DIR__ . '/dashboard_data.php';

$now = new DateTimeImmutable('now');
$today = $now->setTime(0, 0);
$presets = [7, 30, 90];
$days = filter_input(INPUT_GET, 'days', FILTER_VALIDATE_INT);
$from = dashboard_date($_GET['from'] ?? null);
$to = dashboard_date($_GET['to'] ?? null);
$customRange = $from && $to && $from <= $to && $from->diff($to)->days <= 365;
$invalidRange = (isset($_GET['from']) || isset($_GET['to'])) && !$customRange;
$isPreset = in_array($days, $presets, true);
$source = ($_GET['source'] ?? '') === 'live' ? 'live' : 'all';
if ($customRange) {
    $start = $from;
    $through = $to;
} else {
    $start = $isPreset ? $today->modify('-' . ($days - 1) . ' days') : sales_trend_start($today);
    $through = $today;
}
$range = ['from' => $start->format('Y-m-d'), 'to' => $through->format('Y-m-d'), 'source' => $source];
$bucketDays = max(1, (int)ceil(($start->diff($through)->days + 1) / 14));
$overview = dashboard_order_overview($pdo, $start, $through->modify('+1 day'), $bucketDays, $source);

if (($_GET['export'] ?? '') === 'monthly') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="electrodeals-monthly-' . $range['from'] . '-to-' . $range['to'] . '-' . $source . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Month','Complete month','Orders placed','Delivered orders','Revenue with delivery (NPR)','Revenue change (%)','Order source'], ',', '"', '');
    foreach ($overview['monthly'] as $month => $row) {
        fputcsv($output, [$month, $row['complete'] ? 'Yes' : 'No', $row['orders'], $row['delivered'],
            number_format($row['revenue'], 2, '.', ''), $row['change'] === null ? '' : round($row['change'] * 100, 2), $source], ',', '"', '');
    }
    exit;
}

$salesLink = 'sales.php?' . http_build_query(['start_date' => $range['from'], 'end_date' => $range['to'], 'source' => $source]);
$ordersLink = 'orders.php?' . http_build_query($range);
$totals = $overview['totals'];
$average = $totals['delivered'] ? $totals['revenue'] / $totals['delivered'] : 0;
$peak = max(array_column($overview['buckets'], 'amount'));
$categoryTotal = array_sum(array_column($overview['categories'], 'revenue'));

$work = dashboard_work_queue($pdo);
$products = inventory_report($pdo);
$inventoryAlerts = [];
$outOfStock = 0;
foreach ($products as $product) {
    $available = (int)$product['stock'];
    $restock = recommended_restock((int)$product['units'], $available);
    $outOfStock += $available === 0 ? 1 : 0;
    if ($available === 0 || $restock > 0) {
        $inventoryAlerts[] = $product + ['restock' => $restock];
    }
}

$discounts = inventory_discount_suggestions($products);
$customers = customer_purchase_analysis($pdo);
$trend = sales_trend($pdo, $now, $source);
$choices = $pdo->query("SELECT p.id, p.category_id, p.name FROM products p
    JOIN categories c ON c.id = p.category_id AND c.status = 'active'
    WHERE p.status = 'active' ORDER BY p.name")->fetchAll();
$selected = filter_input(INPUT_GET, 'preview', FILTER_VALIDATE_INT);
$example = array_column($choices, null, 'id')[$selected] ?? null;
if ($example) {
    $example['recommendations'] = product_recommendations($pdo, $selected, (int)$example['category_id']);
} else {
    $example = dashboard_recommendation_example($pdo);
}
$activities = $pdo->query("
    SELECT a.action, a.description, a.created_at, u.name AS admin_name
    FROM admin_activity a LEFT JOIN users u ON u.id = a.admin_id
    ORDER BY a.created_at DESC, a.id DESC LIMIT 4
")->fetchAll();

function dashboard_money($amount): string
{
    return 'Rs. ' . number_format((float)$amount, 2);
}

$paymentLabels = ['cod' => 'Cash on Delivery', 'esewa' => 'eSewa'];
$metrics = [
    ['Delivered revenue', dashboard_money($totals['revenue']), 'Includes shipping'],
    ['Orders placed', number_format($totals['orders']), 'All order statuses'],
    ['Delivered orders', number_format($totals['delivered']), 'Completed sales'],
    ['Average order value', dashboard_money($average), 'Per delivered order'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Overview | ElectroDeals</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="dashboard.css">
</head>
<body class="electrodeals-dashboard">
<div class="admin-layout">
    <?php include 'sidebar.php'; ?>
    <main class="admin-main">
        <?php include 'header.php'; ?>
        <div class="overview">
            <header class="overview-hero">
                <div>
                    <h1>Sales overview</h1>
                    <p>Track delivered sales, compare months, and review fulfillment.</p>
                </div>
                <div class="overview-hero-actions">
                    <a class="overview-button" href="orders.php">Manage orders</a>
                    <a class="overview-button primary" href="products.php?add=1">Add product</a>
                </div>
            </header>

            <form class="overview-card overview-filters" method="get">
                <?php if ($example && $selected): ?><input type="hidden" name="preview" value="<?= (int)$selected ?>"><?php endif; ?>
                <label>From<input type="date" name="from" value="<?= admin_e($range['from']) ?>" required></label>
                <label>Through<input type="date" name="to" value="<?= admin_e($range['to']) ?>" required></label>
                <label>Order source<select name="source">
                    <?php foreach (['live' => 'Store checkouts', 'all' => 'All orders'] as $value => $label): ?>
                        <option value="<?= $value ?>" <?= $source === $value ? 'selected' : '' ?>><?= admin_e($label) ?></option>
                    <?php endforeach; ?>
                </select></label>
                <button class="overview-button primary" type="submit">Apply filters</button>
                <a class="overview-link" href="sales_overview.php?source=live&amp;days=30">Store last 30 days</a>
                <?php if ($invalidRange): ?><p class="overview-filter-error" role="alert">Enter valid dates spanning no more than 366 days.</p><?php endif; ?>
            </form>

            <dl class="overview-metrics">
                <?php foreach ($metrics as [$label, $value, $note]): ?>
                    <div>
                        <dt><?= admin_e($label) ?></dt>
                        <dd><?= admin_e($value) ?></dd>
                        <small><?= admin_e($note) ?></small>
                    </div>
                <?php endforeach; ?>
            </dl>

            <p class="overview-subtext">Delivered revenue includes delivery fees.</p>
            <section class="overview-card" aria-labelledby="overview-monthly">
                <header class="overview-card-header">
                    <div><h2 id="overview-monthly">Monthly sales comparison</h2><p>Revenue change compares consecutive full months with a nonzero starting value.</p></div>
                    <a class="overview-button" href="sales_overview.php?<?= admin_e(http_build_query($range + ['export' => 'monthly'])) ?>">Download monthly CSV</a>
                </header>
                <div class="overview-table-scroll" tabindex="0" role="region" aria-label="Monthly sales totals">
                    <table class="overview-table">
                        <thead><tr><th scope="col">Month</th><th scope="col">Orders placed</th><th scope="col">Delivered</th><th scope="col">Revenue</th><th scope="col">Revenue change</th></tr></thead>
                        <tbody>
                        <?php foreach ($overview['monthly'] as $row): ?>
                            <tr><th scope="row"><?= admin_e($row['label']) ?><?php if (!$row['complete']): ?><small>Partial month</small><?php endif; ?></th>
                                <td><?= $row['orders'] ?></td><td><?= $row['delivered'] ?></td>
                                <td><?= dashboard_money($row['revenue']) ?></td>
                                <td><?= $row['change'] === null ? '&mdash;' : admin_e(sprintf('%+.1f%%', $row['change'] * 100)) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="overview-grid overview-primary">
                <section class="overview-card" aria-labelledby="overview-sales">
                    <header class="overview-card-header">
                        <div>
                            <h2 id="overview-sales">Sales Analysis</h2>
                            <p>Delivered revenue by order placement date in the selected period.</p>
                        </div>
                        <a class="overview-link" href="<?= admin_e($salesLink) ?>">Sales report <span aria-hidden="true">&rarr;</span></a>
                    </header>
                    <?php if ($peak > 0): ?>
                        <div class="overview-sales-chart" aria-hidden="true">
                            <?php foreach ($overview['buckets'] as $bucket): ?>
                                <div class="overview-bar-track" title="<?= admin_e($bucket['label'] . ' – ' . $bucket['end'] . ' · ' . dashboard_money($bucket['amount'])) ?>">
                                    <div class="overview-bar" style="--bar-height: <?= round($bucket['amount'] / $peak * 100, 2) ?>%"></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="overview-chart-dates"><span><?= $start->format('d M Y') ?></span><span><?= $through->format('d M Y') ?></span></div>
                        <details class="overview-chart-detail"><summary>Revenue by date group</summary>
                            <table class="overview-table"><thead><tr><th scope="col">Period</th><th scope="col">Revenue</th></tr></thead><tbody>
                                <?php foreach ($overview['buckets'] as $bucket): ?>
                                    <tr><td><?= admin_e($bucket['label'] . ($bucket['end'] !== $bucket['label'] ? ' – ' . $bucket['end'] : '')) ?></td>
                                        <td><?= dashboard_money($bucket['amount']) ?></td></tr>
                                <?php endforeach; ?>
                            </tbody></table>
                        </details>
                    <?php else: ?>
                        <div class="overview-empty">No delivered orders were placed in this period.</div>
                    <?php endif; ?>
                </section>

                <section class="overview-card" aria-labelledby="overview-category">
                    <header class="overview-card-header">
                        <div><h2 id="overview-category">Revenue by category</h2><p>Delivered merchandise, excluding delivery fees.</p></div>
                    </header>
                    <?php if (!$categoryTotal): ?><p class="overview-empty">No delivered merchandise in this range.</p><?php endif; ?>
                    <?php foreach ($overview['categories'] as $category): $share = $categoryTotal ? $category['revenue'] / $categoryTotal : 0; ?>
                        <div class="overview-category"><div><span><?= admin_e($category['name']) ?></span><strong><?= number_format($share * 100, 1) ?>%</strong></div>
                            <meter min="0" max="1" value="<?= $share ?>" aria-label="<?= admin_e($category['name'] . ' share of merchandise revenue') ?>"></meter>
                            <small><?= dashboard_money($category['revenue']) ?></small></div>
                    <?php endforeach; ?>
                </section>
            </div>

            <div class="overview-grid overview-models">
                <section class="overview-card" aria-labelledby="overview-fulfillment">
                    <header class="overview-card-header"><h2 id="overview-fulfillment">Fulfillment breakdown</h2></header>
                    <dl class="overview-details">
                        <?php foreach (['pending','confirmed','processing','shipped','delivered','cancelled'] as $state): ?>
                            <div><dt><span class="overview-status <?= $state ?>"><?= ucfirst($state) ?></span></dt>
                                <dd><?= (int)($overview['statuses'][$state] ?? 0) ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                </section>
                <section class="overview-card" aria-labelledby="overview-payments">
                    <header class="overview-card-header">
                        <div><h2 id="overview-payments">Payment Options</h2><p>Paid and pending orders in the selected period.</p></div>
                    </header>
                    <div class="overview-payment">
                        <div><h3>Cash on Delivery</h3><p>Record cash collection when an order is delivered.</p></div>
                        <strong><?= (int)($overview['payments']['cod']['paid'] ?? 0) ?> paid</strong>
                        <span><?= (int)($overview['payments']['cod']['pending'] ?? 0) ?> awaiting collection</span>
                    </div>
                    <?php if (isset($overview['payments']['esewa'])): ?>
                    <div class="overview-payment">
                        <div><h3>eSewa (Test)</h3><p>Sandbox payments require gateway verification.</p></div>
                        <strong><?= (int)($overview['payments']['esewa']['paid'] ?? 0) ?> verified</strong>
                        <span><?= (int)($overview['payments']['esewa']['pending'] ?? 0) ?> awaiting payment</span>
                    </div>
                    <?php endif; ?>
                    <a class="overview-link" href="orders.php">Open orders <span aria-hidden="true">&rarr;</span></a>
                </section>
            </div>

            <section class="overview-queue" aria-label="Open work across all dates">
                <h2>Store work queue</h2>
                <a href="orders.php"><strong><?= (int)$work['orders'] ?></strong><span>Orders to fulfill</span></a>
                <a href="pending_suppliers.php"><strong><?= (int)$work['suppliers'] ?></strong><span>Supplier applications</span></a>
                <a href="reviews.php?status=pending"><strong><?= (int)$work['reviews'] ?></strong><span>Reviews to moderate</span></a>
            </section>

            <div class="overview-grid overview-decisions">
                <section class="overview-card" aria-labelledby="overview-inventory">
                    <header class="overview-card-header">
                        <div><h2 id="overview-inventory">Smart Inventory</h2><p>Reorder estimates use 30 days of delivered sales.</p></div>
                    </header>
                    <div class="overview-highlight"><strong><?= $outOfStock ?></strong><span> out of stock</span></div>
                    <?php if ($inventoryAlerts): ?>
                        <ul class="overview-items">
                            <?php foreach (array_slice($inventoryAlerts, 0, 3) as $product): ?>
                                <li>
                                    <a href="products.php?edit=<?= (int)$product['id'] ?>"><?= admin_e($product['name']) ?></a>
                                    <span><?= $product['restock'] ? 'Order ' . $product['restock'] : 'Out of stock' ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="overview-empty">No active products currently need a reorder.</p>
                    <?php endif; ?>
                    <a class="overview-link" href="reports.php#inventory">Inventory decisions (<?= count($inventoryAlerts) ?> alerts) <span aria-hidden="true">&rarr;</span></a>
                </section>

                <section class="overview-card" aria-labelledby="overview-discounts">
                    <header class="overview-card-header">
                        <div><h2 id="overview-discounts">Discount Recommendations</h2><p>Suggested markdowns for slow-moving stock.</p></div>
                    </header>
                    <div class="overview-highlight"><strong><?= count($discounts) ?></strong><span> to review</span></div>
                    <?php if ($discounts): ?>
                        <ul class="overview-items">
                            <?php foreach (array_slice($discounts, 0, 3) as $discount): ?>
                                <li><span><?= admin_e($discount['name']) ?></span><strong><?= (int)$discount['suggested_discount'] ?>% off</strong></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="overview-empty">No products currently qualify for a new discount.</p>
                    <?php endif; ?>
                    <a class="overview-link" href="reports.php#discounts">Review and apply discounts <span aria-hidden="true">&rarr;</span></a>
                </section>

                <section class="overview-card" aria-labelledby="overview-customers">
                    <header class="overview-card-header">
                        <div><h2 id="overview-customers">Customer Purchase Analysis</h2><p>Lifetime activity from delivered orders.</p></div>
                    </header>
                    <?php if ($customers['buyers']): ?>
                        <dl class="overview-details">
                            <div><dt>Customers who purchased</dt><dd><?= number_format($customers['buyers']) ?></dd></div>
                            <div><dt>Repeat purchase rate</dt><dd><?= number_format($customers['repeat_rate'], 1) ?>%</dd></div>
                            <div><dt>Average order value</dt><dd><?= dashboard_money($customers['average_order']) ?></dd></div>
                        </dl>
                    <?php else: ?>
                        <p class="overview-empty">Customer spending and repeat purchase metrics appear after the first delivery.</p>
                    <?php endif; ?>
                    <a class="overview-link" href="reports.php#customer-purchases">Customer report <span aria-hidden="true">&rarr;</span></a>
                </section>
            </div>

            <div class="overview-grid overview-models">
                <section class="overview-card" aria-labelledby="overview-trend">
                    <header class="overview-card-header">
                        <div><h2 id="overview-trend">Sales trends</h2><p><?= $trend['start']->format('d M Y') ?> through <?= $today->format('d M Y') ?>, Nepal time.</p></div>
                    </header>
                    <p class="overview-subtext">Last 7 days including today <strong><?= dashboard_money($trend['weekly']['recent']) ?></strong><br>
                        Previous 7 days <strong><?= dashboard_money($trend['weekly']['prior']) ?></strong></p>
                    <h3>Linear regression forecast</h3>
                    <?php if ($trend['fit']): ?>
                        <div class="overview-highlight">
                            <strong><?= dashboard_money($trend['fit']['forecast']) ?></strong>
                            <span> estimated for <?= admin_e($trend['forecast_day']->format('d M Y')) ?></span>
                        </div>
                        <p class="overview-subtext">The fitted line changes by <?= $trend['fit']['slope'] < 0 ? '&minus;' : '+' ?><?= dashboard_money(abs($trend['fit']['slope'])) ?> per day.</p>
                    <?php else: ?>
                        <p class="overview-empty">The forecast appears after at least three completed days with delivered sales in this date range.</p>
                    <?php endif; ?>
                    <a class="overview-link" href="reports.php?source=<?= admin_e($source) ?>#trend">Open trend analysis <span aria-hidden="true">&rarr;</span></a>
                </section>

                <section class="overview-card" aria-labelledby="overview-recommendations">
                    <header class="overview-card-header">
                        <div><h2 id="overview-recommendations">Smart Product Recommendations</h2><p>Suggests items bought together and in-stock alternatives in the same category.</p></div>
                    </header>
                    <?php if ($choices): ?>
                        <form action="sales_overview.php#overview-recommendations" method="get">
                            <?php foreach ($range as $key => $value): ?>
                                <input type="hidden" name="<?= $key ?>" value="<?= admin_e($value) ?>">
                            <?php endforeach; ?>
                            <select name="preview" aria-label="Preview recommendations for product" style="max-width:100%;padding:8px">
                                <?php foreach ($choices as $choice): ?>
                                    <option value="<?= (int)$choice['id'] ?>" <?= ($example['id'] ?? null) == $choice['id'] ? 'selected' : '' ?>><?= admin_e($choice['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="overview-link">Preview</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($example && $example['recommendations']): ?>
                        <p class="overview-subtext"><strong>Example:</strong> <?= admin_e($example['name']) ?></p>
                        <ul class="overview-items">
                            <?php foreach ($example['recommendations'] as $suggestion): ?>
                                <li><span><?= admin_e($suggestion['name']) ?></span><span><?= (int)$suggestion['order_count'] > 0 ? 'Bought together' : 'Same category' ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                        <a class="overview-link" href="../products_details.php?id=<?= (int)$example['id'] ?>">See on storefront <span aria-hidden="true">&rarr;</span></a>
                    <?php else: ?>
                        <p class="overview-empty">Add in-stock products to the same category to show related choices.</p>
                    <?php endif; ?>
                </section>
            </div>

            <section class="overview-card" aria-labelledby="overview-orders">
                <header class="overview-card-header">
                    <div><h2 id="overview-orders">Recent orders</h2><p>Open an order to inspect its product lines and payment status.</p></div>
                    <a class="overview-link" href="<?= admin_e($ordersLink) ?>">All orders in this period <span aria-hidden="true">&rarr;</span></a>
                </header>
                <div class="overview-table-scroll" tabindex="0" role="region" aria-label="Recent order details">
                    <table class="overview-table">
                        <thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Amount</th><th scope="col">Payment</th><th scope="col">Order status</th></tr></thead>
                        <tbody>
                            <?php foreach ($overview['recent'] as $order): ?>
                                <tr>
                                    <th scope="row"><a href="orders.php?view=<?= (int)$order['id'] ?>"><?= admin_e($order['order_number']) ?></a><small><?= date('d M Y, H:i:s', strtotime($order['created_at'])) ?><?= str_starts_with($order['order_number'], DEMO_SALES_PREFIX) ? ' · Simulated' : '' ?></small></th>
                                    <td><?= admin_e($order['customer_name']) ?></td>
                                    <td><?= dashboard_money($order['total_amount']) ?></td>
                                    <td><?= admin_e($paymentLabels[$order['payment_method'] ?? ''] ?? 'Not recorded') ?><small><?= admin_e(ucfirst($order['payment_status'])) ?></small></td>
                                    <td><span class="overview-status <?= admin_e($order['status']) ?>"><?= admin_e(ucfirst($order['status'])) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$overview['recent']): ?><tr><td colspan="5">No orders in this period.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="overview-card" aria-labelledby="overview-activity">
                <header class="overview-card-header">
                    <h2 id="overview-activity">Recent Admin Activity</h2>
                    <a class="overview-link" href="activity.php">Activity log <span aria-hidden="true">&rarr;</span></a>
                </header>
                <?php if ($activities): ?>
                    <ul class="overview-activity">
                        <?php foreach ($activities as $activity): ?>
                            <li><div><strong><?= admin_e($activity['action']) ?></strong><p><?= admin_e($activity['description']) ?></p></div>
                                <small><?= admin_e($activity['admin_name'] ?? 'Admin') ?> &middot; <?= date('d M, H:i', strtotime($activity['created_at'])) ?></small></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="overview-empty">No admin activity has been recorded yet.</p>
                <?php endif; ?>
            </section>
        </div>

        <?php include 'footer.php'; ?>
