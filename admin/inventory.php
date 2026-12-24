<?php
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../inventory_analytics.php';
require_once __DIR__ . '/../shop_functions.php';

$discounts = isset($_GET['discounts']);
$search = trim((string)filter_input(INPUT_GET, 'q'));
$filter = isset($_GET['focus']);
$title = $discounts ? 'Discounts' : 'Inventory';
$message = $_SESSION['inventory_notice'] ?? '';
unset($_SESSION['inventory_notice']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $previous = filter_input(INPUT_POST, 'previous');
    $value = filter_input(INPUT_POST, 'value');
    $valid = $discounts
        ? preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D', (string)$value) && (float)$value <= 100
        : preg_match('/^[1-9]\d{0,8}$/D', (string)$value);
    $message = $discounts ? 'Enter a percentage from 0 to 100.' : 'Enter a positive whole number of units received.';
    if ($valid && $id > 0 && is_numeric($previous)) {
        try {
            $pdo->beginTransaction();
            $sql = $discounts
                ? "UPDATE products SET discount_percentage = ? WHERE id = ? AND discount_percentage = ? AND status = 'active'"
                : "UPDATE products SET stock = stock + ? WHERE id = ? AND stock = ? AND status = 'active'";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$value, $id, $previous]);
            $message = 'No change saved. Check the latest value before retrying.';
            if ($stmt->rowCount() === 1) {
                $message = $discounts ? "Product #$id discount changed from $previous% to $value%."
                                      : "Received $value units for product #$id.";
                log_admin_activity($pdo, $discounts ? 'Set Discount' : 'Receive Stock', $message);
            }
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($error->getMessage());
            $message = 'Unable to save. Check stock and try again.';
        }
    }
    $_SESSION['inventory_notice'] = $message;
    header('Location: inventory.php?' . http_build_query(array_filter(['discounts'=>$discounts, 'q'=>$search, 'focus'=>$filter], static fn($v) => $v !== false)), true, 303);
    exit;
}
$rows = inventory_report($pdo);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= $title ?> | ElectroDeals</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="dashboard.css">
    <style>
    .stock-tools { display:flex; flex-wrap:wrap; align-items:center; gap:10px; }
    .stock-tools input:not([type=checkbox]), .stock-tools button { padding:9px; border:1px solid #ccd5df; border-radius:7px; font:inherit; max-width:100%; }
    .stock-tools input[type=number] { width:96px; }
    .stock-tools button { background:#17324b; color:white; cursor:pointer; }
    .stock-tools button:hover { background:#92400e; }
    .stock-alert { color:#a0390c; font-weight:700; }
    </style>
</head>
<body>
<div class="admin-layout">
    <?php include 'sidebar.php'; ?>
    <main class="admin-main">
        <?php include 'header.php'; ?>
        <div class="overview">
            <section class="overview-card">
                <header class="overview-card-header">
                    <div><h2><?= $discounts ? 'Manage discounts' : 'Receive stock' ?></h2>
                    <p><?= $discounts ? 'Set a percentage or enter 0 to remove a discount. Existing orders keep their original prices.'
                        : 'Enter only newly received units. Suggestions cover 14 days of demand plus two spare units.' ?></p></div>
                    <a class="overview-link" href="reports.php#<?= $discounts ? 'discounts' : 'inventory' ?>">View analysis &rarr;</a>
                </header>
                <?php if ($message): ?><strong role="status"><?= admin_e($message) ?></strong><?php endif; ?>
                <form class="stock-tools" method="get">
                    <?php if ($discounts): ?><input type="hidden" name="discounts" value="1"><?php endif; ?>
                    <input type="search" name="q" aria-label="Product name" placeholder="Search products" value="<?= admin_e($search) ?>">
                    <label><input type="checkbox" name="focus" <?= $filter ? 'checked' : '' ?>> <?= $discounts ? 'On sale' : 'Needs attention' ?></label>
                    <button>Filter</button>
                </form>
                <div class="overview-table-scroll">
                    <table class="overview-table">
                        <thead><tr><th>Product</th><th>Available</th><th>Sold in 30 days</th>
                        <th><?= $discounts ? 'Current discount' : 'Reorder point' ?></th><th>Suggested</th>
                        <th><?= $discounts ? 'Discount (%)' : 'Units received' ?></th></tr></thead>
                        <tbody>
                        <?php $visible = 0;
                        foreach ($rows as $row):
                            $stock = (int)$row['stock'];
                            $units = (int)$row['units'];
                            $restock = recommended_restock($units, $stock);
                            $discount = (float)$row['discount_percentage'];
                            $attention = !$stock || $restock;
                            if ($filter && !($discounts ? $discount : $attention)) continue;
                            if ($search !== '' && mb_stripos($row['name'], $search) === false) continue;
                            $visible++;
                            $suggestion = $discounts ? recommended_discount($row) : $restock;
                        ?>
                            <tr>
                                <td><a href="products.php?edit=<?= (int)$row['id'] ?>"><?= admin_e($row['name']) ?></a>
                                    <small>Rs. <?= number_format(unit_price($row), 2) ?></small></td>
                                <td class="<?= $attention ? 'stock-alert' : '' ?>"><?= $stock ?></td>
                                <td><?= $units ?></td>
                                <td><?= $discounts ? $discount . '%' : ($units ? reorder_point($units) : 'No sales') ?></td>
                                <td><?= $suggestion ? $suggestion . ($discounts ? '%' : ' units') : '&mdash;' ?></td>
                                <td><form method="post" class="stock-tools">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="product_id" value="<?= (int)$row['id'] ?>">
                                    <input type="hidden" name="previous" value="<?= $discounts ? $discount : $stock ?>">
                                    <input name="value" type="number" required aria-label="<?= $discounts ? 'Discount for' : 'Units received for' ?> <?= admin_e($row['name']) ?>"
                                        <?= $discounts ? 'min="0" max="100" step="0.01"' : 'min="1" max="999999999"' ?>>
                                    <button><?= $discounts ? 'Save' : 'Receive' ?></button>
                                </form></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$visible): ?><tr><td colspan="6">No matching products.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>
</div>
</body>
</html>
