
<?php
require_once __DIR__ . "/auth.php";

require_once "database.php";

/* =========================================
   Escape Output
========================================= */

function login_e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

/* =========================================
   Redirect Already Logged-In Users
========================================= */

if (isset($_SESSION["user_id"])) {

    $role = $_SESSION["role"] ?? "";

    if ($role === "admin") {
        header("Location: admin/dashboard.php");
        exit;
    }

    if ($role === "supplier") {
        header("Location: supplier/dashboard.php");
        exit;
    }

    if ($role === "customer") {
        header("Location: index.php");
        exit;
    }
}

$email = "";
$error = "";

/* =========================================
   Login Processing
========================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_csrf();

    $email = strtolower(trim((string)filter_input(INPUT_POST, "email")));
    $password = (string)filter_input(INPUT_POST, "password");

    /* Validation */

    if ($email === "") {

        $error = "Email address is required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Enter a valid email address.";

    } elseif ($password === "") {

        $error = "Password is required.";
    }

    /* Find User */

    if ($error === "") {

        $stmt = $pdo->prepare("
            SELECT
                id,
                name,
                email,
                password,
                role,
                status
            FROM users
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->execute([$email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        /* Verify Credentials */

        if (!$user || !password_verify($password, $user["password"])) {

            $error = "Invalid email or password.";

        } elseif ($user["status"] === "pending" && $user["role"] === "supplier") {

            $error = "Your supplier registration is awaiting admin approval. Please try again after approval.";

        } elseif ($user["status"] !== "active") {

            $error = "Your account is inactive. Please contact the administrator.";

        } else {

            /* Secure Session */

            session_regenerate_id(true);

            $_SESSION["user_id"] = (int)$user["id"];
            $_SESSION["user_name"] = $user["name"];
            $_SESSION["user_email"] = $user["email"];
            $_SESSION["role"] = $user["role"];

            /* Get IP Address */

            $ip_address = $_SERVER["REMOTE_ADDR"] ?? "127.0.0.1";

            if ($ip_address === "::1") {
                $ip_address = "127.0.0.1";
            }

            /* Admin Activity Logging */

            if ($user["role"] === "admin") {

                try {

                    $activity = $pdo->prepare("
                        INSERT INTO admin_activity (
                            admin_id,
                            action,
                            description,
                            ip_address
                        )
                        VALUES (?, ?, ?, ?)
                    ");

                    $activity->execute([
                        $user["id"],
                        "Login",
                        "Admin logged into ElectroDeals.",
                        $ip_address
                    ]);

                } catch (PDOException $e) {

                    error_log("Admin activity logging error: " . $e->getMessage());

                }
            }

            /* Role-Based Redirect */

            if ($user["role"] === "admin") {

                header("Location: admin/dashboard.php");
                exit;

            } elseif ($user["role"] === "supplier") {

                header("Location: supplier/dashboard.php");
                exit;

            } elseif ($user["role"] === "customer") {

                header("Location: index.php");
                exit;

            } else {

                // Unknown roles must not receive dashboard access.
                session_unset();
                session_destroy();

                header("Location: login.php");
                exit;
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Login | ElectroDeals</title>

    <link rel="stylesheet" href="style.css">

    <link rel="stylesheet" href="auth.css">

</head>

<body class="auth-layout">


<main class="auth-page">
<div class="auth-container">

    <div class="auth-card">

        <!-- LOGO -->

        <div class="auth-logo">

            <h1>
                Electro<span>Deals</span>
            </h1>

            <p>
                Your Online Electronics Store
            </p>

        </div>

        <h2>Login</h2>

        <p class="auth-subtitle">
            Login to your ElectroDeals account
        </p>

        <!-- ERROR MESSAGE -->

        <?php if ($error !== ""): ?>

            <div class="alert alert-error">
                <?= login_e($error) ?>
            </div>

        <?php endif; ?>

        <!-- SUCCESS MESSAGE -->

        <?php if (isset($_SESSION["success"])): ?>

            <div class="alert alert-success">
                <?= login_e($_SESSION["success"]) ?>
            </div>

            <?php unset($_SESSION["success"]); ?>

        <?php endif; ?>

        <!-- LOGIN FORM -->

        <form method="POST" action="" novalidate>
                    <?= csrf_field() ?>

            <div class="form-group">

                <label for="email">
                    Email Address
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= login_e($email) ?>"
                    placeholder="Enter your email"
                    maxlength="150"
                    required
                >

            </div>

            <div class="form-group">

                <label for="password">
                    Password
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    maxlength="72"
                    required
                >

            </div>

            <button
                type="submit"
                class="btn-primary btn-full"
            >
                Login
            </button>

        </form>

        <div class="auth-footer">
            <a href="reset.php">Forgot password?</a><br>

            Don't have an account?

            <a href="register.php">
                Create Account
            </a>

        </div>

    </div>

</div>
</main>

</body>
</html>
