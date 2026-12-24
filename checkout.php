<?php
require_once "auth.php";
require_once "database.php";
require_once "shop_functions.php";

require_account("customer");
$uid = (int)$_SESSION["user_id"];
$stmt = $pdo->prepare("SELECT name, email, phone, address FROM users WHERE id = ?");
$stmt->execute([$uid]);
$user = $stmt->fetch();

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$name = $user['name'];
$phone = $user['phone'];
$address = $user['address'];
$method = 'cod';
$esewaEnabled = getenv('STORE_ESEWA_SANDBOX') === '1';
$paymentMethods = $esewaEnabled ? ['cod', 'esewa'] : ['cod'];
$error = '';
$items = cart_items($pdo, $uid);

if (!$items) {
    header('Location: cart.php');
    exit;
}

foreach ($items as $item) {
    if ($item['status'] !== 'active' || (int)$item['stock'] < (int)$item['quantity']) {
        $_SESSION['flash'] = ['type' => 'err', 'msg' => 'Some items are unavailable. Update or remove them to continue.'];
        header('Location: cart.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim((string)filter_input(INPUT_POST, 'name'));
    $phone = trim((string)filter_input(INPUT_POST, 'phone'));
    $address = trim((string)filter_input(INPUT_POST, 'address'));
    $method = filter_input(INPUT_POST, 'payment_method');

    if ($name === '' || mb_strlen($name) > 100 || !preg_match('/^[0-9+() -]{7,20}$/D', $phone)
        || strlen(preg_replace('/[^0-9]/', '', $phone)) < 7
        || $address === '' || mb_strlen($address) > 255 || !in_array($method, $paymentMethods, true)) {
        $error = 'Enter a recipient name, valid phone number, delivery address and payment method.';
    } else {
        try {
            $pdo->beginTransaction();
            $currentItems = cart_items($pdo, $uid, true);
            if (!$currentItems) {
                throw new RuntimeException('Your cart is empty.');
            }

            $total = cart_subtotal($currentItems) + SHIPPING_FEE;
            $orderNumber = 'ED-' . strtoupper(bin2hex(random_bytes(8)));
            $transactionId = $method === 'esewa' ? bin2hex(random_bytes(16)) : null;
            $stockReserved = $method === 'cod' ? 1 : 0;
            $stmt = $pdo->prepare("
                INSERT INTO orders
                    (customer_id, order_number, total_amount, shipping_name, shipping_address,
                     phone, payment_method, transaction_uuid, stock_reserved)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $uid, $orderNumber, $total, $name, $address, $phone, $method, $transactionId,
                $stockReserved,
            ]);
            $orderId = (int)$pdo->lastInsertId();

            $insertItem = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)');
            $reserveStock = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND status = 'active' AND stock >= ?");
            foreach ($currentItems as $item) {
                $quantity = (int)$item['quantity'];
                if ($quantity < 1 || $item['status'] !== 'active' || (int)$item['stock'] < $quantity) {
                    throw new RuntimeException('Stock has changed. Review your cart before trying again.');
                }
                if ($stockReserved) {
                    $reserveStock->execute([$quantity, $item['id'], $quantity]);
                    if ($reserveStock->rowCount() !== 1) {
                        throw new RuntimeException('Stock has changed. Review your cart before trying again.');
                    }
                }
                $insertItem->execute([$orderId, $item['id'], $quantity, unit_price($item)]);
            }

            $pdo->prepare('DELETE FROM cart WHERE customer_id = ?')->execute([$uid]);
            $pdo->commit();

            if ($method === 'cod') {
                $_SESSION['order_message'] = 'Order placed. Awaiting store confirmation.';
            }
            $page = $method === 'esewa' ? 'payment.php?order_id=' : 'order_details.php?order_id=';
            header('Location: ' . $page . $orderId);
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($exception instanceof PDOException) {
                error_log($exception->getMessage());
                $error = 'Unable to place your order. Please try again.';
            } else {
                $error = $exception->getMessage();
            }
        }
    }
}

$subtotal = cart_subtotal($items);
$shipping = SHIPPING_FEE;
$total = $subtotal + $shipping;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Checkout | ElectroDeals</title>

<link rel="stylesheet" href="navbar.css">
<link rel="stylesheet" href="style.css">
</head>

<body class="checkout-page">
<?php require "navbar.php"; ?>

<main class="checkout-container">

    <h1>Checkout</h1>

    <div class="checkout-steps">
        <span>1. Cart</span>
        <span class="active">2. Shipping</span>
        <span>3. Payment</span>
    </div>

    <?php if ($error): ?>
        <div class="flash err"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="checkout.php">
                    <?= csrf_field() ?>

        <div class="checkout-layout">

            <section class="checkout-form">

                <h2>Shipping Information</h2>

                <label>Full Name</label>
                <input
                    type="text"
                    name="name" maxlength="100"
                    value="<?= e($name) ?>"
                    required
                >

                <label>Email Address</label>
                <input
                    type="email"
                    value="<?= e($user["email"]) ?>"
                    readonly
                >

                <label>Phone Number</label>
                <input
                    type="tel"
                    name="phone" maxlength="20"
                    value="<?= e($phone) ?>"
                    required
                >

                <label>Delivery Address</label>
                <textarea
                    name="address" maxlength="255"
                    rows="4"
                    required
                ><?= e($address) ?></textarea>

                <h2>Payment Method</h2>

                <label class="payment-option">
                    <input type="radio" name="payment_method" value="cod" <?= $method !== 'esewa' ? 'checked' : '' ?>>
                    <span><strong>Cash on delivery</strong><small>Pay when your order arrives.</small></span>
                </label>

                <?php if ($esewaEnabled): ?>
                <label class="payment-option">
                    <input
                        type="radio"
                        name="payment_method"
                        value="esewa"
                        <?= $method === "esewa" ? "checked" : "" ?>
                    >

                    <span>
                        <strong>eSewa (Test)</strong>
                        <small>eSewa sandbox only. Use a test account.</small>
                    </span>
                </label>
                <?php endif; ?>

                <button class="btn btn-red checkout-submit">
                    Place Order
                </button>

            </section>

            <aside class="checkout-summary">

                <h2>Order Summary</h2>

                <?php foreach ($items as $item): ?>

                    <div class="checkout-product">

                        <span>
                            <?= e($item["name"]) ?>
                            × <?= (int)$item["quantity"] ?>
                        </span>

                        <strong>
                            Rs.
                            <?= number_format(
                                unit_price($item) *
                                (int)$item["quantity"],
                                2
                            ) ?>
                        </strong>

                    </div>

                <?php endforeach; ?>

                <hr>

                <div class="checkout-total-row">
                    <span>Subtotal</span>
                    <span>Rs. <?= number_format($subtotal, 2) ?></span>
                </div>

                <div class="checkout-total-row">
                    <span>Shipping</span>
                    <span>Rs. <?= number_format($shipping, 2) ?></span>
                </div>

                <div class="checkout-total-row grand">
                    <strong>Total</strong>
                    <strong>Rs. <?= number_format($total, 2) ?></strong>
                </div>

            </aside>

        </div>

    </form>

</main>

</body>
</html>
