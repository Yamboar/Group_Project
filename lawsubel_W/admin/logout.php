<?php
define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
startSecureSession();
logoutAdmin();
redirect(BASE_URL . '/admin/login.php?logged_out=1');
