<?php
/* =========================================================
   products_details.php  -  Single product page
   ========================================================= */
require_once "auth.php";
if (function_exists('ob_gzhandler') && !ini_get('zlib.output_compression')) {
    ob_start('ob_gzhandler');
}
require_once "database.php";
require_once "shop_functions.php";
require_once "recommendations.php";

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8"); }

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$id || $id <= 0) { header("Location: products.php"); exit; }

try {
    /* product + category + supplier */
    $st = $pdo->prepare("
        SELECT p.*, c.name AS category_name,
               s.company_name, s.status AS supplier_status
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        LEFT JOIN suppliers  s ON s.id = p.supplier_id
        WHERE p.id = :id AND p.status = 'active' AND c.status = 'active'
        LIMIT 1
    ");
    $st->execute([":id" => $id]);
    $product = $st->fetch();
    if (!$product) { header("Location: products.php"); exit; }

    /* approved reviews */
    $st = $pdo->prepare("
        SELECT r.rating, r.review_text, r.created_at, u.name,
               EXISTS(SELECT 1 FROM orders o JOIN order_items i ON i.order_id=o.id
                      WHERE o.customer_id=r.customer_id AND i.product_id=r.product_id
                      AND o.status='delivered' AND o.payment_status='paid'
                      AND o.created_at<=r.created_at) AS verified
        FROM reviews r JOIN users u ON u.id = r.customer_id
        WHERE r.product_id = :id AND r.status = 'approved' AND r.rating BETWEEN 1 AND 5
        ORDER BY r.created_at DESC, r.id DESC LIMIT 20
    ");
    $st->execute([":id" => $id]);
    $reviews = $st->fetchAll();

    $st = $pdo->prepare("
        SELECT rating, COUNT(*) AS total
        FROM reviews WHERE product_id = ? AND status = 'approved' AND rating BETWEEN 1 AND 5
        GROUP BY rating
    ");
    $st->execute([$id]);
    $ratingTotals = $st->fetchAll();

    /* units sold (shown as "orders") */
    $st = $pdo->prepare("SELECT COALESCE(SUM(quantity),0) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE oi.product_id = :id AND o.status = 'delivered'");
    $st->execute([":id" => $id]);
    $ordersCount = (int)$st->fetchColumn();

    /* items sold by this supplier */
    $st = $pdo->prepare("SELECT COUNT(*) FROM products WHERE supplier_id = :s AND status='active'");
    $st->execute([":s" => $product["supplier_id"]]);
    $supplierItems = (int)$st->fetchColumn();

    $recommendedProducts = product_recommendations($pdo, (int)$product['id'], (int)$product['category_id']);

    if (!isset($_SESSION['user_id'])) {
        $_SESSION['recent_products'] = array_slice(array_unique(array_merge([$id], $_SESSION['recent_products'] ?? [])), 0, 4);
    }
    /* record the view (ignore failures) */
    try {
        $pdo->prepare("INSERT INTO product_views (customer_id, product_id) VALUES (:u, :p)")
            ->execute([":u" => $_SESSION["user_id"] ?? null, ":p" => $id]);
    } catch (PDOException $e) {}

} catch (PDOException $e) {
    header("Location: products.php"); exit;
}

/* rating summary */
$count = 0;
$points = 0;
$dist  = [5=>0,4=>0,3=>0,2=>0,1=>0];
foreach ($ratingTotals as $row) {
    $rating = (int)$row['rating'];
    $total = (int)$row['total'];
    $dist[$rating] = $total;
    $count += $total;
    $points += $rating * $total;
}
$avg = $count ? $points / $count : 0;
function stars($n) { $n = (int)round($n); return str_repeat("★", $n) . str_repeat("☆", 5 - $n); }

$samplePhoto = str_starts_with((string)$product["model_number"], "ED-DEMO-");
$stock = (int)$product["stock"];
$flash = $_SESSION["flash"] ?? null; unset($_SESSION["flash"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($product["name"]) ?> | ElectroDeals</title>
<link rel="stylesheet" href="navbar.css">
<link rel="stylesheet" href="style.css">
</head>
<body class="shop">

<?php require_once "navbar.php"; ?>

<main class="shop-wrap">

    <div class="crumbs">
        <a href="index.php">Home</a><i>/</i>
        <a href="products.php">Electronics</a><i>/</i>
        <a href="products.php?category=<?= urlencode((string)$product["category_name"]) ?>"><?= e($product["category_name"] ?? "Products") ?></a><i>/</i>
        <span class="cur"><?= e($product["name"]) ?></span>
    </div>

    <?php if ($flash): ?><div class="flash <?= e($flash["type"]) ?>"><?= e($flash["msg"]) ?></div><?php endif; ?>

    <div class="pd">

        <figure class="product-photo">
            <div class="stage">
                <?php render_product_image($product, $samplePhoto ? "Illustrative product photo" : $product["name"], false); ?>
            </div>
            <?php if ($samplePhoto): ?><figcaption>Illustrative photo</figcaption><?php endif; ?>
            <?php if (product_image($product)): ?>
                <button type="button" class="zoom-open" aria-haspopup="dialog">Zoom image</button>
                <dialog id="product-zoom" aria-label="Product image">
                    <form method="dialog">
                        <button type="button" id="zoom-toggle">Zoom in</button>
                        <button autofocus>Close</button>
                    </form>
                    <div class="zoom-scroll"></div>
                </dialog>
                <script>
                (() => {
                    const dialog = document.getElementById('product-zoom');
                    const open = dialog.previousElementSibling;
                    const original = open.closest('figure').querySelector('.stage img');
                    const toggle = document.getElementById('zoom-toggle');
                    const panel = dialog.querySelector('.zoom-scroll');
                    function zoom(active) {
                        panel.classList.toggle('magnified', active);
                        toggle.textContent = active ? 'Fit image' : 'Zoom in';
                        panel.scrollLeft = (panel.scrollWidth - panel.clientWidth) / 2;
                        panel.scrollTop = (panel.scrollHeight - panel.clientHeight) / 2;
                    }
                    function show() {
                        if (!panel.firstChild) panel.append(original.cloneNode());
                        dialog.showModal();
                        zoom(true);
                    }
                    open.onclick = original.onclick = show;
                    toggle.onclick = panel.onclick = () => zoom(!panel.classList.contains('magnified'));
                    dialog.onclick = event => { if (event.target === dialog) dialog.close(); };
                })();
                </script>
            <?php endif; ?>
        </figure>

        <aside class="pd-info">
            <h1><?= e($product["name"]) ?></h1>

            <div class="pd-price">Rs. <?= number_format(unit_price($product), 2) ?></div>

            <div class="rating">
                <span class="stars"><?= stars($avg) ?></span>
                <b style="color:var(--star)"><?= $count ? number_format($avg, 1) : "New" ?></b>
                <span>•</span><span>🛍 <?= $ordersCount ?> units sold</span>
            </div>

            <dl class="meta">
                <dt>Brand:</dt><dd><?= e($product["brand"] ?: "—") ?></dd>
                <dt>Model:</dt><dd><?= e($product["model_number"] ?: "—") ?></dd>
                <dt>Stock:</dt>
                <dd class="<?= $stock > 0 ? "stock-ok" : "stock-no" ?>"><?= $stock > 0 ? "In stock ($stock left)" : "Out of stock" ?></dd>
            </dl>

            <form method="POST" action="add_to_cart.php" id="buyForm">
                    <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$product["id"] ?>">
                <input type="hidden" name="back" value="<?= e("products_details.php?id=" . $id) ?>">

                <label class="opt-label" for="qty">Quantity</label>
                <div class="qty">
                    <button type="button" data-d="-1" aria-label="Decrease">−</button>
                    <input id="qty" name="quantity" type="number" value="1" min="1" max="<?= max(1, $stock) ?>">
                    <button type="button" data-d="1" aria-label="Increase">+</button>
                </div>

 
                <div class="buy-row">
                    <button class="btn btn-blue" <?= $stock <= 0 ? "disabled" : "" ?>>🛒 Add to cart</button>
                    <button class="btn btn-blue-soft" type="submit" name="buy_now" value="1" <?= $stock <= 0 ? "disabled" : "" ?>>Buy now</button>
                    <button class="wish" type="button" id="wish" data-save="ed_wish" data-product="<?= (int)$product['id'] ?>" aria-label="Wishlist">♡</button>
                </div>
            </form>

            <div class="box">
                <div class="seller">
                    <div class="logo">🏪</div>
                    <div><b><?= e($product["company_name"] ?: "ElectroDeals") ?></b>
                         <small>⭐ <?= $count ? number_format($avg, 1) : "New" ?> • <?= $supplierItems ?> items listed</small></div>
                </div>
                <a class="btn btn-ghost btn-block" href="products.php?category=<?= urlencode((string)$product["category_name"]) ?>">More from this category</a>
            </div>

            <div class="box">
                <div class="big-rate"><span class="stars" style="font-size:26px"><?= stars($avg) ?></span>
                    <?= $count ? number_format($avg, 1) : "0.0" ?> out of 5</div>
                <small style="color:var(--muted)"><?= $count ?> rating<?= $count === 1 ? "" : "s" ?></small>
                <?php foreach ($dist as $star => $n): $pct = $count ? round($n / $count * 100) : 0; ?>
                    <div class="bar-row"><span><?= $star ?> ★</span><div class="bar"><i style="width:<?= $pct ?>%"></i></div></div>
                <?php endforeach; ?>
            </div>
        </aside>

        <section class="product-information" aria-label="Product information">
            <div class="tabs" role="tablist">
                <button class="on" data-tab="t-desc">Description</button>
                <button data-tab="t-rev">Reviews (<?= $count ?>)</button>
                <button data-tab="t-co">Company</button>
            </div>

            <div class="tab-panel on" id="t-desc">
                <p><?= nl2br(e($product["description"] ?: "No description available.")) ?></p>
                <table class="specs">
                    <tr><td>Brand</td><td><?= e($product["brand"] ?: "—") ?></td></tr>
                    <tr><td>Model number</td><td><?= e($product["model_number"] ?: "—") ?></td></tr>
                    <tr><td>Category</td><td><?= e($product["category_name"] ?: "—") ?></td></tr>
                    <tr><td>Availability</td><td><?= $stock > 0 ? "$stock units in stock" : "Out of stock" ?></td></tr>
                </table>
            </div>

            <div class="tab-panel" id="t-rev">
                <p><a href="my_orders.php">Review a delivered purchase from My Orders</a></p>
                <?php if ($count > count($reviews)): ?><p>Showing the 20 most recent reviews.</p><?php endif; ?>
                <?php if ($reviews): foreach ($reviews as $r): ?>
                    <div style="padding:14px 0;border-bottom:1px solid var(--line)">
                        <span class="stars"><?= stars($r["rating"]) ?></span>
                        <b style="margin-left:8px"><?= e($r["name"]) ?></b>
                        <small style="color:var(--muted);margin-left:6px"><?= e(date("M j, Y", strtotime($r["created_at"]))) ?></small>
                        <?php if ($r['verified']): ?><strong style="color:#087354">&#10003; Verified purchase</strong><?php endif; ?>
                    <p style="margin:6px 0 0;overflow-wrap:anywhere"><?= nl2br(e($r["review_text"])) ?></p>
                    </div>
                <?php endforeach; else: ?>
                    <p style="color:var(--muted)">No reviews yet.</p>
                <?php endif; ?>
            </div>

            <div class="tab-panel" id="t-co">
                <p><b><?= e($product["company_name"] ?: "ElectroDeals") ?></b></p>
                <p style="color:var(--muted)"><?= $supplierItems ?> active product<?= $supplierItems === 1 ? "" : "s" ?> listed on ElectroDeals.</p>
            </div>
        </section>
    </div>

    <?php if ($recommendedProducts): ?>
    <section class="related">
        <h3>Recommended products</h3>
        <div class="grid">
            <?php foreach ($recommendedProducts as $p): ?>
                <article class="card">
                    <a class="thumb" href="products_details.php?id=<?= (int)$p["id"] ?>">
                        <?php render_product_image($p, $p["name"]); ?>
                    </a>
                    <div class="body">
                        <div class="price">Rs. <?= number_format(unit_price($p), 2) ?></div>
                        <small><?= (int)$p["order_count"] > 0 ? "Bought together" : "Same category" ?></small>
                        <a class="name" href="products_details.php?id=<?= (int)$p["id"] ?>"><?= e($p["name"]) ?></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</main>

<script>
/* tabs */
document.querySelectorAll('.tabs button').forEach(function(b){
  b.onclick=function(){
    document.querySelectorAll('.tabs button').forEach(function(x){x.classList.toggle('on',x===b)});
    document.querySelectorAll('.tab-panel').forEach(function(p){p.classList.toggle('on',p.id===b.dataset.tab)});
  };
});
/* quantity stepper */
(function(){
  var q=document.getElementById('qty');
  document.querySelectorAll('.qty button').forEach(function(b){
    b.onclick=function(){var v=(parseInt(q.value,10)||1)+parseInt(b.dataset.d,10);
      q.value=Math.min(Math.max(v,+q.min),+q.max);};
  });
})();
</script>
<script src="saved.js"></script>
</body>
</html>
