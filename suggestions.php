<?php
require_once 'database.php';
require_once 'shop_functions.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, max-age=30');
$query = trim((string)filter_input(INPUT_GET, 'q'));
if (mb_strlen($query) < 2 || mb_strlen($query) > 80) {
    echo '[]';
    exit;
}
$term = strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']);
$match = '%' . $term . '%';
$stmt = $pdo->prepare("SELECT p.id,p.name,p.price,p.discount_percentage
    FROM products p JOIN categories c ON c.id=p.category_id
    WHERE p.status='active' AND c.status='active'
    AND (p.name LIKE ? ESCAPE '!' OR p.brand LIKE ? ESCAPE '!' OR p.model_number LIKE ? ESCAPE '!')
    ORDER BY (p.name LIKE ? ESCAPE '!') DESC, p.stock>0 DESC, p.name, p.id LIMIT 6");
$stmt->execute([$match, $match, $match, $term . '%']);
$results = [];
foreach ($stmt as $row) {
    $results[] = ['id'=>(int)$row['id'], 'name'=>$row['name'], 'price'=>number_format(unit_price($row), 2)];
}
echo json_encode($results, JSON_INVALID_UTF8_SUBSTITUTE);
