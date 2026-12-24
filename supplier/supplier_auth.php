
<?php
require_once __DIR__ . "/../auth.php";

require_once __DIR__ . "/../database.php";

require_account("supplier", "../");
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_csrf();
}

$stmt = $pdo->prepare("
    SELECT s.id, u.name, u.email, u.phone
    FROM suppliers s
    JOIN users u ON u.id = s.user_id
    WHERE s.user_id = ? AND s.status = 'active'
");
$stmt->execute([$_SESSION["user_id"]]);
$supplier = $stmt->fetch();
if (!$supplier) {
    http_response_code(403);
    exit("Your supplier profile is unavailable. Contact the administrator.");
}
$supplier_id = (int)$supplier["id"];

// HTML escaping function
function supplier_e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}
