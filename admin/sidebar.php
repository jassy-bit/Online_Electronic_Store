<?php
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
if ($currentPage === 'inventory.php' && isset($_GET['discounts'])) $currentPage .= '?discounts=1';
$adminNavigation = [
    '' => ['dashboard.php' => ['Dashboard', '&#9638;']],
    'Management' => [
        'customers.php' => ['Customers', '&#9825;'],
        'suppliers.php' => ['Suppliers', '&#9826;'],
        'products.php' => ['Products', '&#9635;'],
        'categories.php' => ['Categories', '&#9783;'],
        'inventory.php' => ['Inventory', '&#9638;'],
        'inventory.php?discounts=1' => ['Discounts', '&#37;'],
        'pending_suppliers.php' => ['Pending Suppliers', '&#9675;'],
    ],
    'Sales' => [
        'orders.php' => ['Orders', '&#9636;'],
        'returns.php' => ['Returns & Refunds', '&#8617;'],
        'sales.php' => ['Sales', '&#9637;'],
        'reviews.php' => ['Reviews', '&#9734;'],
    ],
    'Analytics' => [
        'reports.php' => ['Reports', '&#9639;'],
        'sales_overview.php' => ['Sales Overview', '&#9637;'],
        'reports.php#trend' => ['Sales trends', '&#8599;'],
        'sales_overview.php#overview-recommendations' => ['Recommendations', '&#9733;'],
        'activity.php' => ['Admin Activity', '&#9687;'],
    ],
];
?>

<aside class="admin-sidebar">
    <div class="admin-sidebar-head">
        <a class="admin-logo" href="dashboard.php">
            Electro<span>Deals</span>
            <small>ADMIN PANEL</small>
        </a>
        <button type="button" id="admin-menu-toggle" class="admin-menu-toggle"
                aria-expanded="false" aria-controls="admin-menu-content" hidden>Menu</button>
    </div>

    <div id="admin-menu-content" class="admin-menu-content">
        <nav class="sidebar-nav" aria-label="Admin navigation">
            <?php foreach ($adminNavigation as $group => $items): ?>
                <?php if ($group !== ''): ?><p class="sidebar-heading"><?= $group ?></p><?php endif; ?>
                <?php foreach ($items as $url => [$label, $icon]): ?>
                    <a href="<?= $url ?>" <?= $currentPage === $url ? 'class="active" aria-current="page"' : '' ?>>
                        <span aria-hidden="true"><?= $icon ?></span><?= $label ?>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-bottom">
            <a href="../index.php">Visit Store <span aria-hidden="true">&nearr;</span></a>
            <form action="../logout.php" method="post">
                <?= csrf_field() ?>
                <button class="logout-link" type="submit">Sign out</button>
            </form>
        </div>
    </div>
</aside>
<script src="admin_menu.js" defer></script>
