<?php
require_once 'auth.php';
require_once 'database.php';
require_once 'shop_functions.php';
$key = 'ed_wish';
$title = 'Wishlist';
$ids = array_slice(array_unique(array_filter(array_map('intval', explode(',', (string)filter_input(INPUT_GET, 'ids'))))), 0, 100);
$products = [];
if ($ids) {
    $query = $pdo->prepare("SELECT p.*, c.name AS category FROM products p JOIN categories c ON c.id=p.category_id
        WHERE p.status='active' AND c.status='active' AND p.id IN (" . implode(',', array_fill(0,count($ids),'?')) . ")");
    $query->execute($ids);
    foreach ($query as $row) $products[$row['id']] = $row;
}
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $title ?> | ElectroDeals</title>
<link rel="stylesheet" href="extras.css">
<body><?php require 'navbar.php'; ?>
<main data-list="<?= $key ?>">
<h1><?= $title ?></h1>
<p>Saved on this browser. Use the heart on a product page to save it. <a href="products.php">Browse electronics</a></p>
<div class="saved">
<?php foreach ($ids as $pid): $p = $products[$pid] ?? null; ?>
<article>
<?php if ($p): ?>
<a href="products_details.php?id=<?= $pid ?>"><?php render_product_image($p); ?><h2><?= e($p['name']) ?></h2></a>
<strong>Rs. <?= number_format(unit_price($p),2) ?></strong>
<?php foreach (['category'=>'Category','brand'=>'Brand','model_number'=>'Model','discount_percentage'=>'Discount (%)','stock'=>'In stock'] as $field=>$label): ?>
<p><?= $label ?> <b><?= e($p[$field] ?? '—') ?></b></p>
<?php endforeach; ?>
<?php else: ?><p>Product unavailable</p><?php endif; ?>
<button data-save="<?= $key ?>" data-product="<?= $pid ?>">Remove</button>
</article>
<?php endforeach; ?>
</div>
<?php if (!$ids): ?><p>No products selected yet.</p><?php endif; ?>
</main><script src="saved.js"></script></body></html>