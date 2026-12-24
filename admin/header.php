<?php
require_once __DIR__ . '/admin_functions.php';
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
