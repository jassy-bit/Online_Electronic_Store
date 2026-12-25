<?php
require_once __DIR__ . '/admin_functions.php';
require_once __DIR__ . '/../inventory_analytics.php';
if (($_SESSION['stock_alerts']['expires'] ?? 0) <= time()) {
    inventory_report($pdo);
}
$stockAlerts = $_SESSION['stock_alerts']['count'] ?? 0;
$pageName = pathinfo(basename($_SERVER['SCRIPT_NAME'] ?? 'dashboard.php'), PATHINFO_FILENAME);
if ($pageName === 'inventory' && isset($_GET['discounts'])) $pageName = 'discounts';
?>

<header class="admin-header">
    <div>
        <h2><?= admin_e(ucwords(str_replace('_', ' ', $pageName))) ?></h2>
        <?php if ($pageName === 'dashboard'): ?>
            <p>Welcome to your ElectroDeals management system.</p>
        <?php endif; ?>
    </div>
    <?php if ($stockAlerts): ?>
        <a style="background:#fff1d6;color:#874400;padding:8px 12px;border-radius:12px" href="inventory.php?focus=1"><?= $stockAlerts ?> low or out of stock</a>
    <?php endif; ?>
    <div class="admin-profile">
        <div class="profile-avatar" aria-hidden="true">
            <?= admin_e(mb_strtoupper(mb_substr($_SESSION['user_name'] ?? 'A', 0, 1))) ?>
        </div>
        <div>
            <strong><?= admin_e($_SESSION['user_name'] ?? 'Admin') ?></strong>
            <small>Administrator</small>
        </div>
    </div>
</header>
