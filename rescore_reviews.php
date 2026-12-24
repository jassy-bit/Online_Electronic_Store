<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/reviews.php';

$pdo->beginTransaction();
try {
    $rows = $pdo->query('SELECT id, review_text FROM reviews FOR UPDATE')->fetchAll();
    $save = $pdo->prepare('UPDATE reviews SET sentiment = ?, sentiment_score = ?, updated_at = updated_at WHERE id = ?');
    $changed = 0;
    foreach ($rows as $row) {
        $result = review_sentiment($row['review_text']);
        $save->execute([$result['label'], $result['score'], $row['id']]);
        $changed += $save->rowCount();
    }
    $pdo->commit();
    echo "Updated $changed of " . count($rows) . " reviews.\n";
} catch (Throwable $error) {
    $pdo->rollBack();
    throw $error;
}
