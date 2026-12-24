<?php

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

function csrf_field(): string
{
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
}

function check_csrf(): void
{
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('The form has expired. Go back, reload the page and try again.');
    }
}

function require_account(string $role, string $prefix = ''): void
{
    global $pdo;
    if (($_SESSION['role'] ?? '') === $role && is_logged_in()) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = ? AND status = 'active'");
        $stmt->execute([$_SESSION['user_id'], $role]);
        if ($stmt->fetchColumn()) {
            return;
        }
        $_SESSION = [];
    }
    header('Location: ' . $prefix . (is_logged_in() ? 'index.php' : 'login.php'));
    exit;
}

function is_logged_in()
{
    return isset($_SESSION["user_id"]);
}
