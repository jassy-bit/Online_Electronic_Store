<?php

require_once "auth.php";
require_once "database.php";

function wants_json(): bool {
    return (($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "") === "fetch")
        || str_contains($_SERVER["HTTP_ACCEPT"] ?? "", "application/json");
}

function finish(bool $ok, string $message, string $redirect, array $extra = [], int $status = 200): void {
    if (wants_json()) {
        http_response_code($status);
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(array_merge(["ok" => $ok, "message" => $message], $extra));
        exit;
    }
    $_SESSION["flash"] = ["type" => $ok ? "ok" : "err", "msg" => $message];
    header("Location: " . $redirect);
    exit;
}

$back = $_POST['back'] ?? '';
if (!is_string($back) || !preg_match('~^(index\.php|products\.php(?:\?[a-zA-Z0-9_%=&+.-]*)?|products_details\.php\?id=[0-9]+)$~D', $back)) {
    $back = 'products.php';
}


if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: products.php");
    exit;
}


if (empty($_SESSION["user_id"])) {
    finish(false, "Please log in to add items to your cart.", "login.php", ["login" => "login.php"], 401);
}
check_csrf();

if (($_SESSION["role"] ?? "") !== "customer") {
    finish(false, "Only customer accounts can use the cart.", $back, [], 403);
}

$uid = (int)$_SESSION["user_id"];
$account = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'customer' AND status = 'active'");
$account->execute([$uid]);
if (!$account->fetchColumn()) {
    $_SESSION = [];
    finish(false, "Please sign in again.", "login.php", ["login" => "login.php"], 401);
}

$pid = filter_input(INPUT_POST, "product_id", FILTER_VALIDATE_INT);
$qty = max(1, min(4294967295, (int)filter_input(INPUT_POST, "quantity", FILTER_VALIDATE_INT)));

if (!$pid || $pid <= 0) {
    finish(false, "Invalid product.", $back, [], 400);
}

try {
    $st = $pdo->prepare("SELECT stock FROM products WHERE id = :id AND status = 'active'");
    $st->execute([":id" => $pid]);
    $stock = $st->fetchColumn();

    if ($stock === false || (int)$stock <= 0) {
        finish(false, "Sorry, this product is out of stock.", $back, [], 409);
    }
    $stock = (int)$stock;

    $st = $pdo->prepare("
        INSERT INTO cart (customer_id, product_id, quantity) VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE quantity = LEAST(cart.quantity + VALUES(quantity), ?)
    ");
    $st->execute([$uid, $pid, min($qty, $stock), $stock]);

    $st = $pdo->prepare("SELECT COALESCE(SUM(quantity),0) FROM cart WHERE customer_id = :u");
    $st->execute([":u" => $uid]);
    $count = (int)$st->fetchColumn();

    
    if (!empty($_POST["buy_now"]) && !wants_json()) {
        header("Location: cart.php");
        exit;
    }

    finish(true, "Cart updated. Quantities are limited to available stock.", $back, ["cart_count" => $count]);

} catch (PDOException $ex) {
    finish(false, "Something went wrong. Please try again.", $back, [], 500);
}
