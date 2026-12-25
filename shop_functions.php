<?php

const SHIPPING_FEE = 200.00;
const DEMO_COD_TRANSACTION = 'DEMO-COD';

function unit_price(array $product): float
{
    $discount = max(0, min(100, (float)$product['discount_percentage']));
    return round((float)$product['price'] * (1 - $discount / 100), 2);
}

function cart_items(PDO $pdo, int $customerId, bool $lock = false): array
{
    $sql = 'SELECT p.id, p.name, p.brand, p.model_number, p.price, p.discount_percentage,
                   p.stock, p.image, p.status, c.quantity
            FROM cart c JOIN products p ON p.id = c.product_id
            WHERE c.customer_id = ? ORDER BY p.id';
    $stmt = $pdo->prepare($sql . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute([$customerId]);
    return $stmt->fetchAll();
}

function cart_subtotal(array $items): float
{
    $subtotal = 0;
    foreach ($items as $item) {
        $subtotal += unit_price($item) * (int)$item['quantity'];
    }
    return round($subtotal, 2);
}

function is_demo_cod_order(array $order): bool
{
    return $order['payment_method'] === 'cod'
        && $order['transaction_code'] === DEMO_COD_TRANSACTION;
}

function can_cancel_cod_order(array $order): bool
{
    return $order['payment_method'] === 'cod'
        && ($order['payment_status'] === 'pending' || is_demo_cod_order($order))
        && in_array($order['status'], ['pending', 'confirmed', 'processing'], true);
}

// The caller must hold the order row lock for the transaction.
function cancel_cod_order(PDO $pdo, int $orderId, array $order): void
{
    if (!can_cancel_cod_order($order)) {
        throw new RuntimeException('This order can no longer be cancelled.');
    }

    if ($order['stock_reserved']) {
        $restore = $pdo->prepare('
            UPDATE products p
            JOIN (
                SELECT product_id, SUM(quantity) AS quantity
                FROM order_items WHERE order_id = ? GROUP BY product_id
            ) items ON items.product_id = p.id
            SET p.stock = p.stock + items.quantity
        ');
        $restore->execute([$orderId]);
    }

    $paymentStatus = is_demo_cod_order($order) ? 'cancelled' : $order['payment_status'];
    $stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled', payment_status = ?, stock_reserved = 0 WHERE id = ?");
    $stmt->execute([$paymentStatus, $orderId]);
}

// Called in the transaction that marks a paid order delivered.
function record_order_sales(PDO $pdo, int $orderId): void
{
    $stmt = $pdo->prepare("
        INSERT INTO sales (order_id, product_id, quantity, sale_amount, sale_date)
        SELECT order_id, product_id, SUM(quantity), SUM(subtotal), CURRENT_DATE()
        FROM order_items
        WHERE order_id = ?
        GROUP BY order_id, product_id
        ON DUPLICATE KEY UPDATE quantity = VALUES(quantity), sale_amount = VALUES(sale_amount)
    ");
    $stmt->execute([$orderId]);
}

function storefront_image(string $path): string
{
    $file = __DIR__ . '/' . $path;
    if (str_starts_with($path, 'Images/') && is_file($file . '.webp')
        && is_file($file) && filemtime($file . '.webp') >= filemtime($file)) {
        return $path . '.webp';
    }
    return $path;
}

function product_image(array $product): ?string
{
    $image = (string)($product['image'] ?? '');
    if (preg_match('~^(Images|uploads)/[a-zA-Z0-9_./-]+$~i', $image)
        && !str_contains($image, '..') && is_file(__DIR__ . '/' . $image)) {
        return storefront_image($image);
    }
    return null;
}

function render_product_image(array $product, string $alt = '', bool $lazy = true): void
{
    $image = product_image($product);
    if ($image === null) {
        echo '<span class="product-no-photo">Photo unavailable</span>';
        return;
    }
    $src = htmlspecialchars($image, ENT_QUOTES, 'UTF-8');
    $description = htmlspecialchars($alt, ENT_QUOTES, 'UTF-8');
    $loading = $lazy ? ' loading="lazy"' : '';
    echo '<img src="' . $src . '" alt="' . $description . '"' . $loading . '>';
}
