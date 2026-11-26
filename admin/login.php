<?php
/**
 * admin/login.php — Admin login UI + authentication handler
 * Stack: Plain PHP 8 + MySQLi  |  No frameworks
 *
 * Authenticates admin users against `users` using prepared statements and
 * password_verify(), sets session variables + optional `admin_remember` cookie,
 * and redirects to dashboard.php.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If already logged in, send the admin directly to the dashboard
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

require_once __DIR__ . '/../config/db.php';

$error = '';
$remembered_username = $_COOKIE['admin_remember'] ?? '';
$remember_checked    = isset($_COOKIE['admin_remember']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember_me']);

    $remembered_username = $username;
    $remember_checked    = $remember;

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $conn->prepare('SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1');

        if ($stmt) {
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $user   = $result->fetch_assoc();
            $stmt->close();

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);

                $_SESSION['admin_id']       = (int) $user['id'];
                $_SESSION['admin_username'] = $user['username'];

                if ($remember) {
                    setcookie('admin_remember', $user['username'], [
                        'expires'  => time() + (86400 * 7),
                        'path'     => '/',
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);
                } else {
                    setcookie('admin_remember', '', [
                        'expires'  => time() - 3600,
                        'path'     => '/',
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);
                }

                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Invalid username or password.';
            }
        } else {
            $error = 'Unable to process login right now. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — Restaurant CMS</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .login-card {
            border-top: 4px solid var(--color-primary);
        }

        .login-card__brand {
            font-size: var(--text-h3);
            font-weight: 700;
            color: var(--color-primary);
            margin-bottom: var(--sp-2);
        }

        .login-card__sub {
            font-size: var(--text-small);
            color: var(--color-text-muted);
            text-align: center;
            margin-top: calc(-1 * var(--sp-4));
            margin-bottom: var(--sp-6);
        }

        .login-card__submit {
            width: 100%;
            margin-top: var(--sp-2);
        }

        .login-card__footer {
            margin-top: var(--sp-6);
            padding-top: var(--sp-5);
            border-top: 1px solid var(--color-border);
            text-align: center;
        }
    </style>
</head>
<body>

<main class="login-page" id="main-content" role="main">
    <section class="login-card" aria-labelledby="login-title">

        <div class="login-card__logo">
            <div class="login-card__brand">🍽 Restaurant CMS</div>
        </div>

        <h1 class="login-card__title" id="login-title">Admin Login</h1>
        <p class="login-card__sub">Sign in to manage categories and menu items.</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error" role="alert" aria-live="polite">
                ❌ <?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" aria-label="Admin login form">
            <div class="form-group">
                <label class="form-label" for="username">Username</label>
                <input
                    id="username"
                    class="form-control"
                    type="text"
                    name="username"
                    value="<?= htmlspecialchars((string) $remembered_username, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Enter your username"
                    maxlength="50"
                    required
                    autocomplete="username"
                    autofocus
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input
                    id="password"
                    class="form-control"
                    type="password"
                    name="password"
                    placeholder="Enter your password"
                    required
                    autocomplete="current-password"
                >
            </div>

            <div class="form-group" style="display:flex; align-items:center; gap:var(--sp-2);">
                <input
                    id="remember_me"
                    class="input-checkbox"
                    type="checkbox"
                    name="remember_me"
                    value="1"
                    <?= $remember_checked ? 'checked' : '' ?>
                >
                <label class="form-label" for="remember_me" style="margin-bottom:0; cursor:pointer; font-size:var(--text-small);">
                    Remember me
                </label>
            </div>

            <button type="submit" class="btn btn-primary login-card__submit">
                Sign In
            </button>
        </form>

        <div class="login-card__footer">
            <a href="../index.php" class="link-secondary">
                &larr; Back to Public Menu
            </a>
        </div>

    </section>
</main>

</body>
</html>
