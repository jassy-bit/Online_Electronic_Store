<?php

require_once __DIR__ . '/../demo_sales_config.php';

function dashboard_date($value): ?DateTimeImmutable
{
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $date : null;
}

function dashboard_order_overview(PDO $pdo, DateTimeImmutable $start, DateTimeImmutable $end, int $bucketDays, string $source = 'all'): array
{
    $range = [$start->format('Y-m-d'), $end->format('Y-m-d')];
    $sourceCondition = report_order_source($source);
    $stmt = $pdo->prepare("
        SELECT DATE(o.created_at) AS day, o.status, COUNT(*) AS orders,
               SUM(CASE WHEN o.status = 'delivered' THEN o.total_amount ELSE 0 END) AS revenue,
               SUM(CASE WHEN o.order_number LIKE ? THEN 1 ELSE 0 END) AS demo_orders
        FROM orders o WHERE o.created_at >= ? AND o.created_at < ? $sourceCondition
        GROUP BY DATE(o.created_at), o.status
    ");
    $stmt->execute([DEMO_SALES_PREFIX . '%', ...$range]);
    $totals = ['orders' => 0, 'delivered' => 0, 'revenue' => 0.0, 'demo_orders' => 0];
    $statuses = $daily = $monthly = $buckets = [];
    foreach ($stmt as $row) {
        $day = $row['day'];
        $status = $row['status'];
        $count = (int)$row['orders'];
        $delivered = $status === 'delivered' ? $count : 0;
        $amount = (float)$row['revenue'];
        $totals['orders'] += $count;
        $totals['delivered'] += $delivered;
        $totals['revenue'] += $amount;
        $totals['demo_orders'] += (int)$row['demo_orders'];
        $statuses[$status] = ($statuses[$status] ?? 0) + $count;
        $daily[$day] ??= ['orders' => 0, 'delivered' => 0, 'revenue' => 0.0];
        $daily[$day]['orders'] += $count;
        $daily[$day]['delivered'] += $delivered;
        $daily[$day]['revenue'] += $amount;
    }

    for ($day = $start; $day < $end;) {
        $firstDay = $day;
        $revenue = 0.0;
        for ($i = 0; $i < $bucketDays && $day < $end; $i++, $day = $day->modify('+1 day')) {
            $month = $day->format('Y-m');
            $monthly[$month] ??= [
                'label' => $day->format('F Y'),
                'complete' => $start <= $day->modify('first day of this month')
                    && $end >= $day->modify('first day of next month'),
                'orders' => 0, 'delivered' => 0, 'revenue' => 0.0,
            ];
            $row = $daily[$day->format('Y-m-d')] ?? null;
            if ($row) {
                $monthly[$month]['orders'] += $row['orders'];
                $monthly[$month]['delivered'] += $row['delivered'];
                $monthly[$month]['revenue'] += $row['revenue'];
                $revenue += $row['revenue'];
            }
        }
        $buckets[] = [
            'label' => $firstDay->format('d M'),
            'end' => $day->modify('-1 day')->format('d M'),
            'amount' => $revenue,
        ];
    }

    $previous = null;
    foreach ($monthly as &$month) {
        $month['change'] = $month['complete'] && ($previous['complete'] ?? false) && $previous['revenue'] > 0
            ? ($month['revenue'] - $previous['revenue']) / $previous['revenue'] : null;
        $previous = $month;
    }
    unset($month);

    $stmt = $pdo->prepare("
        SELECT o.payment_method,
               SUM(CASE WHEN o.payment_status = 'paid' AND o.status <> 'cancelled' THEN 1 ELSE 0 END) AS paid,
               SUM(CASE WHEN o.payment_status = 'pending' AND o.status <> 'cancelled' THEN 1 ELSE 0 END) AS pending
        FROM orders o WHERE o.created_at >= ? AND o.created_at < ? $sourceCondition
            AND o.payment_method IN ('cod', 'esewa')
        GROUP BY o.payment_method
    ");
    $stmt->execute($range);
    $payments = array_column($stmt->fetchAll(), null, 'payment_method');

    $stmt = $pdo->prepare("
        SELECT c.name, SUM(i.subtotal) AS revenue
        FROM orders o JOIN order_items i ON i.order_id = o.id
        JOIN products p ON p.id = i.product_id JOIN categories c ON c.id=p.category_id
        WHERE o.created_at >= ? AND o.created_at < ? AND o.status = 'delivered' $sourceCondition
        GROUP BY c.id, c.name ORDER BY revenue DESC, c.name
    ");
    $stmt->execute($range);
    $categories = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT o.id, o.order_number, o.total_amount, o.status, o.payment_method, o.payment_status,
               o.created_at, u.name AS customer_name
        FROM orders o JOIN users u ON u.id = o.customer_id
        WHERE o.created_at >= ? AND o.created_at < ? $sourceCondition
        ORDER BY o.created_at DESC, o.id DESC
        LIMIT " . ($source === 'demo' ? 12 : 6)
    );
    $stmt->execute($range);

    return [
        'totals' => $totals, 'buckets' => $buckets, 'monthly' => $monthly,
        'statuses' => $statuses, 'categories' => $categories,
        'payments' => $payments, 'recent' => $stmt->fetchAll(),
    ];
}

function dashboard_work_queue(PDO $pdo): array
{
    return $pdo->query("
        SELECT
            (SELECT COUNT(*) FROM orders
                WHERE status IN ('pending','confirmed','processing','shipped')
                AND (payment_method IS NULL OR payment_method <> 'esewa' OR payment_status = 'paid')) AS orders,
            (SELECT COUNT(*) FROM users WHERE role = 'supplier' AND status = 'pending') AS suppliers,
            (SELECT COUNT(*) FROM reviews WHERE status = 'pending') AS reviews
    ")->fetch();
}

function dashboard_recommendation_example(PDO $pdo): ?array
{
    $product = $pdo->query("
        SELECT p.id, p.name, p.category_id
        FROM products p JOIN categories c ON c.id = p.category_id AND c.status = 'active'
        WHERE p.status = 'active' AND p.stock > 0 AND EXISTS (
            SELECT 1 FROM products other
            WHERE other.category_id = p.category_id
              AND other.id <> p.id AND other.status = 'active' AND other.stock > 0
        )
        ORDER BY p.id LIMIT 1
    ")->fetch();

    if (!$product) {
        return null;
    }

    $product['recommendations'] = product_recommendations($pdo, (int)$product['id'], (int)$product['category_id']);
    return $product;
}
