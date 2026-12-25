<?php

require_once "auth.php";
if (function_exists('ob_gzhandler') && !ini_get('zlib.output_compression')) {
    ob_start('ob_gzhandler');
}
require_once "database.php";
require_once "shop_functions.php";
require_once "store_categories.php";

/* ---------- read filters ---------- */
$search   = trim((string)filter_input(INPUT_GET, "search"));
$category = trim((string)filter_input(INPUT_GET, "category"));
foreach (array_keys(STORE_CATEGORY_IMAGES) as $name) {
    if (strcasecmp($category, $name) === 0) {
        $category = $name;
        break;
    }
}
$brands   = array_values(array_filter((array)($_GET["brand"] ?? []), static fn($brand) => is_string($brand) && $brand !== ""));
$minPrice = ($_GET["min"] ?? "") !== "" ? max(0, (float)$_GET["min"]) : null;
$maxPrice = ($_GET["max"] ?? "") !== "" ? max(0, (float)$_GET["max"]) : null;
$inStock  = isset($_GET["in_stock"]);
$deals = isset($_GET['deals']);
$sort     = filter_input(INPUT_GET, "sort") ?: "newest";
$page     = max(1, (int)filter_input(INPUT_GET, "page", FILTER_VALIDATE_INT));
$perPage  = 12;

$orderBy = [
    "discount" => "p.discount_percentage DESC, p.id",
    "newest"     => "p.created_at DESC",
    "price_asc"  => "ROUND(p.price * (1 - p.discount_percentage / 100), 2) ASC, p.id",
    "price_desc" => "ROUND(p.price * (1 - p.discount_percentage / 100), 2) DESC, p.id",
    "name"       => "p.name ASC",
][$sort] ?? "p.created_at DESC";

/* ---------- build WHERE (prepared statements only) ---------- */
$where  = ["p.status = 'active'", "c.status = 'active'"];
if ($deals) $where[] = 'p.discount_percentage > 0';
$params = [];

if ($search !== "") {
    $where[] = "(p.name LIKE :s1 OR p.brand LIKE :s2 OR p.model_number LIKE :s3 OR p.description LIKE :s4)";
    foreach (["s1","s2","s3","s4"] as $k) { $params[":$k"] = "%$search%"; }
}
if ($category !== "") {
    $where[] = "c.name = :cat";
    $params[":cat"] = $category;
}
if ($brands) {
    $ph = [];
    foreach ($brands as $i => $b) { $ph[] = ":b$i"; $params[":b$i"] = $b; }
    $where[] = "p.brand IN (" . implode(",", $ph) . ")";
}
if ($minPrice !== null) { $where[] = "ROUND(p.price * (1 - p.discount_percentage / 100), 2) >= :min"; $params[":min"] = $minPrice; }
if ($maxPrice !== null) { $where[] = "ROUND(p.price * (1 - p.discount_percentage / 100), 2) <= :max"; $params[":max"] = $maxPrice; }
if ($inStock)           { $where[] = "p.stock > 0"; }
$whereSql = implode(" AND ", $where);

$products = []; $total = 0; $categories = []; $allBrands = []; $priceRange = ["lo" => 0, "hi" => 0];

