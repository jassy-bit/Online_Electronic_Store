<?php
/*
|--------------------------------------------------------------------------
| ADMIN - ORDER MANAGEMENT
| ElectroDeals Online Electronic Store
|--------------------------------------------------------------------------
*/

require_once "admin_auth.php";
require_once __DIR__ . '/../shop_functions.php';
require_once __DIR__ . '/dashboard_data.php';

$success = "";
$error = "";

$search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
$filterStatus = is_string($_GET['status'] ?? null) ? strtolower(trim($_GET['status'])) : '';
$from = dashboard_date($_GET['from'] ?? null);
$to = dashboard_date($_GET['to'] ?? null);
$source = ($_GET['source'] ?? '') === 'live' ? 'live' : 'all';
$orderFilters = array_filter([
    'search' => $search,
    'status' => $filterStatus,
    'from' => $from?->format('Y-m-d'),
    'to' => $to?->format('Y-m-d'),
    'source' => $source === 'live' ? $source : null,
], static fn($value) => $value !== null && $value !== '');
$orderListLink = $orderFilters ? 'orders.php?' . http_build_query($orderFilters) : 'orders.php';

// Allowed order statuses
$allowedStatuses = [
    "pending",
    "confirmed",
    "processing",
    "shipped",
    "delivered",
    "cancelled"
];

function order_next_statuses(array $order): array
{
    if ($order['payment_method'] === 'esewa' && $order['payment_status'] !== 'paid') {
        return [];
    }

    $next = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped' => ['delivered'],
    ];
    $choices = $next[$order['status']] ?? [];
    if (!can_cancel_cod_order($order)) {
        $choices = array_values(array_diff($choices, ['cancelled']));
    }
    if (can_mark_cod_paid($order)) {
        $choices = array_values(array_diff($choices, ['delivered']));
    }
    return $choices;
}

function can_mark_cod_paid(array $order): bool
{
    return $order['payment_method'] === 'cod'
        && $order['payment_status'] === 'pending'
        && in_array($order['status'], ['shipped', 'delivered'], true);
}

function order_payment_label(array $order): string
{
    return match ($order['payment_method']) {
        'cod' => 'Cash on delivery',
        'esewa' => 'eSewa',
        default => 'Not recorded',
    };
}

// Update order status
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_csrf();

    $action = $_POST["action"] ?? "";

    if (in_array($action, ['update_status', 'mark_paid'], true)) {

        $orderId = filter_input(
            INPUT_POST,
            "order_id",
            FILTER_VALIDATE_INT
        );

        $status = strtolower(trim((string)filter_input(INPUT_POST, 'status')));

        if (!$orderId || $orderId <= 0) {
            $error = "Invalid order selected.";

        } elseif ($action === 'update_status' && !in_array($status, $allowedStatuses, true)) {
            $error = "Invalid order status.";

        } else {

            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('SELECT status, payment_method, payment_status, transaction_code, stock_reserved FROM orders WHERE id = ? FOR UPDATE');
                $stmt->execute([$orderId]);
                $current = $stmt->fetch();
                if (!$current) {
                    throw new RuntimeException('Order not found.');
                }

                if ($action === 'mark_paid') {
                    if (can_mark_cod_paid($current)) {
                        $stmt = $pdo->prepare("UPDATE orders SET status = 'delivered', payment_status = 'paid' WHERE id = ?");
                        $stmt->execute([$orderId]);
                        record_order_sales($pdo, $orderId);
                        log_admin_activity($pdo, 'Confirm Cash Payment', 'Cash collected for order #' . $orderId . '.');
                    } elseif ($current['payment_method'] !== 'cod' || $current['status'] !== 'delivered' || $current['payment_status'] !== 'paid') {
                        throw new RuntimeException('Cash payment can only be recorded after the order has shipped.');
                    }
                } elseif ($status !== $current['status']) {
                    if (!in_array($status, order_next_statuses($current), true)) {
                        $message = $current['payment_method'] === 'esewa' && $current['payment_status'] !== 'paid'
                            ? 'Wait for eSewa payment verification before changing the order status.'
                            : 'That status change is unavailable from the current status.';
                        throw new RuntimeException($message);
                    }
                    if ($status === 'cancelled') {
                        cancel_cod_order($pdo, $orderId, $current);
                    } else {
                        $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
                        $stmt->execute([$status, $orderId]);
                        if ($status === 'delivered' && $current['payment_status'] === 'paid') {
                            record_order_sales($pdo, $orderId);
                        }
                    }
                    log_admin_activity($pdo, 'Update Order Status', 'Order #' . $orderId . ' changed to ' . $status . '.');
                }
                $pdo->commit();
                $result = $action === 'mark_paid' ? 'paid' : 'updated';
                header('Location: orders.php?' . http_build_query(['success' => $result] + $orderFilters), true, 303);
                exit;
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($exception instanceof PDOException) {
                    error_log($exception->getMessage());
                    $error = 'Unable to update the order.';
                } else {
                    $error = $exception->getMessage();
                }
            }
        }
    }
}

