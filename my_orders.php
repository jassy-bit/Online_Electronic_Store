<?php

require_once "auth.php";
require_once "database.php";

require_account("customer");

$uid = (int)$_SESSION["user_id"];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Fetch customer's orders
$stmt = $pdo->prepare("
    SELECT
        o.id,
        o.order_number,
        o.total_amount,
        o.shipping_address,
        o.phone,
        o.status,
        o.payment_method,
        o.payment_status,
        o.created_at,
        COUNT(oi.id) AS total_items,
        COUNT(DISTINCT CASE WHEN p.id IS NOT NULL AND r.id IS NULL THEN p.id END) AS ready_reviews,
        COUNT(DISTINCT CASE WHEN r.status = 'pending' THEN p.id END) AS pending_reviews,
        COUNT(DISTINCT CASE WHEN r.status = 'approved' THEN p.id END) AS approved_reviews,
        MIN(CASE WHEN p.id IS NOT NULL AND r.id IS NULL THEN p.id END) AS first_review_product
    FROM orders o
    LEFT JOIN order_items oi
        ON o.id = oi.order_id
    LEFT JOIN products p
        ON p.id = oi.product_id AND o.status = 'delivered' AND o.payment_status = 'paid'
    LEFT JOIN reviews r
        ON r.id = (
            SELECT MAX(existing.id)
            FROM reviews existing
            WHERE existing.customer_id = o.customer_id AND existing.product_id = p.id
        )
    WHERE o.customer_id = ?
    GROUP BY o.id
    ORDER BY o.created_at DESC
");

$stmt->execute([$uid]);

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
$paymentLabels = ['cod' => 'Cash on delivery', 'esewa' => 'eSewa'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>My Orders | ElectroDeals</title>

    <link rel="stylesheet" href="navbar.css">

    <style>

        .orders-container {
            max-width: 1100px;
            margin: 28px auto 40px;
            padding: 0 20px;
        }

        .orders-heading { margin-bottom: 20px; }
        .orders-heading h1 { margin: 0 0 6px; }
        .orders-heading p { margin: 0; color: #566478; }

        .order-card {
            background: #fff;
            border: 1px solid #dde4eb;
            border-radius: 12px;
            padding: 22px;
            margin-bottom: 20px;
            box-shadow: 0 3px 12px rgba(0,0,0,.05);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 15px;
        }

        .order-info { color: #566478; line-height: 1.7; overflow-wrap: anywhere; }
        .order-info strong { color: #253244; }
        .order-header h2 { font-size: 17px; margin: 0 0 4px; overflow-wrap: anywhere; }

        .order-status {
            align-self: flex-start;
            background: #fff3e0;
            color: #834006;
            padding: 7px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
        }

        .order-status.delivered { color: #17573d; background: #e5f5eb; }
        .order-status.cancelled { color: #992d33; background: #fcebed; }

        .order-content {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, .8fr);
            gap: 14px 24px;
            align-items: start;
        }

        .review-panel {
            padding: 14px 16px;
            border: 1px solid #dfe6ef;
            border-radius: 9px;
            background: #f6f8fb;
        }

        .review-panel.ready { border-color: #efcfb2; background: #fff5eb; }
        .review-panel h3 { margin: 0 0 6px; font-size: 15px; }
        .review-panel p { margin: 0 0 8px; color: #48596b; font-size: 14px; line-height: 1.45; }
        .review-panel p:last-child { margin-bottom: 0; }

        .order-total {
            font-size: 19px;
            font-weight: bold;
            color: #14243a;
            margin: 0;
        }

        .order-card footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid #e7ebf1;
        }

        .view-order-btn, .write-review-btn {
            display: inline-block;
            padding: 8px 13px;
            border-radius: 7px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
        }

        .view-order-btn { border: 1px solid #bfccd8; color: #253244; }
        .write-review-btn { background: #a7460c; color: #fff; }
        .view-order-btn:hover { background: #edf2f7; }
        .write-review-btn:hover { background: #863507; }
        .orders-container a:focus-visible { outline: 2px solid #205bc0; outline-offset: 3px; }

        .empty-orders {
            text-align: center;
            padding: 60px 20px;
            background: #fff;
            border-radius: 12px;
        }

        @media (max-width: 620px) {
            .orders-container { padding-inline: 14px; }
            .order-card { padding: 16px; }
            .order-content { grid-template-columns: minmax(0, 1fr); }
        }

    </style>

</head>

<body>
    <?php require_once "navbar.php"; ?>

<main class="orders-container">
    <header class="orders-heading">
        <h1>My Orders</h1>
        <p>Track your orders and review products after delivery.</p>
    </header>

    <?php if (empty($orders)): ?>

        <div class="empty-orders">

            <h3>No Orders Yet</h3>

            <p>You haven't placed any orders yet.</p>

            <a href="products.php" class="view-order-btn">
                Start Shopping
            </a>

        </div>

    <?php else: ?>

        <?php foreach ($orders as $order): ?>
            <?php
            $orderUrl = 'order_details.php?order_id=' . (int)$order['id'];
            $reviewProductId = (int)$order['first_review_product'];
            $readyReviews = (int)$order['ready_reviews'];
            $pendingReviews = (int)$order['pending_reviews'];
            $approvedReviews = (int)$order['approved_reviews'];
            ?>

            <article class="order-card">

                <div class="order-header">

                    <div>

                        <h2>
                            Order #<?= e($order["order_number"]) ?>
                        </h2>

                        <div class="order-info">

                            Placed on:
                            <?= e(date(
                                "d M Y",
                                strtotime($order["created_at"])
                            )) ?>

                        </div>

                    </div>

                    <span class="order-status <?= e($order['status']) ?>">
                        <?= e(ucwords(str_replace(
                            "_",
                            " ",
                            $order["status"]
                        ))) ?>
                    </span>

                </div>

                <div class="order-content">
                    <div class="order-info">
                        <div><strong>Products</strong> <?= (int)$order['total_items'] ?></div>
                        <div><strong>Delivery address</strong> <?= e($order['shipping_address']) ?></div>
                        <div><strong>Phone</strong> <?= e($order['phone']) ?></div>
                        <?php if (isset($paymentLabels[$order['payment_method']])): ?>
                            <div><strong>Payment</strong> <?= e($paymentLabels[$order['payment_method']]) ?> &middot; <?= e(ucfirst($order['payment_status'])) ?></div>
                        <?php endif; ?>
                    </div>
                    <section class="review-panel <?= $readyReviews ? 'ready' : '' ?>">
                        <h3>Product reviews</h3>
                        <?php if ($order['status'] === 'cancelled'): ?>
                            <p>Reviews are available for delivered purchases.</p>
                        <?php elseif ($order['status'] !== 'delivered' || $order['payment_status'] !== 'paid'): ?>
                            <p>You can write a review after payment and delivery are confirmed.</p>
                        <?php else: ?>
                            <?php if ($readyReviews): ?>
                                <p><?= $readyReviews ?> <?= $readyReviews === 1 ? 'product ready' : 'products ready' ?> to review.</p>
                            <?php endif; ?>
                            <?php if ($pendingReviews): ?>
                                <p><?= $pendingReviews ?> <?= $pendingReviews === 1 ? 'review' : 'reviews' ?> awaiting approval.</p>
                            <?php endif; ?>
                            <?php if ($approvedReviews): ?>
                                <p><?= $approvedReviews ?> <?= $approvedReviews === 1 ? 'review published' : 'reviews published' ?>.</p>
                            <?php endif; ?>
                            <?php if ($reviewProductId): ?>
                                <a class="write-review-btn" href="<?= e($orderUrl) ?>&amp;review_product=<?= $reviewProductId ?>#review-<?= $reviewProductId ?>">Write a review</a>
                            <?php else: ?>
                                <a class="view-order-btn" href="<?= e($orderUrl) ?>#purchased-products">Check review status</a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </section>
                </div>

                <footer>
                    <p class="order-total">Total Rs. <?= number_format((float)$order['total_amount'], 2) ?></p>
                    <a class="view-order-btn" href="<?= e($orderUrl) ?>">View order details</a>
                </footer>
            </article>

        <?php endforeach; ?>

    <?php endif; ?>

</main>

</body>
</html>
