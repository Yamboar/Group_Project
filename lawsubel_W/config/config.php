<?php
/**
 * Lawsubel Enterprise — Application Configuration
 */

// ── Paths ─────────────────────────────────────────────────────────────────────
if (!defined('BASE_PATH')) define('BASE_PATH', dirname(__DIR__));

// ── Load local overrides FIRST so they win over defaults ─────────────────────
$localConfig = __DIR__ . '/config.local.php';
if (file_exists($localConfig)) {
    require_once $localConfig;
}

// ── Environment ───────────────────────────────────────────────────────────────
if (!defined('APP_ENV')) define('APP_ENV', 'production');

// ── Defaults (only applied if NOT already defined by local config) ────────────
if (!defined('APP_DEBUG'))    define('APP_DEBUG', APP_ENV === 'development');
if (!defined('APP_BASE_URL')) define('APP_BASE_URL', getenv('APP_BASE_URL') ?: '');
if (!defined('BASE_URL'))     define('BASE_URL', rtrim(defined('APP_BASE_URL') ? APP_BASE_URL : '', '/'));

// ── Database ──────────────────────────────────────────────────────────────────
if (!defined('DB_HOST'))    define('DB_HOST',    getenv('DB_HOST')    ?: 'localhost');
if (!defined('DB_PORT'))    define('DB_PORT',    getenv('DB_PORT')    ?: '3306');
if (!defined('DB_NAME'))    define('DB_NAME',    getenv('DB_NAME')    ?: 'lawsubel_db');
if (!defined('DB_USER'))    define('DB_USER',    getenv('DB_USER')    ?: 'root');
if (!defined('DB_PASS'))    define('DB_PASS',    getenv('DB_PASS')    ?: '');
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');

// ── Session ───────────────────────────────────────────────────────────────────
if (!defined('SESSION_NAME'))     define('SESSION_NAME',     'lawsubel_sess');
if (!defined('SESSION_LIFETIME')) define('SESSION_LIFETIME', 3600);

// ── Security ──────────────────────────────────────────────────────────────────
// Set to true only when the site is behind a trusted reverse proxy / load balancer.
if (!defined('TRUST_PROXY'))          define('TRUST_PROXY',          false);
if (!defined('CSRF_TOKEN_LENGTH'))    define('CSRF_TOKEN_LENGTH',    32);
if (!defined('LOGIN_MAX_ATTEMPTS'))   define('LOGIN_MAX_ATTEMPTS',   5);
if (!defined('LOGIN_LOCKOUT_MINUTES'))define('LOGIN_LOCKOUT_MINUTES',15);
if (!defined('BCRYPT_COST'))          define('BCRYPT_COST',          12);

// ── Uploads ───────────────────────────────────────────────────────────────────
if (!defined('UPLOAD_PATH'))               define('UPLOAD_PATH', BASE_PATH . '/uploads');
if (!defined('UPLOAD_MAX_SIZE'))           define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024);
if (!defined('ALLOWED_IMAGE_TYPES'))       define('ALLOWED_IMAGE_TYPES', ['image/jpeg','image/png','image/webp','image/gif']);
if (!defined('ALLOWED_IMAGE_EXTENSIONS')) define('ALLOWED_IMAGE_EXTENSIONS', ['jpg','jpeg','png','webp','gif']);

// ── Pagination ────────────────────────────────────────────────────────────────
if (!defined('PRODUCTS_PER_PAGE'))    define('PRODUCTS_PER_PAGE',    12);
if (!defined('ADMIN_ITEMS_PER_PAGE')) define('ADMIN_ITEMS_PER_PAGE', 20);
