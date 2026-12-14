<?php
define('BASE_PATH', __DIR__);
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/includes/functions.php';

header('Content-Type: text/plain; charset=UTF-8');

$sitemap = baseAbsoluteUrl('sitemap.xml');
?>
User-agent: *
Disallow: /admin/
Disallow: /config/
Disallow: /includes/
Disallow: /models/
Disallow: /database/
Disallow: /docs/

Allow: /uploads/
Allow: /assets/

Sitemap: <?php echo $sitemap; ?>
