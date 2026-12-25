<?php
if (empty($order) || $order['status'] !== 'delivered' || $order['payment_status'] !== 'paid' || $order['total_amount'] <= 0) return;
require_once __DIR__ . '/return_functions.php';
$stmt = $pdo->prepare('SELECT * FROM order_returns WHERE order_id=? ORDER BY id DESC');
$stmt->execute([$orderId]);
$history = $stmt->fetchAll();
$lines = return_lines($pdo, $orderId);
$options = return_options($pdo, $orderId);
$eligible = array_filter($options, static fn($item) => $item['available'] > 0);
?>
<section class="order-summary" id="return">
    <h2>Returns &amp; refunds</h2>
    <?php if (!empty($returnError)): ?><p role="alert"><?= e($returnError) ?></p><?php endif; ?>
    <?php foreach ($history as $request): ?>
        <article class="return-record">
            <strong>Request #<?= (int)$request['id'] ?> &middot; <?= e(ucfirst($request['status'])) ?> &middot; Rs. <?= number_format($request['amount'],2) ?></strong>
            <p>Updated <?= e($request['updated_at']) ?></p>
            <?php foreach ($lines[$request['id']] ?? [] as $line): ?>
                <p><?= (int)$line['quantity'] ?> &times; <?= e($line['name']) ?> at Rs. <?= number_format($line['price'],2) ?> each</p>
            <?php endforeach; ?>
            <p>Your reason &middot; <?= e($request['reason']) ?></p>
            <?php if ($request['decision_note'] && in_array($request['status'], ['approved','rejected'], true)): ?>
                <p>Store response &middot; <?= e($request['decision_note']) ?></p>
            <?php elseif ($request['status'] === 'received'): ?>
                <p>Items received. Your refund is pending.</p>
            <?php elseif ($request['status'] === 'refunded'): ?>
                <p>The store recorded your refund on <?= e($request['updated_at']) ?>.</p>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
    <?php if ($eligible): ?>
    <details class="return-picker" <?= !empty($returnError) ? 'open' : '' ?>>
        <summary>Request a return</summary>
        <p>Select products and quantities. Submit separate requests if you want to track products independently.</p>
        <p>Shipping is included only when you return the entire original order in one request.</p>
        <form method="post" class="order-review" id="return-form" data-total="<?= (int)round($order['total_amount']*100) ?>" data-count="<?= count($options) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="request_key" value="<?= bin2hex(random_bytes(16)) ?>">
            <?php foreach ($eligible as $lineId => $option): ?>
            <div class="return-line" data-price="<?= (int)$option['cents'] ?>" data-bought="<?= (int)$option['quantity'] ?>">
                <label><input type="checkbox" name="selected[<?= (int)$lineId ?>]" value="1">
                    <?= e($option['name']) ?>
                    <small>Rs. <?= number_format($option['cents']/100,2) ?> each &middot; <?= (int)$option['available'] ?> available to return</small>
                </label>
                <label>Qty <input type="number" name="qty[<?= (int)$lineId ?>]" min="1" max="<?= (int)$option['available'] ?>" value="1" required></label>
            </div>
            <?php endforeach; ?>
            <output aria-live="polite"></output>
            <label for="return-reason">Reason for return</label>
            <textarea id="return-reason" name="reason" maxlength="600" rows="3" required></textarea>
            <button name="action" value="request_return">Submit return request</button>
        </form>
    </details>
    <script src="return_picker.js" defer></script>
    <?php else: ?><p>All purchased units are included in return requests.</p><?php endif; ?>
</section>