// Success messages
if (isset($_GET["success"])) {
    $messages = [
        "updated" => "Order status updated successfully.",
        "paid" => "Cash payment recorded. The order is marked delivered and paid."
    ];

    $success = $messages[$_GET["success"]] ?? "";
}

// Search and filter
$sql = "
    SELECT
        o.id,
        o.order_number,
        o.customer_id,
        o.total_amount,
        o.shipping_address,
        o.phone,
        o.status,
        o.payment_method,
        o.payment_status,
        o.transaction_code,
        o.created_at,
        u.name AS customer_name,
        u.email AS customer_email,

        (
            SELECT COUNT(*)
            FROM order_items oi
            WHERE oi.order_id = o.id
        ) AS total_items

    FROM orders o

    LEFT JOIN users u
        ON o.customer_id = u.id

    WHERE 1 = 1
";

$params = [];

if ($search !== "") {
    $sql .= "
        AND (
            o.order_number LIKE ?
            OR u.name LIKE ?
            OR u.email LIKE ?
            OR o.phone LIKE ?
        )
    ";

    $term = "%" . $search . "%";

    $params = array_merge(
        $params,
        [$term, $term, $term, $term]
    );
}

if (in_array($filterStatus, $allowedStatuses, true)) {
    $sql .= " AND LOWER(o.status) = ?";
    $params[] = $filterStatus;
}

if ($from) {
    $sql .= ' AND o.created_at >= ?';
    $params[] = $from->format('Y-m-d');
}
if ($to) {
    $sql .= ' AND o.created_at < ?';
    $params[] = $to->modify('+1 day')->format('Y-m-d');
}

