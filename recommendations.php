<?php

/**
 * Rank in-stock products bought together in delivered orders, then fill the
 * shelf with in-stock products from the same category.
 */
function product_recommendations(PDO $pdo, int $productId, int $categoryId): array
{
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, p.price, p.discount_percentage, p.image, ratings.average_rating,
               COALESCE(together.order_count, 0) AS order_count
        FROM products p
        JOIN categories c ON c.id = p.category_id AND c.status = 'active'
        LEFT JOIN (
            SELECT other.product_id, COUNT(DISTINCT other.order_id) AS order_count
            FROM order_items viewed
            JOIN orders o ON o.id = viewed.order_id AND o.status = 'delivered'
            JOIN order_items other ON other.order_id = viewed.order_id
            WHERE viewed.product_id = ?
            GROUP BY other.product_id
        ) together ON together.product_id = p.id
        LEFT JOIN (
            SELECT product_id, AVG(rating) AS average_rating
            FROM reviews WHERE status = 'approved' AND rating BETWEEN 1 AND 5
            GROUP BY product_id HAVING COUNT(*) >= 3
        ) ratings ON ratings.product_id = p.id
        WHERE p.id <> ? AND p.status = 'active' AND p.stock > 0
          AND (together.order_count > 0 OR p.category_id = ?)
        ORDER BY order_count DESC, p.created_at DESC, p.id DESC
    ");
    $stmt->execute([$productId, $productId, $categoryId]);
    $products = $stmt->fetchAll();

    // Reorder only the rated products within each group with the same purchase count.
    $ratedPositions = [];
    foreach ($products as $position => $product) {
        if ($product['average_rating'] !== null) {
            $ratedPositions[$product['order_count']][] = $position;
        }
    }
    foreach ($ratedPositions as $positions) {
        $ranked = array_intersect_key($products, array_flip($positions));
        usort($ranked, static fn(array $a, array $b) => $b['average_rating'] <=> $a['average_rating']);
        foreach ($positions as $rank => $position) {
            $products[$position] = $ranked[$rank];
        }
    }
    return array_slice($products, 0, 4);
}

/** Rank categories by purchases, breaking ties with distinct products viewed in 30 days. */
function customer_recommendations(PDO $pdo, int $customerId, array $excludedIds): array
{
    $placeholders = $excludedIds ? implode(',', array_fill(0, count($excludedIds), '?')) : '0';
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, p.price, p.discount_percentage, p.stock, p.image, c.name AS category_name,
               COALESCE(preferences.units, 0) AS units
        FROM products p
        JOIN categories c ON c.id = p.category_id AND c.status = 'active'
        LEFT JOIN (
            SELECT purchased.category_id, SUM(i.quantity) AS units
            FROM orders o
            JOIN users u ON u.id = o.customer_id AND u.role = 'customer' AND u.status = 'active'
            JOIN order_items i ON i.order_id = o.id
            JOIN products purchased ON purchased.id = i.product_id
            WHERE o.customer_id = ? AND o.status = 'delivered'
            GROUP BY purchased.category_id
        ) preferences ON preferences.category_id = p.category_id
        LEFT JOIN (
            SELECT viewed.category_id, COUNT(DISTINCT v.product_id) AS interest
            FROM product_views v JOIN products viewed ON viewed.id = v.product_id
            WHERE v.customer_id = ? AND v.viewed_at >= NOW() - INTERVAL 30 DAY
            GROUP BY viewed.category_id
        ) browsing ON browsing.category_id = p.category_id
        WHERE p.status = 'active' AND p.stock > 0 AND p.id NOT IN ($placeholders)
          AND (preferences.units > 0 OR browsing.interest > 0)
          AND NOT EXISTS (
              SELECT 1
              FROM order_items bought
              JOIN orders history ON history.id = bought.order_id
              WHERE bought.product_id = p.id AND history.customer_id = ? AND history.status = 'delivered'
          )
        ORDER BY units DESC, browsing.interest DESC, p.created_at DESC, p.id DESC
        LIMIT 4
    ");
    $stmt->execute([$customerId, $customerId, ...$excludedIds, $customerId]);
    return $stmt->fetchAll();
}

function recently_viewed(PDO $pdo): array
{
    $select = "SELECT p.id, p.name, p.price, p.discount_percentage, p.stock, p.image, c.name AS category_name
               FROM products p JOIN categories c ON c.id=p.category_id";
    $active = "p.status='active' AND c.status='active'";
    if (isset($_SESSION['user_id'])) {
        if (($_SESSION['role'] ?? '') !== 'customer') return [];
        $stmt = $pdo->prepare("$select JOIN (
            SELECT product_id, MAX(id) AS last_view FROM product_views
            WHERE customer_id=? AND viewed_at >= NOW() - INTERVAL 30 DAY GROUP BY product_id
        ) v ON v.product_id=p.id WHERE $active ORDER BY v.last_view DESC LIMIT 4");
        $stmt->execute([$_SESSION['user_id']]);
    } else {
        $ids = $_SESSION['recent_products'] ?? [];
        if (!$ids) return [];
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("$select WHERE $active AND p.id IN ($marks) ORDER BY FIELD(p.id,$marks)");
        $stmt->execute(array_merge($ids, $ids));
    }
    return $stmt->fetchAll();
}
