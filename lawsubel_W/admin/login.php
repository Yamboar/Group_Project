<?php
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/csrf.php';
require_once BASE_PATH . '/includes/flash.php';
require_once BASE_PATH . '/models/AdminModel.php';

startSecureSession();

// Already logged in — redirect
if (isLoggedIn()) {
    redirect(BASE_URL . '/admin/');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $ip = getClientIp();

    if (isLoginThrottled($ip)) {
        $error = 'Too many failed login attempts. Please wait ' . LOGIN_LOCKOUT_MINUTES . ' minutes and try again.';
    } else {
        $username = sanitizeString($_POST['username'] ?? '', 80);
        $password = $_POST['password'] ?? '';

        $adminModel = new AdminModel();
        $admin      = $adminModel->getByUsername($username);

        if ($admin && password_verify($password, $admin['password_hash'])) {
            loginAdmin($admin);
            $adminModel->updateLastLogin($admin['id']);
            $redirectTo = sanitizeString($_GET['redirect'] ?? '', 300);
            $safeRedirect = (str_starts_with($redirectTo, '/admin/') && !str_contains($redirectTo, '..'))
                ? $redirectTo
                : BASE_URL . '/admin/';
            redirect($safeRedirect);
        } else {
            recordLoginAttempt($ip);
            $error = 'Invalid username or password. Please try again.';
        }
    }
}

$loggedOut = isset($_GET['logged_out']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Lawsubel CMS</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/admin.css">
    <style>body { background: none; }</style>
</head>
<body class="admin-login-body">

<div class="login-card" role="main">
    <div class="login-card__logo">
        <img src="<?php echo BASE_URL; ?>/assets/images/logo.svg" alt="Lawsubel Enterprise" width="165" height="44" style="margin:0 auto;">
        <h1 class="login-card__title" style="margin-top:1rem;">Admin Login</h1>
        <p class="login-card__sub">Sign in to manage your website</p>
    </div>

    <?php if ($loggedOut): ?>
    <div class="alert alert--info" role="status">
        <i class="fas fa-info-circle" aria-hidden="true"></i>
        You have been logged out successfully.
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert alert--error" role="alert">
        <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
        <?php echo e($error); ?>
    </div>
    <?php endif; ?>

    <form method="POST"
          action="<?php echo BASE_URL; ?>/admin/login.php<?php echo isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : ''; ?>"
          class="login-form"
          novalidate>
        <?php echo csrfField(); ?>

        <div class="form-group">
            <label for="username" class="form-label">Username</label>
            <input type="text"
                   id="username"
                   name="username"
                   class="form-control"
                   required
                   autofocus
                   autocomplete="username"
                   maxlength="80"
                   placeholder="Enter your username">
        </div>

        <div class="form-group">
            <label for="password" class="form-label">Password</label>
            <input type="password"
                   id="password"
                   name="password"
                   class="form-control"
                   required
                   autocomplete="current-password"
                   placeholder="Enter your password">
        </div>

        <button type="submit" class="btn btn--primary btn--full btn--lg" style="margin-top:0.5rem;">
            <i class="fas fa-sign-in-alt" aria-hidden="true"></i> Sign In
        </button>
    </form>
</div>

<a href="<?php echo BASE_URL; ?>/" class="login-back">&larr; Back to website</a>

</body>
</html>
