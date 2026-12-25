<?php

// Use the past 30 calendar dates (including today) and a seven-day supplier lead time.
const DEMAND_DAYS = 30;
const LEAD_DAYS = 7;
const STOCK_BUFFER = 2;

function reorder_point(int $unitsSold): int
{
    return (int)ceil($unitsSold * LEAD_DAYS / DEMAND_DAYS) + STOCK_BUFFER;
}

function inventory_report(PDO $pdo, ?int $productId = null, ?int $supplierId = null): array
{
    $start = new DateTimeImmutable('today -' . (DEMAND_DAYS - 1) . ' days');
    $end = new DateTimeImmutable('tomorrow');
    $filters = ["p.status = 'active'"];
    $params = [$start->format('Y-m-d'), $end->format('Y-m-d')];
    if ($productId !== null) {
        $filters[] = 'p.id = ?';
        $params[] = $productId;
    }
    if ($supplierId !== null) {
        $filters[] = 'p.supplier_id = ?';
        $params[] = $supplierId;
    }
    $where = implode(' AND ', $filters);
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, p.stock, p.price, p.discount_percentage, p.created_at,
               COALESCE(demand.units, 0) AS units, COALESCE(demand.revenue, 0) AS revenue
        FROM products p
        LEFT JOIN (
            SELECT i.product_id, SUM(i.quantity) AS units, SUM(i.subtotal) AS revenue
            FROM order_items i
            JOIN orders o ON o.id = i.order_id
            WHERE o.status = 'delivered' AND o.created_at >= ? AND o.created_at < ?
            GROUP BY i.product_id
        ) demand ON demand.product_id = p.id
        WHERE $where
        ORDER BY p.stock ASC, p.name ASC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    if ($productId === null && $supplierId === null && ($_SESSION['role'] ?? '') === 'admin') {
        $count = 0;
        foreach ($rows as $row) {
            if (!$row['stock'] || recommended_restock((int)$row['units'], (int)$row['stock'])) {
                $count++;
            }
        }
        $_SESSION['stock_alerts'] = ['count' => $count, 'expires' => time() + 30];
    }
    return $rows;
}

function recommended_restock(int $unitsSold, int $stock): int
{
    if ($unitsSold === 0 || $stock > reorder_point($unitsSold)) {
        return 0;
    }
    $target = (int)ceil($unitsSold * (2 * LEAD_DAYS) / DEMAND_DAYS) + STOCK_BUFFER;
    return max(1, $target - $stock);
}

function recommended_discount(array $product, ?DateTimeImmutable $today = null): ?int
{
    $today ??= new DateTimeImmutable('today');
    $listed = new DateTimeImmutable($product['created_at']);
    $stock = (int)$product['stock'];
    $sold = (int)$product['units'];

    if ($listed > $today->modify('-' . DEMAND_DAYS . ' days') || $stock < 10
        || (float)$product['price'] <= 0 || $sold > 5) {
        return null;
    }

    $percent = $sold === 0 ? 15 : ($sold <= 2 ? 10 : 5);
    return $percent > (float)$product['discount_percentage'] ? $percent : null;
}

function inventory_discount_suggestions(array $products): array
{
    $today = new DateTimeImmutable('today');
    $suggestions = [];
    foreach ($products as $product) {
        $percent = recommended_discount($product, $today);
        if ($percent !== null) {
            $suggestions[] = $product + ['suggested_discount' => $percent];
        }
    }
    usort($suggestions, static fn(array $first, array $second) =>
        $second['suggested_discount'] <=> $first['suggested_discount']
            ?: $second['stock'] <=> $first['stock']);
    return $suggestions;
}


// Assign the product that crosses a threshold to the class it started in.
function demand_forecast(array $inventory): array
{
    usort($inventory, static fn($a, $b) =>
        $b['revenue'] <=> $a['revenue'] ?: $a['id'] <=> $b['id']);
    $total = array_sum(array_column($inventory, 'revenue'));
    $running = 0;
    $rows = [];
    foreach ($inventory as $product) {
        $sales = (float)$product['revenue'];
        $class = $sales <= 0 ? 'C' : ($running < $total * 0.80 ? 'A' : ($running < $total * 0.95 ? 'B' : 'C'));
        $running += $sales;
        $rows[] = [
            $product['name'], $class, (int)$product['stock'], (int)$product['units'],
            $sales, round($product['units'] * 7 / DEMAND_DAYS, 2),
            round($sales * 7 / DEMAND_DAYS, 2)
        ];
    }
    return $rows;
}
