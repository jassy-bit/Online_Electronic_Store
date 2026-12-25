
<?php
/*
|--------------------------------------------------------------------------
| ORDER DETAILS - ELECTRODEALS
|--------------------------------------------------------------------------
*/

require_once "auth.php";
require_once "database.php";
require_once "shop_functions.php";
require_once "reviews.php";

require_account("customer");

// Only customers can view their orders
if (($_SESSION["role"] ?? "") !== "customer") {
    header("Location: index.php");
    exit;
}

$uid = (int)$_SESSION["user_id"];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Validate order ID
$orderId = filter_input(INPUT_GET, "order_id", FILTER_VALIDATE_INT);

if (!$orderId || $orderId <= 0) {
    header("Location: my_orders.php");
    exit;
}

// Fetch order belonging to this customer only
$stmt = $pdo->prepare("
    SELECT
        id,
        order_number,
        total_amount,
        shipping_name,
        shipping_address,
        payment_method,
        payment_status,
        transaction_code,
        phone,
        status,
        updated_at, created_at
    FROM orders
    WHERE id = :order_id
      AND customer_id = :customer_id
    LIMIT 1
");

$stmt->execute([
    ":order_id" => $orderId,
    ":customer_id" => $uid
]);

$order = $stmt->fetch(PDO::FETCH_ASSOC);

// Do not show an order that does not belong to this customer
if (!$order) {
    $_SESSION["flash"] = [
        "type" => "error",
        "msg" => "Order not found."
    ];

    header("Location: my_orders.php");
    exit;
}

$steps = ['pending' => 'Placed', 'confirmed' => 'Confirmed', 'processing' => 'Processing',
          'shipped' => 'Shipped', 'delivered' => 'Delivered'];

$reviewProductId = filter_input(INPUT_GET, 'review_product', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$reviewRating = 0;
$reviewComment = '';
$reviewError = null;
$reviewSavedFor = $_SESSION['review_saved_for'] ?? null;
unset($_SESSION['review_saved_for']);
$cancellationError = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_order') {
    check_csrf();
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT status, payment_method, payment_status, transaction_code, stock_reserved FROM orders WHERE id = ? AND customer_id = ? FOR UPDATE');
        $stmt->execute([$orderId, $uid]);
        $current = $stmt->fetch();
        if (!$current) {
            throw new RuntimeException('Order not found.');
        }
        if ($current['status'] !== 'cancelled') {
            cancel_cod_order($pdo, $orderId, $current);
        }
        $pdo->commit();
        $_SESSION['order_message'] = 'Your order was cancelled.';
        header("Location: order_details.php?order_id=$orderId", true, 303);
        exit;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception instanceof PDOException) {
            error_log($exception->getMessage());
            $cancellationError = 'Unable to cancel the order. Please try again.';
        } else {
            $cancellationError = $exception->getMessage();
        }
        http_response_code(409);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'request_return') {
    check_csrf();
    require_once 'return_functions.php';
    try {
        $pdo->beginTransaction();
        request_return($pdo, $orderId, $uid, (string)filter_input(INPUT_POST, 'reason'),
            filter_input(INPUT_POST, 'selected', FILTER_DEFAULT, FILTER_REQUIRE_ARRAY) ?: [],
            filter_input(INPUT_POST, 'qty', FILTER_DEFAULT, FILTER_REQUIRE_ARRAY) ?: [],
            (string)filter_input(INPUT_POST, 'request_key'));
        $pdo->commit();
        header("Location: order_details.php?order_id=$orderId#return", true, 303);
        exit;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $returnError = $error instanceof DomainException ? $error->getMessage() : 'Unable to request a return. Try again.';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $reviewProductId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
    $reviewRating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]) ?: 0;
    $reviewComment = trim((string)filter_input(INPUT_POST, 'review_text'));
    if (strlen($reviewComment) > 4000 || preg_match('//u', $reviewComment) !== 1) {
        $reviewComment = '';
    }

    if (!$reviewProductId || !$reviewRating || preg_match('/\A.{1,1000}\z/us', $reviewComment) !== 1) {
        $reviewError = 'Choose a rating from 1 to 5 and write a review of up to 1,000 characters.';
    } else {
        $reviewError = submit_product_review($pdo, $uid, $orderId, $reviewProductId, $reviewRating, $reviewComment);
    }

    if ($reviewError === null) {
        $_SESSION['review_saved_for'] = ['order' => $orderId, 'product' => $reviewProductId];
        header("Location: order_details.php?order_id=$orderId#review-$reviewProductId", true, 303);
        exit;
    }
    http_response_code(422);
}

