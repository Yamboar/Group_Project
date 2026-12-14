<?php
require_once BASE_PATH . '/config/config.php';

function slugify(string $text): string {
    $text = mb_strtolower(trim($text));
    $text = preg_replace('/[^\w\s\-]/u', '', $text);
    $text = preg_replace('/[\s\-]+/', '-', $text);
    return trim($text, '-');
}

function e(mixed $value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function url(string $path = ''): string {
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

/**
 * Build a site URL that works both at a domain root and in a subfolder.
 * External, protocol-relative, anchor and scheme links are returned untouched.
 */
function appUrl(string $path = ''): string {
    $path = trim($path);
    if ($path === '' || $path === '/') return rtrim(BASE_URL, '/') . '/';
    if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, '#') || preg_match('#^(mailto|tel|data):#i', $path)) {
        return $path;
    }
    $path = ltrim($path, '/');
    // Backwards compatibility for legacy setting values without the .php suffix.
    $legacy = [
        'services' => 'services.php', 'products' => 'products.php',
        'about' => 'about.php', 'contact' => 'contact.php',
        'gallery' => 'gallery.php', 'faq' => 'faq.php',
    ];
    if (isset($legacy[$path])) $path = $legacy[$path];
    return rtrim(BASE_URL, '/') . '/' . $path;
}

function isHttpsRequest(): bool {
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') return true;
    if (defined('TRUST_PROXY') && TRUST_PROXY && !empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $proto = strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
        if ($proto === 'https') return true;
    }
    return (($_SERVER['REQUEST_SCHEME'] ?? '') === 'https');
}

