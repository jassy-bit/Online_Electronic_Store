<?php

$host = getenv("STORE_DB_HOST") ?: "localhost";
$dbname = getenv("STORE_DB_NAME") ?: "online_electronic_store";
$username = getenv("STORE_DB_USER") ?: "root";
$password = getenv("STORE_DB_PASSWORD") ?: "";
date_default_timezone_set("Asia/Kathmandu");

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Match SQL date boundaries and TIMESTAMP display to Nepal time.
    $pdo->exec("SET time_zone = '+05:45'");
    $pdo->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

} catch (PDOException $e) {

    error_log($e->getMessage());
    http_response_code(503);
    exit("Database unavailable. Start MySQL in XAMPP and follow the database setup in README.md.");

}
