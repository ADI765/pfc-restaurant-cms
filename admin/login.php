<?php
/**
 * admin/login.php — Admin login UI + authentication handler
 * Stack: Plain PHP 8 + MySQLi  |  No frameworks
 * ALL PHP logic preserved verbatim from original.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (isset($_SESSION['admin_id'])) { header('Location: dashboard.php'); exit; }

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';

$error               = '';
$remembered_username = $_COOKIE['admin_remember'] ?? '';
$remember_checked    = isset($_COOKIE['admin_remember']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf('admin_login')) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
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
                    setcookie('admin_remember', $user['username'], ['expires' => time() + (86400 * 7), 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
                } else {
                    setcookie('admin_remember', '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
                }
                header('Location: dashboard.php'); exit;
            } else {
                $error = 'Invalid username or password.';
            }
        } else {
            $error = 'Unable to process login right now. Please try again.';
        }
    }
    }
}

$pageTitle = 'Admin Sign In — PFC Restaurant';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require_once __DIR__ . '/../includes/head.php'; ?>
</head>
<body class="bg-canvas font-sans min-h-screen flex items-center justify-center p-4">

<div class="w-full max-w-sm">

  <!-- Back to site link -->
  <div class="text-center mb-6">
    <a href="../index.php"
       class="inline-flex items-center gap-1.5 text-sm text-on-surface-variant hover:text-primary-container transition-colors">
      <span class="material-symbols-outlined text-base">arrow_back</span>
      Back to Restaurant
    </a>
  </div>

  <!-- Login card -->
  <div class="bg-white rounded-2xl shadow-card border border-outline-variant/40 overflow-hidden">

    <!-- Top brand strip -->
    <div class="bg-primary-container px-8 pt-8 pb-6 text-center">
      <div class="w-14 h-14 rounded-full bg-white/20 flex items-center justify-center mx-auto mb-3">
        <span class="material-symbols-outlined text-on-primary-container text-3xl" style="font-variation-settings:'FILL' 1">local_fire_department</span>
      </div>
      <div class="text-xl font-extrabold text-on-primary-container">PFC Admin</div>
      <p class="text-xs text-on-primary-container/70 mt-1">Management Panel</p>
    </div>

    <!-- Form body -->
    <div class="px-8 py-7">
      <h1 class="text-lg font-extrabold text-on-surface mb-1">Sign In</h1>
      <p class="text-xs text-on-surface-variant mb-6">Manage categories, menu items, and more.</p>

      <!-- Error flash -->
      <?php if (!empty($error)): ?>
        <div class="flex items-center gap-2.5 p-3.5 rounded-xl bg-error-container border border-error/30 mb-5" role="alert" aria-live="polite">
          <span class="material-symbols-outlined text-on-error-container text-lg flex-shrink-0" style="font-variation-settings:'FILL' 1">error</span>
          <p class="text-sm font-medium text-on-error-container"><?= htmlspecialchars((string)$error, ENT_QUOTES, 'UTF-8') ?></p>
        </div>
      <?php endif; ?>

      <form method="POST" action="login.php" aria-label="Admin login form" class="space-y-4">
        <?= csrf_field('admin_login') ?>

        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="username">
            Username
          </label>
          <div class="relative">
            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-on-surface-variant text-lg pointer-events-none">person</span>
            <input id="username"
                   class="w-full pl-10 pr-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all"
                   type="text" name="username"
                   value="<?= htmlspecialchars((string)$remembered_username, ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="Enter your username"
                   maxlength="50" required autocomplete="username" autofocus>
          </div>
        </div>

        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="password">
            Password
          </label>
          <div class="relative">
            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-on-surface-variant text-lg pointer-events-none">lock</span>
            <input id="password"
                   class="w-full pl-10 pr-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all"
                   type="password" name="password"
                   placeholder="Enter your password"
                   required autocomplete="current-password">
          </div>
        </div>

        <!-- Remember me -->
        <div class="flex items-center gap-2.5">
          <input id="remember_me" type="checkbox" name="remember_me" value="1"
                 class="w-4 h-4 rounded accent-[#E50914] cursor-pointer"
                 <?= $remember_checked ? 'checked' : '' ?>>
          <label class="text-sm text-on-surface-variant cursor-pointer select-none" for="remember_me">
            Remember me for 7 days
          </label>
        </div>

        <!-- Submit -->
        <button type="submit"
                class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-primary-container text-on-primary-container font-bold text-sm hover:bg-primary transition-all shadow-md hover:-translate-y-0.5 active:translate-y-0 mt-2">
          <span class="material-symbols-outlined text-lg" style="font-variation-settings:'FILL' 1">login</span>
          Sign In
        </button>

      </form>
    </div>
  </div>

  <p class="text-center text-xs text-on-surface-variant mt-6">
    &copy; <?= date('Y') ?> PFC Restaurant Admin Panel
  </p>
</div>

</body>
</html>
