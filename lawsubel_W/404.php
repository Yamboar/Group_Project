<?php
define('BASE_PATH', __DIR__);
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/csrf.php';
require_once BASE_PATH . '/includes/flash.php';

startSecureSession();
http_response_code(404);

$pageTitle       = 'Page Not Found';
$metaDescription = 'The page you are looking for could not be found on the Lawsubel Enterprise website.';
$currentPage     = '';
$isNotFound      = true;

require_once BASE_PATH . '/templates/header.php';
?>

<main id="main-content">
<section class="not-found-section" aria-label="Page not found">
    <div class="container">
        <p class="error-code" aria-hidden="true">404</p>
        <h1>Page Not Found</h1>
        <p>Sorry, the page you are looking for doesn't exist, may have been moved, or the link may be incorrect.</p>
        <div class="not-found-links">
            <a href="<?php echo appUrl(''); ?>" class="btn btn--primary btn--lg">
                <i class="fas fa-home" aria-hidden="true"></i> Go to Homepage
            </a>
            <a href="<?php echo appUrl('services.php'); ?>" class="btn btn--secondary btn--lg">
                <i class="fas fa-tools" aria-hidden="true"></i> Our Services
            </a>
            <a href="<?php echo appUrl('products.php'); ?>" class="btn btn--secondary btn--lg">
                <i class="fas fa-box-open" aria-hidden="true"></i> Products
            </a>
            <a href="<?php echo appUrl('contact.php'); ?>" class="btn btn--light btn--lg">
                <i class="fas fa-envelope" aria-hidden="true"></i> Contact Us
            </a>
        </div>
    </div>
</section>
</main>

<?php require_once BASE_PATH . '/templates/footer.php'; ?>
