<?php

/** English review polarity. The score measures direction and strength, not probability. */
function review_sentiment(string $comment): array
{
    static $words = [
        'average'=>0,
        'good'=>1, 'great'=>2, 'excellent'=>2, 'perfect'=>2, 'perfectly'=>2,
        'best'=>2, 'amazing'=>2, 'outstanding'=>2, 'love'=>2, 'loved'=>2,
        'happy'=>1, 'satisfied'=>1, 'recommend'=>1, 'recommended'=>1,
        'reliable'=>1, 'smooth'=>1, 'fast'=>1, 'genuine'=>1, 'stylish'=>1,
        'fine'=>1, 'worth'=>1, 'durable'=>1, 'comfortable'=>1, 'clear'=>1,
        'affordable'=>1, 'responsive'=>1, 'easy'=>1, 'useful'=>1,
        'bad'=>-1, 'poor'=>-2, 'worst'=>-2, 'terrible'=>-2, 'awful'=>-2,
        'disappointed'=>-2, 'disappointing'=>-2, 'dissatisfied'=>-2,
        'waste'=>-2, 'broken'=>-2, 'defective'=>-2, 'damaged'=>-2,
        'issue'=>-1, 'issues'=>-1, 'problem'=>-1, 'problems'=>-1,
        'slow'=>-1, 'laggy'=>-1, 'overheats'=>-2, 'overheating'=>-2,
        'unreliable'=>-1, 'expensive'=>-1, 'fake'=>-2, 'useless'=>-2,
    ];
    $text = strtolower(str_replace("’", "'", $comment));
    $text = str_replace(["n't", "cannot"], [" not", "not"], $text);
    $text = preg_replace('/\b(not only|not just)\b/', ' ', $text);
    $text = preg_replace('/\b(not (?:as expected|working|work|meet my expectations)|below my expectations)\b/', 'bad', $text);
    $text = preg_replace('/\b(exceeded my expectations|exactly what i was looking for|go for it)\b/', 'great', $text);
    preg_match_all('/[a-z]+|[.,!?;:\n]/', $text, $matches);
    $sum = $scope = 0;
    $multiplier = 1;
    foreach ($matches[0] as $word) {
        if (!ctype_alpha($word) || in_array($word, ['but', 'however', 'and', 'yet'], true)) {
            $scope = 0;
            $multiplier = 1;
        } elseif (in_array($word, ['not', 'no', 'never', 'without'], true)) {
            $scope = 3;
        } elseif (in_array($word, ['very', 'extremely', 'really', 'highly'], true)) {
            $multiplier = 1.5;
        } elseif (isset($words[$word])) {
            $sum += $words[$word] * $multiplier * ($scope > 0 ? -1 : 1);
            $scope = 0;
            $multiplier = 1;
        } else {
            $scope = max(0, $scope - 1);
            $multiplier = 1;
        }
    }
    return [
        'label' => $sum > 0 ? 'positive' : ($sum < 0 ? 'negative' : 'neutral'),
        'score' => $sum,
    ];
}

function submit_product_review(PDO $pdo, int $customerId, int $orderId, int $productId, int $rating, string $comment): ?string
{
    $analysis = review_sentiment($comment);
    $pdo->beginTransaction();
    try {
        // Serialize review submissions by this customer, even across different orders.
        $lock = $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
        $lock->execute([$customerId]);

        $stmt = $pdo->prepare("
            INSERT INTO reviews (customer_id, product_id, rating, review_text, sentiment, sentiment_score)
            SELECT o.customer_id, p.id, ?, ?, ?, ?
            FROM orders o
            JOIN order_items i ON i.order_id = o.id
            JOIN products p ON p.id = i.product_id
            WHERE o.id = ? AND o.customer_id = ? AND o.status = 'delivered' AND o.payment_status = 'paid'
              AND p.id = ?
              AND NOT EXISTS (
                  SELECT 1 FROM reviews r WHERE r.customer_id = o.customer_id AND r.product_id = p.id
              )
            LIMIT 1
        ");
        $stmt->execute([$rating, $comment, $analysis['label'], $analysis['score'], $orderId, $customerId, $productId]);
        $saved = $stmt->rowCount() === 1;
        $pdo->commit();
        return $saved ? null : 'You can review each product once after payment and delivery.';
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($exception->getMessage());
        return 'Unable to save your review. Please try again.';
    }
}