try {
    $st = $pdo->prepare("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE $whereSql");
    $st->execute($params);
    $total = (int)$st->fetchColumn();

    $pages  = max(1, (int)ceil($total / $perPage));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $perPage;

    $st = $pdo->prepare("
    SELECT
        p.id,
        p.name,
        p.brand,
        p.price,
        p.discount_percentage,
        p.stock,
        p.image,
        c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE $whereSql
    ORDER BY $orderBy
    LIMIT $perPage OFFSET $offset
");
    $st->execute($params);
    $products = $st->fetchAll();

    $categories = $pdo->query("SELECT name FROM categories WHERE status='active' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
    $allBrands  = $pdo->query("SELECT DISTINCT brand FROM products WHERE status='active' AND brand IS NOT NULL AND brand<>'' ORDER BY brand")->fetchAll(PDO::FETCH_COLUMN);
    $priceRange = $pdo->query("SELECT FLOOR(MIN(price)) lo, CEIL(MAX(price)) hi FROM products WHERE status='active'")->fetch() ?: $priceRange;
} catch (PDOException $e) {
    $pages = 1;
}

/* ---------- helpers ---------- */
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8"); }
function qs(array $override = []) {
    $q = array_merge($_GET, $override);
    foreach ($q as $k => $v) { if ($v === "" || $v === null) unset($q[$k]); }
    return "products.php" . ($q ? "?" . http_build_query($q) : "");
}
$flash = $_SESSION["flash"] ?? null; unset($_SESSION["flash"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($category ?: "Products") ?> | ElectroDeals</title>
<link rel="stylesheet" href="navbar.css">
<link rel="stylesheet" href="style.css">
</head>
<body class="shop catalogue-page">

<?php require_once "navbar.php"; ?>

<main class="shop-wrap">

    <?php if ($flash): ?>
        <div class="flash <?= e($flash["type"]) ?>"><?= e($flash["msg"]) ?></div>
    <?php endif; ?>

    <div class="catalog">

        <!-- ========== FILTER SIDEBAR ========== -->
        <aside>
            <details class="filter-panel" id="catalogueFilters" open>
            <summary>Filters</summary>
            <form class="filter" method="GET" action="products.php">
                <?php if ($search !== ""): ?><input type="hidden" name="search" value="<?= e($search) ?>"><?php endif; ?>
                 <input type="hidden" name="sort" value="<?= e($sort) ?>">

                <div class="f-block">
                    <label class="filter-label" for="category">Category</label>
                    <select id="category" name="category">
                        <option value="">All categories</option>
                        <?php foreach ($categories as $categoryName): ?>
                            <option value="<?= e($categoryName) ?>" <?= strcasecmp($category, $categoryName) === 0 ? 'selected' : '' ?>><?= e($categoryName) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="f-block">
                    <h4>Price (Rs.)</h4>
                    <div class="f-price">
                        <div><label for="min">From</label>
                            <input id="min" type="number" min="0" name="min" placeholder="<?= (int)$priceRange["lo"] ?>" value="<?= $minPrice !== null ? e($minPrice) : "" ?>"></div>
                        <div><label for="max">To</label>
                            <input id="max" type="number" min="0" name="max" placeholder="<?= (int)$priceRange["hi"] ?>" value="<?= $maxPrice !== null ? e($maxPrice) : "" ?>"></div>
                    </div>
                </div>

                <div class="f-block">
                    <h4>Brands</h4>
                    <ul class="f-list">
                        <?php foreach ($allBrands as $b): ?>
                            <li><label>
                                <input type="checkbox" name="brand[]" value="<?= e($b) ?>" <?= in_array($b, $brands, true) ? "checked" : "" ?>>
                                <?= e($b) ?>
                            </label></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="f-block">
                    <h4>Availability</h4>
                    <ul class="f-list">
                        <li><label><input type="checkbox" name="in_stock" value="1" <?= $inStock ? "checked" : "" ?>> In stock only</label></li>
                        <li><label><input type="checkbox" name="deals" value="1" <?= $deals ? "checked" : "" ?>> Discounted only</label></li>
                    </ul>
                </div>

                <div class="f-actions">
                    <button class="btn btn-red" type="submit">Apply</button>
                    <a class="btn btn-ghost" href="products.php">Clear</a>
                </div>
            </form>
            </details>
        </aside>

        <!-- ========== PRODUCTS ========== -->
        <section>
            <div class="crumbs">
                <a href="products.php">Electronics</a><i>›</i>
                <h1 class="cur"><?= $category !== "" ? e($category) : "All products" ?><?= $deals ? ' / Deals' : '' ?></h1>
            </div>

            <div class="toolbar">
                <span class="count">
                    <?= $total ?> product<?= $total === 1 ? "" : "s" ?>
                    <?php if ($search !== ""): ?> for “<?= e($search) ?>”<?php endif; ?>
                </span>
                <div class="toolbar-right">
                    <select aria-label="Sort" onchange="location.href=this.value">
                        <option value="<?= e(qs(['sort'=>'discount','page'=>1])) ?>" <?= $sort === 'discount' ? 'selected' : '' ?>>Biggest discount</option>
                        <?php foreach (["newest"=>"Newest","price_asc"=>"Price: low to high","price_desc"=>"Price: high to low","name"=>"Name A–Z"] as $k=>$label): ?>
                            <option value="<?= e(qs(["sort"=>$k,"page"=>1])) ?>" <?= $sort === $k ? "selected" : "" ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="view-toggle">
                        <button type="button" id="vGrid" class="on" aria-label="Grid view">▦</button>
                        <button type="button" id="vList" aria-label="List view">☰</button>
                    </div>
                </div>
            </div>

            <div class="grid" id="grid">
                <?php if ($products): foreach ($products as $p):

    $out = (int)$p["stock"] <= 0;

    // Original product price
    $originalPrice = (float)$p["price"];

    // Discount percentage
    $discount = max(0, min(100, (float)$p["discount_percentage"]));

    // Calculate discounted price
    $discountedPrice = unit_price($p);

?>
                <article class="card">

    <div class="card-media">
        <a class="thumb" href="products_details.php?id=<?= (int)$p["id"] ?>">
            <?php render_product_image($p, $p["name"]); ?>
        </a>

        <!-- Discount Badge - Top Right -->
        <?php if ($discount > 0): ?>

            <span class="discount-badge">
                <?= rtrim(rtrim(number_format($discount, 2), '0'), '.') ?>% OFF
            </span>

        <?php endif; ?>

        <!-- Out of Stock -->
        <?php if ($out): ?>

            <span class="badge-out">
                Out of stock
            </span>

        <?php endif; ?>

        <!-- Wishlist -->
        <button
            type="button"
            class="heart"
            data-id="<?= (int)$p["id"] ?>"
            aria-label="Add to wishlist"
        >
            ♡
        </button>

    </div>


    <div class="body">
        <a class="name" href="products_details.php?id=<?= (int)$p["id"] ?>">
            <?= e($p["name"]) ?>
        </a>

        <!-- Stock Availability -->
<div class="stock-info">

    <?php if ((int)$p["stock"] > 0): ?>

        <span class="stock-available">
            <span class="stock-dot"></span>
            In Stock (<?= (int)$p["stock"] ?> available)
        </span>

    <?php else: ?>

        <span class="stock-unavailable">
            Out of Stock
        </span>

    <?php endif; ?>

</div>

        <!-- Product Price -->
        <div class="product-pricing">

            <?php if ($discount > 0): ?>

                <div class="price-row">

                    <span class="current-price">
                        Rs. <?= number_format($discountedPrice, 2) ?>
                    </span>

                    <span class="old-price">
                        Rs. <?= number_format($originalPrice, 2) ?>
                    </span>

                </div>

                <div class="saving-text">
                    You save Rs.
                    <?= number_format($originalPrice - $discountedPrice, 2) ?>
                </div>

            <?php else: ?>

                <div class="price-row">

                    <span class="current-price">
                        Rs. <?= number_format($originalPrice, 2) ?>
                    </span>

                </div>

            <?php endif; ?>

        </div>


        <!-- Product Buttons -->
        <div class="row">

            <form method="POST" action="add_to_cart.php" data-ajax>
                    <?= csrf_field() ?>

    <input type="hidden"
           name="product_id"
           value="<?= (int)$p["id"] ?>">

    <input type="hidden"
           name="quantity"
           value="1">

    <input type="hidden"
           name="back"
           value="<?= e(qs()) ?>">

    <button type="submit"
            class="btn btn-red"
            <?= $out ? "disabled" : "" ?>>
        Add to cart
    </button>

</form>


            <a
                class="btn btn-ghost"
                aria-label="View details for <?= e($p["name"]) ?>"
                href="products_details.php?id=<?= (int)$p["id"] ?>"
            >
                Details
            </a>

        </div>

    </div>

</article>
            <?php endforeach; else: ?>
                <div class="empty">
                    <h3>No products found</h3>
                    <p>Try changing or clearing your filters.</p>
                    <a class="btn btn-red" href="products.php">Show all products</a>
                </div>
            <?php endif; ?>
            </div>

            <?php if (($pages ?? 1) > 1): ?>
                <div class="pager">
                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <?php if ($i === $page): ?><span class="on"><?= $i ?></span>
                        <?php else: ?><a href="<?= e(qs(["page"=>$i])) ?>"><?= $i ?></a><?php endif; ?>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<script>
const desktopFilters = window.matchMedia("(width > 860px)");
const filterPanel = document.getElementById("catalogueFilters");
filterPanel.open = desktopFilters.matches;
desktopFilters.addEventListener("change", (event) => {
    filterPanel.open = event.matches;
});

/* grid / list toggle (remembered) */
(function(){
  var g=document.getElementById('grid'),a=document.getElementById('vGrid'),b=document.getElementById('vList');
  function set(m){g.classList.toggle('list',m==='list');a.classList.toggle('on',m!=='list');b.classList.toggle('on',m==='list');
    try{localStorage.setItem('ed_view',m)}catch(e){}}
  a.onclick=function(){set('grid')};b.onclick=function(){set('list')};
  try{set(localStorage.getItem('ed_view')||'grid')}catch(e){}
})();
/* wishlist hearts (stored in this browser) */
(function(){
  var KEY='ed_wish',list=[];try{list=JSON.parse(localStorage.getItem(KEY)||'[]')}catch(e){}
  document.querySelectorAll('.heart').forEach(function(h){
    var id=h.dataset.id; function paint(){var on=list.indexOf(id)>-1;h.classList.toggle('on',on);h.textContent=on?'♥':'♡'}
    paint();
    h.addEventListener('click',function(ev){ev.preventDefault();ev.stopPropagation();
      var i=list.indexOf(id); if(i>-1)list.splice(i,1);else list.push(id);
      try{localStorage.setItem(KEY,JSON.stringify(list))}catch(e){} paint();});
  });
})();
</script>
</body>
</html>