$sql .= report_order_source($source) . ' ORDER BY o.created_at DESC, o.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistics
$statsStmt = $pdo->query("
    SELECT
        COUNT(*) AS total_orders,

        SUM(CASE
            WHEN LOWER(status) = 'pending' THEN 1
            ELSE 0
        END) AS pending_orders,

        SUM(CASE
            WHEN LOWER(status) = 'processing' THEN 1
            ELSE 0
        END) AS processing_orders,

        SUM(CASE
            WHEN LOWER(status) = 'delivered' THEN 1
            ELSE 0
        END) AS delivered_orders

    FROM orders
");

$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

// View individual order
$viewOrder = null;
$orderItems = [];

$viewId = filter_input(
    INPUT_GET,
    "view",
    FILTER_VALIDATE_INT
);

if ($viewId && $viewId > 0) {

    $stmt = $pdo->prepare("
        SELECT
            o.*,
            u.name AS customer_name,
            u.email AS customer_email

        FROM orders o

        LEFT JOIN users u
            ON o.customer_id = u.id

        WHERE o.id = ?
    ");

    $stmt->execute([$viewId]);

    $viewOrder = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($viewOrder) {

        $stmt = $pdo->prepare("
            SELECT
                oi.product_id,
                oi.quantity,
                oi.price,
                oi.subtotal,
                p.name AS product_name

            FROM order_items oi

            LEFT JOIN products p
                ON oi.product_id = p.id

            WHERE oi.order_id = ?
        ");

        $stmt->execute([$viewId]);

        $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Status CSS class
function order_status_class($status) {

    $status = strtolower($status);

    $classes = [
        "pending" => "pending",
        "processing" => "processing",
        "shipped" => "shipped",
        "delivered" => "delivered",
        "cancelled" => "cancelled"
    ];

    return $classes[$status] ?? "pending";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Orders | ElectroDeals</title>

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="orders.css">

</head>

<body>

<?php include "sidebar.php"; ?>

<div class="admin-main">

    <?php include "header.php"; ?>

    <div class="orders-content">

        <!-- Page Heading -->
        <div class="orders-heading">
            <h2>Order Management</h2>

            <p>
                Monitor customer orders and manage order deliveries.
            </p>
        </div>

        <!-- Messages -->
        <?php if ($success): ?>
            <div class="order-alert success">
                <?= admin_e($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="order-alert error">
                <?= admin_e($error) ?>
            </div>
        <?php endif; ?>

        <!-- Order Statistics -->
        <div class="order-stats">

            <div class="order-stat">
                <div>
                    <span>Total Orders</span>
                    <h3>
                        <?= (int)($stats["total_orders"] ?? 0) ?>
                    </h3>
                </div>

                <div class="stat-icon orange">#</div>
            </div>

            <div class="order-stat">
                <div>
                    <span>Pending Orders</span>
                    <h3>
                        <?= (int)($stats["pending_orders"] ?? 0) ?>
                    </h3>
                </div>

                <div class="stat-icon yellow">
                    <i class="dot"></i>
                </div>
            </div>

            <div class="order-stat">
                <div>
                    <span>Processing Orders</span>
                    <h3>
                        <?= (int)($stats["processing_orders"] ?? 0) ?>
                    </h3>
                </div>

                <div class="stat-icon blue">↻</div>
            </div>

            <div class="order-stat">
                <div>
                    <span>Delivered Orders</span>
                    <h3>
                        <?= (int)($stats["delivered_orders"] ?? 0) ?>
                    </h3>
                </div>

                <div class="stat-icon green">✓</div>
            </div>

        </div>

        <!-- Individual Order Details -->
        <?php if ($viewId): ?>

            <div class="order-panel">

                <div class="panel-heading">
                    <h3>Order Details</h3>

                    <a href="<?= admin_e($orderListLink) ?>" class="back-btn">
                        Back to Orders
                    </a>
                </div>

                <?php if ($viewOrder): ?>

                    <div class="order-info-grid">

                        <div>
                            <span>Order Number</span>
                            <strong>
                                <?= admin_e($viewOrder["order_number"]) ?>
                            </strong>
                        </div>

                        <div>
                            <span>Customer</span>
                            <strong>
                                <?= admin_e($viewOrder["customer_name"] ?? "Unknown") ?>
                            </strong>
                        </div>

                        <div>
                            <span>Email</span>
                            <strong>
                                <?= admin_e($viewOrder["customer_email"] ?? "N/A") ?>
                            </strong>
                        </div>

                        <div>
                            <span>Phone</span>
                            <strong>
                                <?= admin_e($viewOrder["phone"] ?? "N/A") ?>
                            </strong>
                        </div>

                        <div>
                            <span>Order Date</span>
                            <strong>
                                <?= admin_e($viewOrder["created_at"]) ?>
                            </strong>
                        </div>

                        <div>
                            <span>Order Status</span>
                            <strong class="status <?= order_status_class($viewOrder["status"]) ?>">
                                <?= admin_e(ucfirst($viewOrder["status"])) ?>
                            </strong>
                        </div>

                        <div>
                            <span>Payment</span>
                            <strong><?= admin_e(order_payment_label($viewOrder)) ?></strong>
                            <small><?= admin_e(ucfirst($viewOrder['payment_status'])) ?></small>
                        </div>

                    </div>

                    <div class="shipping-info">
                        <h4>Shipping Address</h4>

                        <p>
                            <?= nl2br(admin_e($viewOrder["shipping_address"] ?? "N/A")) ?>
                        </p>
                    </div>

                    <h4 class="items-title">Ordered Products</h4>

                    <div class="table-responsive">

                        <table class="orders-table">

                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Product ID</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($orderItems as $item): ?>

                                    <tr>

                                        <td>
                                            <?= admin_e($item["product_name"] ?? "Product unavailable") ?>
                                        </td>

                                        <td>
                                            #<?= (int)$item["product_id"] ?>
                                        </td>

                                        <td>
                                            Rs. <?= number_format((float)$item["price"], 2) ?>
                                        </td>

                                        <td>
                                            <?= (int)$item["quantity"] ?>
                                        </td>

                                        <td>
                                            Rs. <?= number_format((float)$item["subtotal"], 2) ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                                <?php if (empty($orderItems)): ?>

                                    <tr>
                                        <td colspan="5" class="empty-orders">
                                            No products found for this order.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                    <div class="order-total">
                        Total Amount:
                        <strong>
                            Rs. <?= number_format((float)$viewOrder["total_amount"], 2) ?>
                        </strong>
                    </div>

                <?php else: ?>

                    <p class="empty-orders">Order not found.</p>

                <?php endif; ?>

            </div>

        <?php endif; ?>

        <!-- Search and Filter -->
        <div class="order-panel">

            <div class="panel-heading">
                <h3>All Customer Orders</h3>
            </div>

            <form method="GET" class="order-filters">
                <?php if ($source === 'live'): ?>
                    <input type="hidden" name="source" value="live">
                <?php endif; ?>
                <label>From <input type="date" name="from" value="<?= admin_e($from?->format('Y-m-d')) ?>"></label>
                <label>Through <input type="date" name="to" value="<?= admin_e($to?->format('Y-m-d')) ?>"></label>

                <input
                    type="text"
                    name="search"
                    placeholder="Search order, customer or email..."
                    value="<?= admin_e($search) ?>"
                >

                <select name="status">

                    <option value="">All Statuses</option>

                    <?php foreach ($allowedStatuses as $status): ?>

                        <option
                            value="<?= admin_e($status) ?>"
                            <?= $filterStatus === $status ? "selected" : "" ?>
                        >
                            <?= admin_e(ucfirst($status)) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <button type="submit" class="filter-btn">
                    Search
                </button>

                <a href="orders.php" class="reset-btn">
                    Reset
                </a>

            </form>

            <!-- Orders Table -->
            <div class="table-responsive">

                <table class="orders-table">

                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th>Total Amount</th>
                            <th>Order date and time (Nepal)</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (!empty($orders)): ?>

                        <?php foreach ($orders as $order): ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= admin_e($order["order_number"]) ?>
                                    </strong>
                                    <?php if (str_starts_with($order['order_number'], DEMO_SALES_PREFIX)): ?>
                                        <small class="order-payment-note">Simulated</small>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div class="customer-info">

                                        <strong>
                                            <?= admin_e($order["customer_name"] ?? "Unknown") ?>
                                        </strong>

                                        <small>
                                            <?= admin_e($order["customer_email"] ?? "") ?>
                                        </small>

                                    </div>
                                </td>

                                <td>
                                    <?= (int)$order["total_items"] ?> Items
                                </td>

                                <td class="amount">
                                    Rs. <?= number_format((float)$order["total_amount"], 2) ?>
                                </td>

                                <td>
                                    <?= admin_e(date(
                                        "d M Y, H:i:s",
                                        strtotime($order["created_at"])
                                    )) ?>
                                </td>

                                <td>
                                    <?= admin_e(order_payment_label($order)) ?>
                                    <small class="order-payment-note"><?= admin_e(ucfirst($order['payment_status'])) ?></small>
                                </td>
                                <td>
                                    <span class="status <?= order_status_class($order["status"]) ?>">
                                        <?= admin_e(ucfirst($order["status"])) ?>
                                    </span>
                                </td>

                                <td>

                                    <div class="order-actions">

                                        <a
                                            href="orders.php?<?= admin_e(http_build_query(['view' => (int)$order['id']] + $orderFilters)) ?>"
                                            class="view-btn"
                                        >
                                            View
                                        </a>

                                        <?php $nextStatuses = order_next_statuses($order); ?>
                                        <?php if (in_array('confirmed', $nextStatuses, true)): ?>
                                            <form method="POST" class="status-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                                <button type="submit" name="status" value="confirmed" class="view-btn">Confirm order</button>
                                            </form>
                                            <?php $nextStatuses = array_diff($nextStatuses, ['confirmed']); ?>
                                        <?php endif; ?>
                                        <?php if ($nextStatuses): ?>
                                            <form method="POST" class="status-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                                <select name="status" aria-label="Next status for <?= admin_e($order['order_number']) ?>" required>
                                                    <option value="">Choose status</option>
                                                    <?php foreach ($nextStatuses as $nextStatus): ?>
                                                        <option value="<?= admin_e($nextStatus) ?>"><?= admin_e(ucfirst($nextStatus)) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="view-btn">Save</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if (can_mark_cod_paid($order)): ?>
                                            <form method="POST" class="status-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="mark_paid">
                                                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                                <button type="submit" class="view-btn">
                                                    <?= $order['status'] === 'shipped' ? 'Mark delivered &amp; paid' : 'Mark paid' ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="empty-orders">
                                No customer orders found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

</body>
</html>
