<?php

function customer_delivered_totals(PDO $pdo, int $customerId): array
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS orders, COALESCE(SUM(total_amount), 0) AS spend,
               MAX(created_at) AS last_order
        FROM orders
        WHERE customer_id = ? AND status = 'delivered'
    ");
    $stmt->execute([$customerId]);
    return $stmt->fetch();
}

function customer_purchase_analysis(PDO $pdo): array
{
    $customers = $pdo->query("
        SELECT u.id, u.name, COUNT(*) AS orders, SUM(o.total_amount) AS spend,
               MAX(o.created_at) AS last_order
        FROM orders o
        JOIN users u ON u.id = o.customer_id
        WHERE o.status = 'delivered'
        GROUP BY u.id, u.name
        ORDER BY spend DESC, orders DESC, u.id
    ")->fetchAll();

    $buyers = count($customers);
    $repeat = 0;
    $totalSpend = 0;
    $orderCount = 0;
    foreach ($customers as $customer) {
        $orders = (int)$customer['orders'];
        $repeat += $orders >= 2 ? 1 : 0;
        $orderCount += $orders;
        $totalSpend += (float)$customer['spend'];
    }

    return [
        'buyers' => $buyers,
        'repeat' => $repeat,
        'repeat_rate' => $buyers > 0 ? 100 * $repeat / $buyers : 0,
        'average_order' => $orderCount > 0 ? $totalSpend / $orderCount : 0,
        'customers' => array_slice($customers, 0, 10),
    ];
}
