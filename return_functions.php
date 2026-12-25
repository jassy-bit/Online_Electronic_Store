<?php
function return_lines(PDO $pdo, ?int $orderId = null): array
{
    $sql = "SELECT t.return_id, t.order_item_id, t.quantity, i.price, p.name
        FROM return_items t JOIN order_items i ON i.id=t.order_item_id
        JOIN products p ON p.id=i.product_id";
    if ($orderId !== null) $sql .= ' WHERE i.order_id=?';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($orderId === null ? [] : [$orderId]);
    $lines = [];
    foreach ($stmt as $line) $lines[$line['return_id']][] = $line;
    return $lines;
}

function return_options(PDO $pdo, int $orderId): array
{
    $stmt = $pdo->prepare("SELECT i.id, p.name, i.quantity, CAST(i.price*100 AS SIGNED) AS cents,
        i.quantity - COALESCE((SELECT SUM(t.quantity) FROM return_items t
            JOIN order_returns r ON r.id=t.return_id
            WHERE t.order_item_id=i.id AND r.status <> 'rejected'),0) AS available
        FROM order_items i JOIN products p ON p.id=i.product_id WHERE i.order_id=? ORDER BY i.id");
    $stmt->execute([$orderId]);
    return $stmt->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
}

// Serialize requests for the same order before reading remaining quantities.
function request_return(PDO $pdo, int $id, int $customer, string $reason, array $selected, array $quantities, string $key): void
{
    if (trim($reason) === '' || mb_strlen($reason) > 600) {
        throw new DomainException('Enter a reason of up to 600 characters.');
    }
    if (!$selected || !preg_match('/^[a-f0-9]{32}$/D', $key)) {
        throw new DomainException('Select at least one product.');
    }
    $stmt = $pdo->prepare("SELECT CAST(total_amount*100 AS SIGNED) FROM orders WHERE id=? AND customer_id=?
        AND status='delivered' AND payment_status='paid' AND total_amount>0 FOR UPDATE");
    $stmt->execute([$id, $customer]);
    $total = (int)$stmt->fetchColumn();
    if (!$total) throw new DomainException('This order is not eligible for a return.');

    $options = return_options($pdo, $id);
    $full = count($selected) === count($options);
    $amount = 0;
    $lines = [];
    foreach ($selected as $itemId => $checked) {
        $item = $options[$itemId] ?? null;
        $qty = filter_var($quantities[$itemId] ?? null, FILTER_VALIDATE_INT);
        if (!$item || !$qty || $qty < 1 || $qty > $item['available']) {
            throw new DomainException('Check the remaining quantity for each selected product.');
        }
        $lines[$itemId] = $qty;
        $full = $full && $qty === (int)$item['quantity'];
        $amount += $qty * $item['cents'];
    }
    if ($full) $amount = $total;
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount)*100,0) FROM order_returns WHERE order_id=? AND status <> 'rejected'");
    $stmt->execute([$id]);
    if ($amount <= 0 || $amount + (int)$stmt->fetchColumn() > $total) {
        throw new DomainException('The refund amount is outside the remaining order balance.');
    }
    $pdo->prepare('INSERT INTO order_returns(order_id, reason, amount, request_key) VALUES(?,?,?/100,?)')
        ->execute([$id, trim($reason), $amount, $key]);
    $returnId = $pdo->lastInsertId();
    $insert = $pdo->prepare('INSERT INTO return_items(return_id, order_item_id, quantity) VALUES(?,?,?)');
    foreach ($lines as $itemId => $qty) $insert->execute([$returnId, $itemId, $qty]);
}


function update_return(PDO $pdo, int $id, string $next, string $note, bool $restock): void
{
    $stmt = $pdo->prepare("SELECT r.status FROM order_returns r JOIN orders o ON o.id=r.order_id
        WHERE r.id=? AND o.status='delivered' AND o.payment_status='paid' AND o.total_amount>=r.amount FOR UPDATE");
    $stmt->execute([$id]);
    $state = $stmt->fetchColumn();
    $allowed = ['requested'=>['approved','rejected'], 'approved'=>['received'], 'received'=>['refunded']];
    if (!in_array($next, $allowed[$state] ?? [], true)) {
        throw new DomainException('This action is no longer available. Check the current status.');
    }
    $note = trim($note);
    if ($next === 'refunded') {
        if ($note === '' || mb_strlen($note) > 120) throw new DomainException('Enter the completed refund reference.');
        $pdo->prepare("UPDATE order_returns SET status='refunded', refund_reference=? WHERE id=?")->execute([$note,$id]);
    } elseif ($next === 'received') {
        if ($restock) {
            $pdo->prepare('UPDATE products p JOIN (SELECT i.product_id,SUM(t.quantity) AS qty
                FROM return_items t JOIN order_items i ON i.id=t.order_item_id
                WHERE t.return_id=? GROUP BY i.product_id) x ON x.product_id=p.id SET p.stock=p.stock+x.qty')->execute([$id]);
        }
        $pdo->prepare("UPDATE order_returns SET status='received', restocked=? WHERE id=?")->execute([(int)$restock,$id]);
    } else {
        if ($note === '' || mb_strlen($note) > 500) {
            throw new DomainException('Enter return instructions or a rejection reason, up to 500 characters.');
        }
        $pdo->prepare('UPDATE order_returns SET status=?, decision_note=? WHERE id=?')->execute([$next,$note,$id]);
    }
}
