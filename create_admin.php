<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$email = strtolower(trim($argv[1] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    exit("Usage: php create_admin.php your-email@example.com\n");
}

require __DIR__ . '/database.php';
$check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$check->execute([$email]);
if ($check->fetchColumn()) {
    exit("That email is already registered. Use a different email for the new administrator.\n");
}

$password = bin2hex(random_bytes(10));
$stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, status) VALUES ('Administrator', ?, ?, 'admin', 'active')");
$stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
echo "Admin account: $email\nPassword: $password\n";
