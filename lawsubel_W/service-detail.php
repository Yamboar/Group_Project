<?php
define('BASE_PATH', __DIR__);
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/csrf.php';
require_once BASE_PATH . '/includes/flash.php';
require_once BASE_PATH . '/models/ServiceModel.php';

startSecureSession();

$slug         = sanitizeString($_GET['slug'] ?? '', 220);
$serviceModel = new ServiceModel();
$service      = $slug ? $serviceModel->getBySlug($slug) : false;

if (!$service) {
    http_response_code(404);
    $pageTitle       = 'Service Not Found';
    $metaDescription = 'The requested service was not found.';
    $currentPage     = 'services';
    $isNotFound      = true;
    require_once BASE_PATH . '/templates/header.php';
    echo '<main id="main-content"><section class="not-found-section"><div class="container"><p class="error-code">404</p><h1>Service Not Found</h1><p>The service you are looking for does not exist or has been removed.</p><div class="not-found-links"><a href="' . e(appUrl('services.php')) . '" class="btn btn--primary">View All Services</a><a href="' . e(appUrl('')) . '" class="btn btn--secondary">Go Home</a></div></div></section></main>';
    require_once BASE_PATH . '/templates/footer.php';
    exit;
}

$otherServices  = array_filter($serviceModel->getAll(true), fn($s) => $s['id'] !== $service['id']);
$waMessage      = 'Hello, I found Lawsubel Enterprise on your website and I would like to inquire about your ' . $service['name'] . ' service. Please assist me.';
$pageTitle       = $service['name'];
$metaDescription = $service['short_description'] ?: mb_substr(strip_tags($service['description'] ?? ''), 0, 160);
$currentPage     = 'services';
$canonicalUrl    = baseAbsoluteUrl('service-detail.php?slug=' . rawurlencode($service['slug']));
$pageUrl         = $canonicalUrl;

require_once BASE_PATH . '/templates/header.php';
?>

<main id="main-content">

<div class="page-banner">
    <div class="container">
        <div class="page-banner__content">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <div class="breadcrumb__item"><a href="<?php echo appUrl(''); ?>" class="breadcrumb__link">Home</a></div>
                <span class="breadcrumb__separator" aria-hidden="true">›</span>
                <div class="breadcrumb__item"><a href="<?php echo appUrl('services.php'); ?>" class="breadcrumb__link">Services</a></div>
                <span class="breadcrumb__separator" aria-hidden="true">›</span>
                <div class="breadcrumb__item"><?php echo e($service['name']); ?></div>
            </nav>
            <h1 class="page-banner__title"><?php echo e($service['name']); ?></h1>
        </div>
    </div>
</div>

<section class="section" aria-label="Service details">
    <div class="container">
        <div style="display:grid; grid-template-columns:1fr; gap:2.5rem; max-width:960px; margin-inline:auto;">
            <style>@media(min-width:768px){.svc-detail-grid{grid-template-columns:1fr 1fr !important;}}</style>
            <div class="svc-detail-grid" style="display:grid; grid-template-columns:1fr; gap:2.5rem;">

                <!-- Image or Icon -->
                <div class="animate-on-scroll">
                    <?php if (!empty($service['image_path'])): ?>
                    <img src="<?php echo e(uploadUrl($service['image_path'])); ?>"
                         alt="<?php echo e($service['name']); ?>"
                         style="width:100%; border-radius:var(--radius-lg); border:1px solid var(--color-gray-200);"
                         loading="lazy">
                    <?php else: ?>
                    <div style="aspect-ratio:4/3; background:var(--color-primary-light); border-radius:var(--radius-lg); display:flex; flex-direction:column; align-items:center; justify-content:center; gap:1rem;">
                        <i class="<?php echo e($service['icon_class'] ?: 'fas fa-tools'); ?>" style="font-size:5rem; color:var(--color-primary);" aria-hidden="true"></i>
                        <span style="font-weight:600; color:var(--color-primary); font-size:1.1rem;"><?php echo e($service['name']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Details -->
                <div class="animate-on-scroll">
                    <?php if (!empty($service['price_info'])): ?>
                    <div style="margin-bottom:1rem;">
                        <span class="badge badge--green" style="font-size:0.9rem; padding:0.4rem 1rem;"><?php echo e($service['price_info']); ?></span>
                    </div>
                    <?php endif; ?>

                    <h2 style="margin-bottom:1rem;"><?php echo e($service['name']); ?></h2>

                    <?php if (!empty($service['short_description'])): ?>
                    <p style="font-size:1.05rem; color:var(--color-text-light); font-weight:500; margin-bottom:1.5rem;">
                        <?php echo e($service['short_description']); ?>
                    </p>
                    <?php endif; ?>

                    <?php if (!empty($service['description'])): ?>
                    <div style="color:var(--color-text-light); line-height:1.8; font-size:0.95rem; margin-bottom:2rem;">
                        <?php echo nl2br(e($service['description'])); ?>
                    </div>
                    <?php endif; ?>

                    <!-- CTA Buttons -->
                    <div style="display:flex; gap:0.75rem; flex-wrap:wrap;">
                        <?php $waLink = whatsappLink($waMessage); if ($waLink !== '#'): ?>
                        <a href="<?php echo e($waLink); ?>"
                           class="btn btn--whatsapp btn--lg"
                           target="_blank" rel="noopener noreferrer">
                            <i class="fab fa-whatsapp" aria-hidden="true"></i>
                            <?php echo e($service['cta_text'] ?: 'Request This Service'); ?>
                        </a>
                        <?php endif; ?>
                        <?php $phone = setting('business_phone'); if ($phone): ?>
                        <a href="tel:<?php echo e(preg_replace('/\s/', '', $phone)); ?>" class="btn btn--secondary btn--lg">
                            <i class="fas fa-phone" aria-hidden="true"></i> Call Us
                        </a>
                        <?php endif; ?>
                        <a href="<?php echo appUrl('contact.php'); ?>" class="btn btn--light btn--lg">
                            <i class="fas fa-envelope" aria-hidden="true"></i> Send Message
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Other Services -->
<?php if (!empty($otherServices)): ?>
<section class="section section--alt" aria-label="Other services">
    <div class="container">
        <div class="section-header animate-on-scroll">
            <h2 class="section-header__title">Other Services</h2>
        </div>
        <div class="services-grid">
            <?php foreach (array_slice(array_values($otherServices), 0, 3) as $other): ?>
            <div class="service-card animate-on-scroll">
                <div class="service-card__body">
                    <div class="service-card__icon">
                        <i class="<?php echo e($other['icon_class'] ?: 'fas fa-cog'); ?>" aria-hidden="true"></i>
                    </div>
                    <h3 class="service-card__title"><?php echo e($other['name']); ?></h3>
                    <p class="service-card__desc"><?php echo e($other['short_description']); ?></p>
                    <a href="<?php echo appUrl('service-detail.php'); ?>?slug=<?php echo e($other['slug']); ?>" class="service-card__link">
                        Learn More <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

</main>

<?php require_once BASE_PATH . '/templates/footer.php'; ?>