// Fetch products included in this order
$stmt = $pdo->prepare("
    SELECT
        oi.id,
        oi.product_id,
        oi.quantity,
        oi.price,
        oi.subtotal,
        p.name AS product_name,
        p.brand,
        p.image,
        (
            SELECT r.status FROM reviews r
            WHERE r.customer_id = :customer_id AND r.product_id = p.id
            ORDER BY r.id DESC LIMIT 1
        ) AS review_status
    FROM order_items oi
    LEFT JOIN products p ON p.id = oi.product_id
    WHERE oi.order_id = :order_id
    ORDER BY oi.id ASC
");

$stmt->execute([
    ":order_id" => $orderId,
    ":customer_id" => $uid
]);

$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate item subtotal for display
$itemSubtotal = 0;
$shownReviewProducts = [];

foreach ($items as $item) {
    $itemSubtotal += (float)$item["subtotal"];
}
if (isset($_GET["invoice"]) && $order["payment_status"] === "paid" && $order["status"] !== "cancelled") {
    require __DIR__ . "/invoice.php";
    exit;
}



?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Order Details | ElectroDeals</title>

    <link rel="stylesheet" href="navbar.css">
    <link rel="stylesheet" href="order-details.css">
</head>

<body>
<?php require "navbar.php"; ?>

<main class="order-details-container">

    <!-- Breadcrumb -->
    <div class="order-breadcrumb">
        <a href="index.php">Home</a>
        <span>/</span>
        <a href="my_orders.php">My Orders</a>
        <span>/</span>
        <span>Order Details</span>
    </div>

    <!-- Page heading -->
    <div class="order-page-heading">

        <div>
            <h1>Order Details</h1>
            <p>View your order information and purchased products.</p>
            <?php if (isset($_SESSION['order_message'])): ?>
                <p class="flash ok" role="status"><?= htmlspecialchars($_SESSION['order_message'], ENT_QUOTES, "UTF-8") ?></p>
                <?php unset($_SESSION['order_message']); ?>
            <?php endif; ?>
            <?php if ($cancellationError !== null): ?>
                <p class="order-review-error" role="alert"><?= e($cancellationError) ?></p>
            <?php endif; ?>
        </div>

        <a href="my_orders.php" class="back-orders-btn">
            ← Back to My Orders
        </a>

    </div>

    <!-- Order summary -->
    <section class="order-summary">

        <div class="summary-top">

            <div>
                <span class="summary-label">Order Number</span>

                <h2>#<?= e($order["order_number"]) ?></h2>
            </div>

            <span class="order-status">
                <?= e(ucwords(str_replace(
                    "_",
                    " ",
                    $order["status"]
                ))) ?>
            </span>

        </div>

        <?php if (isset($steps[$order['status']])): ?>
            <ol class="delivery-progress" aria-label="Delivery progress">
                <?php $reached = true; foreach ($steps as $key => $label): ?>
                    <li class="<?= $reached ? 'reached' : '' ?>" <?= $key === $order['status'] ? 'aria-current="step"' : '' ?>>
                        <?= e($label) ?>
                    </li>
                    <?php if ($key === $order['status']) $reached = false; ?>
                <?php endforeach; ?>
            </ol>
            <?php
            $nextStep = match ($order['status']) {
                'pending' => $order['payment_method'] === 'esewa' && $order['payment_status'] !== 'paid'
                    ? 'Complete your eSewa payment to continue.' : 'Awaiting order confirmation.',
                'confirmed' => 'Your order is confirmed. Preparation is next.',
                'processing' => 'Your order is being prepared for shipping.',
                'shipped' => 'Your order is on its way.',
                'delivered' => 'Delivery complete. You can review your purchases below.',
                default => ''
            };
            ?>
            <p><?= e($nextStep) ?></p>
        <?php endif; ?>
        <p><?= $order['status'] === 'cancelled' ? 'Order cancelled' : 'Order last updated' ?> &middot; <?= e($order['updated_at']) ?></p>
        <?php if ($order['payment_status'] === 'paid' && $order['status'] !== 'cancelled'): ?>
            <a id="invoice-download" class="back-orders-btn" href="order_details.php?order_id=<?= (int)$orderId ?>&amp;invoice=1">Download PDF invoice</a>
            <span id="invoice-status" role="status"></span>
            <script>
            document.getElementById('invoice-download').addEventListener('click', async function (event) {
                event.preventDefault();
                if (this.hasAttribute('aria-busy')) return;
                const status = document.getElementById('invoice-status');
                this.setAttribute('aria-busy', 'true');
                status.textContent = 'Preparing invoice…';
                try {
                    const url = new URL(this.href);
                    url.searchParams.set('invoice', 'browser');
                    const response = await fetch(url, { cache: 'no-store' });
                    if (!response.ok || response.redirected) throw new Error();
                    const data = await response.json();
                    const binary = atob(data.pdf);
                    if (!binary.startsWith('%PDF-')) throw new Error();
                    const bytes = Uint8Array.from(binary, char => char.charCodeAt(0));
                    const link = document.createElement('a');
                    link.href = URL.createObjectURL(new Blob([bytes], { type: 'application/pdf' }));
                    link.download = 'ElectroDeals-<?= (int)$orderId ?>.pdf';
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    setTimeout(() => URL.revokeObjectURL(link.href), 60000);
                    status.textContent = '';
                } catch {
                    status.textContent = 'Unable to download. Refresh the page and try again.';
                } finally {
                    this.removeAttribute('aria-busy');
                }
            });
            </script>
        <?php endif; ?>
        <?php if (can_cancel_cod_order($order)): ?>
            <form method="post" class="cancel-order">
                <?= csrf_field() ?>
                <button type="submit" name="action" value="cancel_order" class="back-orders-btn">Cancel order</button>
            </form>
        <?php endif; ?>
        <div class="summary-grid">

            <div class="summary-item">
                <span>Order Date</span>

                <strong>
                    <?= e(date(
                        "d M Y, h:i A",
                        strtotime($order["created_at"])
                    )) ?>
                </strong>
            </div>

            <div class="summary-item">
                <span>Order ID</span>

                <strong>#<?= (int)$order["id"] ?></strong>
            </div>

            <div class="summary-item">
                <span>Total Products</span>

                <strong><?= count($items) ?> product(s)</strong>
            </div>

        </div>

    </section>

    <?php require 'return_panel.php'; ?>

    <!-- Purchased products -->
    <section class="order-products" id="purchased-products">

        <h2>Purchased Products</h2>

        <?php if ($reviewError !== null): ?>
            <p class="order-review-error" role="alert"><?= e($reviewError) ?></p>
        <?php endif; ?>

        <?php if (empty($items)): ?>

            <p class="empty-message">
                No products were found for this order.
            </p>

        <?php else: ?>

            <?php foreach ($items as $item): ?>
                <?php
                $productId = (int)$item['product_id'];
                $isSubmittedProduct = $productId === $reviewProductId;
                ?>

                <div class="order-product">

                    <div class="order-product-image">

                        <?php render_product_image($item, $item["product_name"] ?? ""); ?>

                    </div>

                    <div class="order-product-info">

                        <h3>
                            <?= e($item["product_name"] ?: "Product no longer available") ?>
                        </h3>

                        <p>
                            Brand:
                            <?= e($item["brand"] ?: "—") ?>
                        </p>

                        <p>
                            Quantity:
                            <?= (int)$item["quantity"] ?>
                        </p>

                    </div>

                    <div class="order-product-price">

                        <span>Unit Price</span>

                        <strong>
                            Rs. <?= number_format(
                                (float)$item["price"],
                                2
                            ) ?>
                        </strong>

                        <span class="product-subtotal-label">
                            Subtotal
                        </span>

                        <strong class="product-subtotal">
                            Rs. <?= number_format(
                                (float)$item["subtotal"],
                                2
                            ) ?>
                        </strong>

                    </div>

                    <?php if ($order['status'] === 'delivered' && $order['payment_status'] === 'paid' && $item['product_name'] && !isset($shownReviewProducts[$productId])): ?>
                        <?php $shownReviewProducts[$productId] = true; ?>
                        <div class="order-review" id="review-<?= $productId ?>">
                            <?php if ($item['review_status'] === 'pending' && $reviewSavedFor === ['order' => $orderId, 'product' => $productId]): ?>
                                <p role="status">Your review was submitted and is awaiting approval.</p>
                            <?php elseif ($item['review_status']): ?>
                                <p>Review status: <strong><?= e(ucfirst($item['review_status'])) ?></strong></p>
                            <?php else: ?>
                                <details <?= $isSubmittedProduct ? 'open' : '' ?>>
                                    <summary>Write a review for <?= e($item['product_name']) ?></summary>
                                    <form action="order_details.php?order_id=<?= $orderId ?>#purchased-products" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="product_id" value="<?= $productId ?>">
                                        <label for="rating-<?= $productId ?>">Rating</label>
                                        <select required name="rating" id="rating-<?= $productId ?>">
                                            <option value="">Choose a rating</option>
                                            <?php for ($stars = 5; $stars >= 1; $stars--): ?>
                                                <option value="<?= $stars ?>" <?= $isSubmittedProduct && $reviewRating === $stars ? 'selected' : '' ?>><?= $stars ?> of 5 stars</option>
                                            <?php endfor; ?>
                                        </select>
                                        <label for="comment-<?= $productId ?>">Your review</label>
                                        <textarea required name="review_text" id="comment-<?= $productId ?>" rows="3" maxlength="1000"><?= $isSubmittedProduct ? e($reviewComment) : '' ?></textarea>
                                        <button type="submit">Submit review</button>
                                    </form>
                                </details>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

    <!-- Shipping information and payment summary -->
    <div class="order-bottom-grid">

        <section class="shipping-card">

            <h2>Delivery Information</h2>
            <?php if ($order['shipping_name']): ?><p><?= e($order['shipping_name']) ?></p><?php endif; ?>
            <p><?= $order['payment_method'] === 'cod' ? 'Cash on delivery' : e($order['payment_method'] ?: 'Payment') ?>
                &middot; <?= e(ucfirst($order['payment_status'])) ?></p>
            <?php if ($order['payment_method'] === 'esewa' && $order['payment_status'] === 'pending' && $order['status'] !== 'cancelled'): ?>
                <p><a href="payment.php?order_id=<?= (int)$order['id'] ?>">Retry eSewa payment</a></p>
            <?php endif; ?>

            <div class="shipping-row">

                <span>Delivery Address</span>

                <strong>
                    <?= nl2br(e($order["shipping_address"])) ?>
                </strong>

            </div>

            <div class="shipping-row">

                <span>Phone Number</span>

                <strong>
                    <?= e($order["phone"]) ?>
                </strong>

            </div>

        </section>

        <section class="payment-card">

            <h2>Order Summary</h2>

            <div class="payment-row">
                <span>Products Subtotal</span>

                <strong>
                    Rs. <?= number_format($itemSubtotal, 2) ?>
                </strong>
            </div>

            <div class="payment-row total-row">
                <span>Total Amount</span>

                <strong>
                    Rs. <?= number_format(
                        (float)$order["total_amount"],
                        2
                    ) ?>
                </strong>
            </div>

            <p class="payment-note">
                Final amount as recorded for this order.
            </p>

        </section>

    </div>

    <div class="order-footer">

        <a href="products.php" class="continue-shopping-btn">
            Continue Shopping
        </a>

    </div>

</main>

</body>
</html>
