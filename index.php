<?php
/* =========================================================
   index.php  -  Home page
   Newly Launched + Popular Products now come from the database
   and every card opens products_details.php?id=...
========================================================= */
require_once "auth.php";
if (function_exists('ob_gzhandler') && !ini_get('zlib.output_compression')) {
    ob_start('ob_gzhandler');
}
require_once "database.php";
require_once "shop_functions.php";
require_once "recommendations.php";
require_once "store_categories.php";
 
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
 
$recent = $newlyLaunched = $popularProducts = $personalRecommendations = [];
try {
    /* newest products */
    $newlyLaunched = $pdo->query("
        SELECT p.id, p.name, p.price, p.discount_percentage, p.stock, p.image, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.status = 'active' AND c.status = 'active'
        ORDER BY p.created_at DESC, p.id DESC
        LIMIT 4
    ")->fetchAll(PDO::FETCH_ASSOC);
 
    /* best sellers (by quantity ordered), newest first as tie-breaker */
    $popularProducts = $pdo->query("
        SELECT p.id, p.name, p.price, p.discount_percentage, p.stock, p.image, c.name AS category_name,
               COALESCE(s.sold_count, 0) AS sold_count
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        LEFT JOIN (SELECT oi.product_id, SUM(oi.quantity) AS sold_count FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.status = 'delivered' GROUP BY oi.product_id) s
               ON s.product_id = p.id
        WHERE p.status = 'active' AND c.status = 'active'
        ORDER BY sold_count DESC, p.created_at DESC, p.id DESC
        LIMIT 8
    ")->fetchAll(PDO::FETCH_ASSOC);
    $newIds = array_column($newlyLaunched, 'id');
    $popularProducts = array_slice(array_filter(
        $popularProducts,
        static fn(array $product) => !in_array($product['id'], $newIds, true)
    ), 0, 4);

    if (($_SESSION['role'] ?? '') === 'customer' && !empty($_SESSION['user_id'])) {
        $displayedIds = array_merge($newIds, array_column($popularProducts, 'id'));
        $personalRecommendations = customer_recommendations($pdo, (int)$_SESSION['user_id'], $displayedIds);
    }
    $recent = recently_viewed($pdo);
} catch (PDOException $ex) {
    /* leave the lists empty; page still renders */
}
 
/* one product card -> click goes to the product detail page */
function product_card(array $p, string $badge = ""): void {
    $id       = (int)$p["id"];
    $price    = (float)$p["price"];
    $discount = max(0, min(100, (float)$p["discount_percentage"]));
    $final    = unit_price($p);
    $out      = (int)$p["stock"] <= 0;
    $url      = "products_details.php?id=" . $id;
    ?>
    <article class="product-card">
        <?php if ($discount > 0): ?>
            <span class="discount"><?= number_format($discount) ?>% OFF</span>
        <?php elseif ($badge !== ""): ?>
            <span class="discount"><?= e($badge) ?></span>
        <?php endif; ?>
 
        <a href="<?= $url ?>" class="product-image">
            <?php render_product_image($p, $p["name"]); ?>
        </a>
 
        <div class="product-info">
            <div class="product-category"><?= e($p["category_name"] ?? "Electronics") ?></div>
            <a href="<?= $url ?>" class="product-name"><?= e($p["name"]) ?></a>
 
            <div class="price-row">
                <span class="product-price">Rs. <?= number_format($final, 2) ?></span>
                <?php if ($discount > 0): ?><span class="old-price">Rs. <?= number_format($price, 2) ?></span><?php endif; ?>
            </div>
 
            <div class="product-actions">
                <a href="<?= $url ?>" class="product-button">View Product</a>
                <form method="POST" action="add_to_cart.php" data-ajax>
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= $id ?>">
                    <input type="hidden" name="quantity" value="1">
                    <input type="hidden" name="back" value="index.php">
                    <button class="product-button cart-btn" <?= $out ? "disabled" : "" ?> title="Add to cart" aria-label="Add to cart">&#128722;</button>
                </form>
            </div>
        </div>
    </article>
    <?php
}
 
$flash = $_SESSION["flash"] ?? null; unset($_SESSION["flash"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ElectroDeals | Intelligent Online Electronics Shopping</title>
<link rel="stylesheet" href="navbar.css">
<link rel="stylesheet" href="home.css">
</head>
<body>
 
<?php include_once __DIR__ . "/navbar.php"; ?>
 
<?php if ($flash): ?><div class="flash <?= e($flash["type"]) ?>"><?= e($flash["msg"]) ?></div><?php endif; ?>
 
<main>
    <div class="banner-wrapper">
        <section class="banner" id="banner" aria-label="Featured categories">
            <a class="banner-slide active" href="products.php?category=Laptops" aria-label="Shop laptops">
                <img src="<?= e(storefront_image('Images/laptop.jpg')) ?>" alt="">
            </a>
            <a class="banner-slide banner-feature banner-product" href="products.php?category=Mobile">
                <div class="banner-copy">
                    <h2>Mobile Phones</h2>
                </div>
                <img src="<?= e(storefront_image('Images/products/s24u.jpg')) ?>" alt="">
            </a>
            <a class="banner-slide banner-feature banner-product" href="products.php?category=Gaming">
                <div class="banner-copy">
                    <h2>Gaming</h2>
                </div>
                <img src="<?= e(storefront_image('Images/products/ps5slim.jpg')) ?>" alt="">
            </a>
            <a class="banner-slide banner-feature" href="products.php?category=Home+Appliances">
                <div class="banner-copy">
                    <h2>Home Appliances</h2>
                    <span>Shop kitchen essentials</span>
                </div>
                <img src="<?= e(storefront_image('Images/home-appliances-banner.png')) ?>" alt="">
            </a>
            <button type="button" class="banner-arrow banner-prev" id="bannerPrev" aria-label="Previous banner">&#10094;</button>
            <button type="button" class="banner-arrow banner-next" id="bannerNext" aria-label="Next banner">&#10095;</button>
            <div class="banner-dots">
                <?php foreach (['Laptops', 'Mobile', 'Gaming', 'Home Appliances'] as $slide => $label): ?>
                    <button type="button" class="banner-dot<?= $slide === 0 ? ' active' : '' ?>" aria-label="<?= e($label) ?>"></button>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    <section class="content-section">
        <div class="content-grid">
            <div class="products-section">
                <div class="section-header">
                    <h2 class="section-title">Newly Launched</h2>
                    <a href="products.php" class="view-all">VIEW ALL</a>
                </div>
                <div class="product-grid">
                    <?php if ($newlyLaunched): ?>
                        <?php foreach ($newlyLaunched as $p) { product_card($p, "NEW"); } ?>
                    <?php else: ?>
                        <p class="empty-note">No products available yet.</p>
                    <?php endif; ?>
                </div>
            </div>
            <a class="side-promo" href="products.php">
                <img src="<?= e(storefront_image('Images/side-promo.jpg')) ?>" alt="Shop new electronics" loading="lazy">
            </a>
        </div>
    </section>

    <section class="category-section">
        <h2 class="category-title">Shop By <span>Category</span></h2>
        <div class="category-grid">
            <?php foreach (STORE_CATEGORY_IMAGES as $name => $img): ?>
                <a href="products.php?category=<?= urlencode($name) ?>" class="category-card">
                    <div class="category-image"><img src="<?= e(storefront_image('Images/' . $img)) ?>" alt="" loading="lazy"></div>
                    <h3><?= e($name) ?></h3>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="product-section-full">
        <div class="product-section-header">
            <h2>Popular Products</h2>
            <a href="products.php" class="view-all">VIEW ALL</a>
        </div>
        <div class="product-grid">
            <?php if ($popularProducts): ?>
                <?php foreach ($popularProducts as $p) { product_card($p); } ?>
            <?php else: ?>
                <p class="empty-note">No products available yet.</p>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($personalRecommendations): ?>
        <section class="product-section-full">
            <div class="product-section-header">
                <h2>Recommended for you</h2>
                <a href="my_orders.php" class="view-all">MY ORDERS</a>
            </div>
            <div class="product-grid">
                <?php foreach ($personalRecommendations as $product) { product_card($product, $product['units'] ? 'From past orders' : 'Based on views'); } ?>
            </div>
        </section>
    <?php endif; ?>
    <?php if ($recent): ?>
        <section class="product-section-full">
            <div class="product-section-header"><h2>Recently viewed</h2></div>
            <div class="product-grid">
                <?php foreach ($recent as $product) product_card($product); ?>
            </div>
        </section>
    <?php endif; ?>
</main>

<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-logo">Electro<span>Deals</span></div>
            <div>
                <h3>Shop</h3>
                <a href="index.php">Home</a>
                <a href="products.php">All Products</a>
                <a href="cart.php">Cart</a>
            </div>
            <div>
                <h3>Categories</h3>
                <a href="products.php?category=Accessories">Accessories</a>
                <a href="products.php?category=Home+Appliances">Home Appliances</a>
                <a href="products.php?category=Smart+Home">Smart Home</a>
            </div>
            <div>
                <h3>Account</h3>
                <a href="login.php">Sign In</a>
                <a href="my_orders.php">My Orders</a>
            </div>
        </div>
        <div class="footer-bottom">&copy; <?= date('Y') ?> ElectroDeals</div>
    </div>
</footer>
<script src="home.js" defer></script>
</body>
</html>
