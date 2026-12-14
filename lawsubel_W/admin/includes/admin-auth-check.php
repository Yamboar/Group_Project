<?php
// Must be included at the top of every admin page
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(dirname(__DIR__)));
}
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/csrf.php';
require_once BASE_PATH . '/includes/flash.php';
startSecureSession();
requireLogin();

// Force a password change after first login / password reset.
$currentScript = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
if (!empty($_SESSION['must_change_password']) && $currentScript !== 'change-password.php') {
    redirect(BASE_URL . '/admin/change-password.php');
}
