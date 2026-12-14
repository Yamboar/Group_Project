<?php
define('BASE_PATH', __DIR__);
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/csrf.php';
require_once BASE_PATH . '/includes/flash.php';
require_once BASE_PATH . '/models/ProductModel.php';
require_once BASE_PATH . '/models/ServiceModel.php';

header('Content-Type: application/xml; charset=UTF-8');

$base          = rtrim(baseAbsoluteUrl(), '/');
$serviceModel  = new ServiceModel();
$productModel  = new ProductModel();

$services = $serviceModel->getAll(true);
$products = $productModel->getAll(['active_only' => true]);

$today = date('Y-m-d');
?>
<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <!-- Static pages -->
    <url>
        <loc><?php echo e($base); ?>/</loc>
        <changefreq>weekly</changefreq>
        <priority>1.0</priority>
        <lastmod><?php echo $today; ?></lastmod>
    </url>
    <url>
        <loc><?php echo e($base); ?>/about.php</loc>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
        <lastmod><?php echo $today; ?></lastmod>
    </url>
    <url>
        <loc><?php echo e($base); ?>/services.php</loc>
        <changefreq>weekly</changefreq>
        <priority>0.9</priority>
        <lastmod><?php echo $today; ?></lastmod>
    </url>
    <url>
        <loc><?php echo e($base); ?>/products.php</loc>
        <changefreq>weekly</changefreq>
        <priority>0.9</priority>
        <lastmod><?php echo $today; ?></lastmod>
    </url>
    <url>
        <loc><?php echo e($base); ?>/provisions.php</loc>
        <changefreq>weekly</changefreq>
        <priority>0.9</priority>
        <lastmod><?php echo $today; ?></lastmod>
    </url>
    <url>
        <loc><?php echo e($base); ?>/gallery.php</loc>
        <changefreq>weekly</changefreq>
        <priority>0.6</priority>
        <lastmod><?php echo $today; ?></lastmod>
    </url>
    <url>
        <loc><?php echo e($base); ?>/contact.php</loc>
        <changefreq>monthly</changefreq>
        <priority>0.8</priority>
        <lastmod><?php echo $today; ?></lastmod>
    </url>
    <url>
        <loc><?php echo e($base); ?>/faq.php</loc>
        <changefreq>monthly</changefreq>
        <priority>0.6</priority>
        <lastmod><?php echo $today; ?></lastmod>
    </url>
    <url>
        <loc><?php echo e($base); ?>/privacy-policy.php</loc>
        <changefreq>yearly</changefreq>
        <priority>0.3</priority>
    </url>
    <url>
        <loc><?php echo e($base); ?>/terms.php</loc>
        <changefreq>yearly</changefreq>
        <priority>0.3</priority>
    </url>
    <!-- Service detail pages -->
    <?php foreach ($services as $svc): ?>
    <url>
        <loc><?php echo e($base); ?>/service-detail.php?slug=<?php echo e($svc['slug']); ?></loc>
        <changefreq>monthly</changefreq>
        <priority>0.8</priority>
        <lastmod><?php echo date('Y-m-d', strtotime($svc['updated_at'])); ?></lastmod>
    </url>
    <?php endforeach; ?>
    <!-- Product detail pages -->
    <?php foreach ($products as $prod): ?>
    <url>
        <loc><?php echo e($base); ?>/product-detail.php?slug=<?php echo e($prod['slug']); ?></loc>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
        <lastmod><?php echo date('Y-m-d', strtotime($prod['updated_at'])); ?></lastmod>
    </url>
    <?php endforeach; ?>
</urlset>
