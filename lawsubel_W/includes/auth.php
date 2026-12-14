<?php
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/includes/functions.php';

function startSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => isHttpsRequest(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        if (PHP_VERSION_ID >= 70300) {
            ini_set('session.use_strict_mode', '1');
        }
        session_start();
    }
}

function isLoggedIn(): bool {
    startSecureSession();
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_username']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        redirect(BASE_URL . '/admin/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
}

function loginAdmin(array $admin): void {
    startSecureSession();
    session_regenerate_id(true);
    $_SESSION['admin_id']       = $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    $_SESSION['admin_name']     = $admin['full_name'];
    $_SESSION['login_time']     = time();
    $_SESSION['must_change_password'] = (int)($admin['must_change_password'] ?? 0);
}

function logoutAdmin(): void {
    startSecureSession();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function isLoginThrottled(string $ip): bool {
    try {
        $window = date('Y-m-d H:i:s', time() - LOGIN_LOCKOUT_MINUTES * 60);
        $stmt = db()->prepare(
            "SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at > ?"
        );
        $stmt->execute([$ip, $window]);
        return (int)$stmt->fetchColumn() >= LOGIN_MAX_ATTEMPTS;
    } catch (Throwable $e) {
        error_log('Login throttle check failed: ' . $e->getMessage());
        return false;
    }
}

function recordLoginAttempt(string $ip): void {
    try {
        $stmt = db()->prepare("INSERT INTO login_attempts (ip_address) VALUES (?)");
        $stmt->execute([$ip]);
        $old = date('Y-m-d H:i:s', time() - 86400);
        db()->prepare("DELETE FROM login_attempts WHERE attempted_at < ?")->execute([$old]);
    } catch (Throwable $e) {
        error_log('Record login attempt failed: ' . $e->getMessage());
    }
}