/** Absolute base URL. Uses BASE_URL when configured, otherwise the current host. */
function baseAbsoluteUrl(string $path = ''): string {
    $path = ltrim($path, '/');
    if (BASE_URL !== '' && preg_match('#^https?://#i', BASE_URL)) {
        return rtrim(BASE_URL, '/') . ($path !== '' ? '/' . $path : '');
    }
    $host = preg_replace('/[^a-zA-Z0-9.\-:\[\]]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    return (isHttpsRequest() ? 'https' : 'http') . '://' . ($host ?: 'localhost') . ($path !== '' ? '/' . $path : '');
}

/** Absolute URL for the current request (optionally including the query string). */
function currentUrl(bool $withQuery = true): string {
    $uri  = (string)($_SERVER['REQUEST_URI'] ?? '/');
    $path = (string)(parse_url($uri, PHP_URL_PATH) ?: '/');
    $basePath = rtrim((string)(parse_url(BASE_URL, PHP_URL_PATH) ?: ''), '/');
    if ($basePath !== '' && str_starts_with($path, $basePath)) {
        $path = substr($path, strlen($basePath));
    }
    $absolute = baseAbsoluteUrl(ltrim($path, '/'));
    if ($withQuery && !empty($_SERVER['QUERY_STRING'])) {
        $absolute .= '?' . $_SERVER['QUERY_STRING'];
    }
    return $absolute;
}

function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

/** Active product categories for the public navigation, cached per request. */
function navCategories(): array {
    static $cache = null;
    if ($cache === null) {
        try {
            $stmt = db()->query(
                "SELECT name, slug FROM categories WHERE is_active = 1 AND parent_id IS NULL ORDER BY display_order ASC, name ASC LIMIT 4"
            );
            $cache = $stmt->fetchAll();
        } catch (Throwable $e) {
            error_log('Navigation categories load error: ' . $e->getMessage());
            $cache = [];
        }
    }
    return $cache;
}

/** Active services for the public footer, cached per request. */
function footerServices(): array {
    static $cache = null;
    if ($cache === null) {
        try {
            $stmt = db()->query(
                "SELECT name, slug FROM services WHERE is_active = 1 ORDER BY display_order ASC, name ASC LIMIT 4"
            );
            $cache = $stmt->fetchAll();
        } catch (Throwable $e) {
            error_log('Footer services load error: ' . $e->getMessage());
            $cache = [];
        }
    }
    return $cache;
}

function setting(string $key, string $default = ''): string {
    static $cache = null;
    if ($cache === null) {
        try {
            $stmt = db()->query("SELECT setting_key, setting_value FROM site_settings");
            $cache = [];
            foreach ($stmt->fetchAll() as $row) {
                $cache[$row['setting_key']] = $row['setting_value'] ?? '';
            }
        } catch (Throwable $e) {
            error_log('Settings load error: ' . $e->getMessage());
            $cache = [];
        }
    }
    return $cache[$key] ?? $default;
}

function whatsappLink(string $message = ''): string {
    $number = setting('business_whatsapp');
    if (empty($number)) return '#';
    $number = preg_replace('/\D/', '', $number);
    if (empty($message)) {
        $message = 'Hello, I found Lawsubel Enterprise through your website and would like to make an inquiry.';
    }
    return 'https://wa.me/' . $number . '?text=' . rawurlencode($message);
}

function uploadUrl(?string $path, string $placeholder = 'assets/images/placeholder-product.svg'): string {
    if ($path === null || trim($path) === '') return appUrl($placeholder);
    return appUrl('uploads/' . ltrim($path, '/'));
}

function formatPrice(?float $amount, string $currency = 'GHS'): string {
    if ($amount === null) return 'Contact for Price';
    return $currency . ' ' . number_format($amount, 2);
}

/** The price a customer actually pays: sale price when set, otherwise the regular price. */
function productPriceValue(array $product): ?float {
    $sale  = $product['sale_price'] ?? null;
    $price = $product['price'] ?? null;
    if ($sale !== null && $sale !== '' && (float)$sale > 0) return (float)$sale;
    return ($price !== null && $price !== '') ? (float)$price : null;
}

/** The original price to show struck through when a sale price is active. */
function productPriceWas(array $product): ?float {
    $sale  = $product['sale_price'] ?? null;
    $price = $product['price'] ?? null;
    if ($sale !== null && $sale !== '' && $price !== null && $price !== '') return (float)$price;
    return null;
}

/** Small helper for category icons used by the provisions storefront. */
function provisionCategoryIcon(string $slug): string {
    return match ($slug) {
        'foodstuff-groceries' => 'fas fa-basket-shopping',
        'beverages-drinks'    => 'fas fa-mug-hot',
        'wine-spirits'        => 'fas fa-wine-glass-alt',
        'household-care'      => 'fas fa-soap',
        'provisions-beverages'=> 'fas fa-store',
        default               => 'fas fa-tag',
    };
}

function sanitizeString(string $input, int $maxLength = 500): string {
    return mb_substr(trim(strip_tags($input)), 0, $maxLength);
}

function isValidEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function isValidPhone(string $phone): bool {
    return preg_match('/^[\d\s\+\-\(\)]{7,20}$/', trim($phone)) === 1;
}

function getClientIp(): string {
    // Only trust forwarding headers when the app is explicitly behind a proxy.
    if (defined('TRUST_PROXY') && TRUST_PROXY) {
        $forwarded = (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
        if ($forwarded !== '') {
            $ip = trim(explode(',', $forwarded)[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
    }
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function handleImageUpload(array $file, string $subfolder): string {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload error code: ' . $file['error']);
    }
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        throw new RuntimeException('File exceeds maximum allowed size of 5 MB.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $allowedMimeExtensions = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png'  => ['png'],
        'image/webp' => ['webp'],
        'image/gif'  => ['gif'],
    ];
    if (!isset($allowedMimeExtensions[$mime])) {
        throw new RuntimeException('Invalid file type. Only JPEG, PNG, WebP, and GIF images are allowed.');
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedMimeExtensions[$mime], true)) {
        throw new RuntimeException('The file extension does not match the image type.');
    }
    if (@getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('The uploaded file is not a valid image.');
    }
    $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destDir  = UPLOAD_PATH . '/' . $subfolder;
    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }
    $destPath = $destDir . '/' . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        throw new RuntimeException('Failed to save uploaded file.');
    }
    return $subfolder . '/' . $safeName;
}

function deleteUploadedFile(string $relativePath): void {
    if (empty($relativePath)) return;
    $full = realpath(UPLOAD_PATH . '/' . ltrim($relativePath, '/'));
    if ($full && str_starts_with($full, realpath(UPLOAD_PATH))) {
        @unlink($full);
    }
}

function paginate(int $total, int $perPage, int $currentPage): array {
    $totalPages  = max(1, (int)ceil($total / $perPage));
    $currentPage = max(1, min($currentPage, $totalPages));
    return [
        'page'        => $currentPage,
        'per_page'    => $perPage,
        'offset'      => ($currentPage - 1) * $perPage,
        'total'       => $total,
        'total_pages' => $totalPages,
    ];
}

function paginationLinks(array $pager, string $baseUrl): string {
    if ($pager['total_pages'] <= 1) return '';
    $html = '<nav class="pagination" aria-label="Page navigation"><ul class="pagination__list">';
    for ($i = 1; $i <= $pager['total_pages']; $i++) {
        $active = $i === $pager['page'] ? ' pagination__item--active' : '';
        $sep    = str_contains($baseUrl, '?') ? '&' : '?';
        $html  .= '<li class="pagination__item' . $active . '">'
               . '<a href="' . e($baseUrl . $sep . 'page=' . $i) . '" class="pagination__link">' . $i . '</a>'
               . '</li>';
    }
    $html .= '</ul></nav>';
    return $html;
}
