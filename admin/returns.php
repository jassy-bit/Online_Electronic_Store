<?php
require_once 'admin_auth.php';
require_once __DIR__ . '/../return_functions.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)filter_input(INPUT_POST, 'return_id', FILTER_VALIDATE_INT);
    $next = (string)filter_input(INPUT_POST, 'next');
    try {
        $pdo->beginTransaction();
        update_return($pdo, $id, $next, (string)filter_input(INPUT_POST, 'note'), isset($_POST['restock']));
        log_admin_activity($pdo, 'Return', "Return #$id marked $next");
        $pdo->commit();
        unset($_SESSION['stock_alerts']);
        $_SESSION['return_notice'] = "Return #$id updated.";
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $_SESSION['return_notice'] = $error instanceof DomainException ? $error->getMessage()
            : 'Update failed. Check that the refund reference is unique and retry.';
    }
    header('Location: returns.php', true, 303);
    exit;
}
$lines = return_lines($pdo);
$requests = $pdo->query("SELECT r.*, o.order_number, o.payment_method, u.name
    FROM order_returns r JOIN orders o ON o.id=r.order_id JOIN users u ON u.id=o.customer_id
    ORDER BY r.status IN ('refunded','rejected'), r.updated_at DESC")->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Returns | ElectroDeals</title>
<link rel="stylesheet" href="style.css"><link rel="stylesheet" href="dashboard.css">
<style>
.returns{display:grid;gap:18px;margin:22px 0}
.returns article{background:white;border-radius:14px;padding:22px;overflow-wrap:anywhere;line-height:1.65}
.returns a{color:#964000}
.returns button,.returns input[type=text]{padding:10px;border-radius:7px;margin:8px 0;border:1px solid #ccc}
.returns input[type=text]{width:100%}
.returns button{background:#a74200;color:white;cursor:pointer;border:none}
.returns button:last-child:not(:only-of-type){background:#384456}
</style></head><body><div class="admin-layout">
<?php include 'sidebar.php'; ?>
<main class="admin-main">
<?php include 'header.php'; ?>
<div class="returns">
<p>Each request covers only the listed quantities. Refund money through the original payment channel before recording the reference here.</p>
<?php if (isset($_SESSION['return_notice'])): ?>
    <strong role="status"><?= admin_e($_SESSION['return_notice']) ?></strong>
    <?php unset($_SESSION['return_notice']); ?>
<?php endif; ?>
<?php if (!$requests): ?><article>No return requests yet.</article><?php endif; ?>
<?php foreach ($requests as $r): ?>
<article>
    <h3>Return #<?= (int)$r['id'] ?> &middot; <a href="orders.php?view=<?= (int)$r['order_id'] ?>">#<?= admin_e($r['order_number']) ?></a> &middot; <?= admin_e(ucfirst($r['status'])) ?></h3>
    <p><?= admin_e($r['name']) ?> &middot; Rs. <?= number_format($r['amount'],2) ?> &middot; <?= admin_e(strtoupper($r['payment_method'])) ?> &middot; <?= admin_e($r['created_at']) ?></p>
    <?php foreach ($lines[$r['id']] ?? [] as $line): ?>
        <p><?= (int)$line['quantity'] ?> &times; <?= admin_e($line['name']) ?> at Rs. <?= number_format($line['price'],2) ?> each</p>
    <?php endforeach; ?>
    <p>Reason &middot; <?= admin_e($r['reason']) ?></p>
    <?php if ($r['decision_note']): ?><p>Response &middot; <?= admin_e($r['decision_note']) ?></p><?php endif; ?>
    <?php if (in_array($r['status'], ['received','refunded'], true)): ?><p><?= $r['restocked'] ? 'Returned items restocked' : 'Stock unchanged' ?></p><?php endif; ?>
    <?php if ($r['status'] === 'refunded'): ?><p>Refund reference &middot; <?= admin_e($r['refund_reference']) ?></p><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="return_id" value="<?= (int)$r['id'] ?>">
        <?php if ($r['status'] === 'requested'): ?>
            <label>Return instructions or reason for rejection<input type="text" name="note" maxlength="500" required></label>
            <button name="next" value="approved">Approve return</button>
            <button name="next" value="rejected">Reject</button>
        <?php elseif ($r['status'] === 'approved'): ?>
            <label><input type="checkbox" name="restock"> All listed units are resalable. Add them back to stock.</label><br>
            <button name="next" value="received">Confirm listed items received</button>
        <?php elseif ($r['status'] === 'received'): ?>
            <label>Completed refund reference<input type="text" name="note" maxlength="120" required></label>
            <label><input type="checkbox" required> I have returned Rs. <?= number_format($r['amount'],2) ?> to the customer.</label><br>
            <button name="next" value="refunded">Record completed refund</button>
        <?php endif; ?>
    </form>
</article>
<?php endforeach; ?>
</div></main></div></body></html>
