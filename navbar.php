<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/catalogue_menu.php';

$navMenu = catalogue_menu($pdo);

$navRole = is_logged_in() ? ($_SESSION['role'] ?? '') : '';
$navRoleLabels = [
    'customer' => 'Customer',
    'admin' => 'Admin',
    'supplier' => 'Supplier',
];
$navRoleLabel = $navRoleLabels[$navRole] ?? '';
$navName = htmlspecialchars((string)($_SESSION['user_name'] ?? ''), ENT_QUOTES, 'UTF-8');
$navCartCount = 0;
if ($navRole === 'customer') {
    $navCart = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE customer_id = ?');
    $navCart->execute([$_SESSION['user_id']]);
    $navCartCount = (int)$navCart->fetchColumn();
}
$navSearch = htmlspecialchars((string)filter_input(INPUT_GET, 'search'), ENT_QUOTES, 'UTF-8');
?>
<link rel="stylesheet" href="navbar.css">
<header class="ed-header">
    <div class="ed-container ed-header-inner">
        <a href="index.php" class="ed-logo" aria-label="ElectroDeals home">Electro<span>Deals</span></a>
        <form action="products.php" method="get" class="ed-search-form" role="search">
            <input type="search" name="search" autocomplete="off" aria-controls="ed-suggestions" aria-label="Search products" placeholder="Search electronics" value="<?= $navSearch ?>">
            <button type="submit" aria-label="Search">&#8981;</button>
            <div id="ed-suggestions" hidden></div>
        </form>
        <div class="ed-header-right" style="flex-wrap:wrap">
            <a href="saved.php">Wishlist</a>
            <?php if ($navRole): ?>
                <?php if ($navRole === 'customer'): ?>
                    <a href="my_orders.php">My Orders</a>
                <?php endif; ?>
                <form method="post" action="logout.php">
                    <?= csrf_field() ?>
                    <button type="submit" class="ed-text-button">Sign out</button>
                </form>
            <?php else: ?>
                <a href="login.php">Sign in</a>
            <?php endif; ?>
            <?php if (!$navRole || $navRole === 'customer'): ?>
                <a href="cart.php" class="ed-cart">Cart <span class="ed-cart-count" <?= !$navCartCount ? 'hidden' : '' ?>><?= $navCartCount ?></span></a>
            <?php endif; ?>
        </div>
    </div>
    <nav class="ed-navigation" aria-label="Product categories">
        <div class="ed-container">
            <ul class="ed-navigation-inner">
                <?php foreach ($navMenu as $item) { render_catalogue_menu_item($item); } ?>
            </ul>
        </div>
    </nav>
    <?php if ($navRoleLabel !== ''): ?>
        <div class="ed-welcome">
            <div class="ed-container">
                <span>
                    Welcome, <strong><?= $navName !== '' ? $navName : $navRoleLabel ?></strong>
                    <?php if ($navName !== ''): ?>
                        <span class="ed-welcome-role">(<?= $navRoleLabel ?>)</span>
                    <?php endif; ?>
                </span>
                <?php if ($navRole === 'admin' || $navRole === 'supplier'): ?>
                    <a href="<?= $navRole ?>/dashboard.php"><?= $navRoleLabel ?> Dashboard</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</header>
<div id="edToast" class="ed-toast" role="status" aria-live="polite"></div>
<script src="suggestions.js" defer></script>
<script src="shop.js" defer></script>
<script src="catalogue_menu.js" defer></script>
