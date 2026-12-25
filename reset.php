<?php
require_once 'auth.php';
require_once 'database.php';
require_once 'validation.php';
header('Cache-Control: no-store');
require_once __DIR__ . '/reset_mail.php';

$message = '';
$enterCode = isset($_GET['code']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (!$enterCode) {
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        $lookup = $pdo->prepare("SELECT id,email FROM users WHERE email=? AND status='active'");
        $lookup->execute([$email ?: '']);
        $account = $lookup->fetch();
        if ($email && $account && filter_var($account['email'], FILTER_VALIDATE_EMAIL)) {
            $code = bin2hex(random_bytes(16));
            $issue = $pdo->prepare("INSERT INTO password_resets(user_id,code_hash,issued)
                VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE
                code_hash=IF(issued <= NOW()-INTERVAL 1 MINUTE, VALUES(code_hash), code_hash),
                issued=IF(issued <= NOW()-INTERVAL 1 MINUTE, NOW(), issued)");
            $issue->execute([$account['id'],hash('sha256',$code)]);
            if ($issue->rowCount() && !send_reset_code($account['email'], $code)) {
                $clear = $pdo->prepare('DELETE FROM password_resets WHERE user_id=? AND code_hash=?');
                $clear->execute([$account['id'], hash('sha256', $code)]);
            }
        }
        header('Location: reset.php?code=1',true,303);
        exit;
    }
    $password = (string)filter_input(INPUT_POST,'password');
    $message = validate_password($password);
    if ($message === '' && $password !== filter_input(INPUT_POST,'confirm')) {
        $message = 'Passwords must match.';
    }
    if ($message === '') {
        $hash = hash('sha256', trim((string)filter_input(INPUT_POST,'code')));
        $update = $pdo->prepare("UPDATE users u JOIN password_resets r ON r.user_id=u.id
            SET u.password=?, r.code_hash=NULL
            WHERE r.code_hash=? AND r.issued>NOW()-INTERVAL 15 MINUTE AND u.status='active'");
        $update->execute([password_hash($password,PASSWORD_DEFAULT),$hash]);
        if ($update->rowCount()) {
            $_SESSION = [];
            session_regenerate_id(true);
            $message = 'Password changed. Sign in with your new password.';
            $done = true;
        } else {
            $message = 'Invalid or expired code. Request a new one.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset password | ElectroDeals</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="auth.css">
</head>
<body class="auth-layout">
<main class="auth-page">
<div class="auth-container">
    <div class="auth-card reset-card">
        <div class="auth-logo">
            <h1><a href="index.php">Electro<span>Deals</span></a></h1>
            <p>Your Online Electronics Store</p>
        </div>
        <h2><?= !empty($done) ? 'Password changed' : ($enterCode ? 'Choose a new password' : 'Forgot your password?') ?></h2>
        <?php if (!empty($done)): ?>
            <p class="auth-subtitle" role="status">You can now sign in with your new password.</p>
        <?php else: ?>
            <p class="auth-subtitle">
                <?= $enterCode ? 'Enter the latest code from your email. It expires in 15 minutes.' : 'Enter your account email to receive a reset code.' ?>
            </p>
            <?php if ($message !== ''): ?>
                <p class="alert alert-error" role="alert"><?= htmlspecialchars($message) ?></p>
            <?php endif; ?>
            <form method="post">
                <?= csrf_field() ?>
                <?php if ($enterCode): ?>
                    <div class="form-group">
                        <label for="code">Email code</label>
                        <input id="code" name="code" autocomplete="one-time-code" autocapitalize="none" spellcheck="false" required>
                    </div>
                    <div class="form-group">
                        <label for="password">New password</label>
                        <input id="password" type="password" name="password" autocomplete="new-password" aria-describedby="rules" required>
                        <small class="password-help" id="rules">Use at least 8 characters with uppercase and lowercase letters, a number and a special character.</small>
                    </div>
                    <div class="form-group">
                        <label for="confirm">Confirm password</label>
                        <input id="confirm" type="password" name="confirm" autocomplete="new-password" required>
                    </div>
                <?php else: ?>
                    <div class="form-group">
                        <label for="email">Account email</label>
                        <input id="email" type="email" name="email" autocomplete="email" placeholder="Enter your email" required>
                    </div>
                <?php endif; ?>
                <button class="btn-primary btn-full" type="submit"><?= $enterCode ? 'Change password' : 'Send reset code' ?></button>
            </form>
            <?php if ($enterCode): ?>
                <p class="password-help">Check your spam folder and wait one minute before requesting another code.</p>
            <?php endif; ?>
        <?php endif; ?>
        <div class="auth-footer">
            <?php if (empty($done)): ?>
                <a href="<?= $enterCode ? 'reset.php' : 'reset.php?code=1' ?>"><?= $enterCode ? 'Request another code' : 'I already have a code' ?></a>
            <?php endif; ?>
            <a href="login.php">Back to sign in</a>
        </div>
    </div>
</div>
</main>
</body>
</html>
