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

$serviceModel = new ServiceModel();
$services     = $serviceModel->getAll(true);

$pageTitle       = 'Our Services';
$metaDescription = 'Professional borehole drilling, pump installation, polytank stand construction, and borehole equipment supply in Sampa and the Bono Region, Ghana.';
$currentPage     = 'services';

require_once BASE_PATH . '/templates/header.php';
?>

<main id="main-content">

<div class="page-banner">
    <div class="container">
        <div class="page-banner__content">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <div class="breadcrumb__item"><a href="<?php echo appUrl(''); ?>" class="breadcrumb__link">Home</a></div>
                <span class="breadcrumb__separator" aria-hidden="true">›</span>
                <div class="breadcrumb__item">Services</div>
            </nav>
            <h1 class="page-banner__title">Our Services</h1>
        </div>
    </div>
</div>

<section class="section" aria-label="Services overview">
    <div class="container">
        <div class="animate-on-scroll" style="max-width:700px; margin-inline:auto; text-align:center; margin-bottom:3rem;">
            <p style="color:var(--color-text-light); font-size:1.05rem; line-height:1.8;">
                Lawsubel Enterprise delivers professional borehole services across the Bono Region of Ghana and Côte d'Ivoire. Contact us for a site assessment and quotation.
            </p>
        </div>

        <?php if (!empty($services)): ?>
        <div class="services-grid">
            <?php foreach ($services as $svc): ?>
            <article class="service-card animate-on-scroll">
                <?php if (!empty($svc['image_path'])): ?>
                <div style="aspect-ratio:16/7; overflow:hidden; border-radius:var(--radius-lg) var(--radius-lg) 0 0;">
                    <img src="<?php echo e(uploadUrl($svc['image_path'])); ?>"
                         alt="<?php echo e($svc['name']); ?>"
                         style="width:100%; height:100%; object-fit:cover;"
                         loading="lazy">
                </div>
                <?php endif; ?>
                <div class="service-card__body">
                    <div class="service-card__icon">
                        <i class="<?php echo e($svc['icon_class'] ?: 'fas fa-cog'); ?>" aria-hidden="true"></i>
                    </div>
                    <h2 class="service-card__title"><?php echo e($svc['name']); ?></h2>
                    <p class="service-card__desc"><?php echo e($svc['short_description']); ?></p>
                    <?php if (!empty($svc['price_info'])): ?>
                    <span class="service-card__price"><?php echo e($svc['price_info']); ?></span>
                    <?php endif; ?>
                    <a href="<?php echo appUrl('service-detail.php'); ?>?slug=<?php echo e($svc['slug']); ?>" class="service-card__link">
                        <?php echo e($svc['cta_text'] ?: 'Learn More'); ?> <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p style="text-align:center; color:var(--color-text-light);">Services information is being updated. Please contact us directly.</p>
        <?php endif; ?>
    </div>
</section>

<!-- Equipment separator -->
<section class="section section--alt" aria-label="Borehole equipment products">
    <div class="container" style="text-align:center;">
        <div class="animate-on-scroll">
            <div style="font-size:2.5rem; color:var(--color-primary); margin-bottom:1rem;">
                <i class="fas fa-tools" aria-hidden="true"></i>
            </div>
            <h2 style="margin-bottom:0.75rem;">Need Borehole Equipment?</h2>
            <p style="color:var(--color-text-light); max-width:560px; margin-inline:auto; margin-bottom:2rem;">
                We also stock and sell a wide range of borehole pipes, pumps, casings, fittings, and accessories for purchase separately.
            </p>
            <a href="<?php echo appUrl('products.php'); ?>?category=borehole-equipment" class="btn btn--primary btn--lg">View Borehole Equipment</a>
        </div>
    </div>
</section>

<!-- Contact CTA -->
<section class="section section--green cta-section" aria-label="Request a service">
    <div class="container">
        <h2 class="cta-section__title">Request a Service</h2>
        <p class="cta-section__sub">Contact us to discuss your water needs and get a free quotation.</p>
        <div class="cta-section__actions">
            <?php $waLink = whatsappLink('Hello, I would like to request a borehole service from Lawsubel Enterprise.'); ?>
            <?php if ($waLink !== '#'): ?>
            <a href="<?php echo e($waLink); ?>" class="btn btn--whatsapp btn--lg" target="_blank" rel="noopener noreferrer">
                <i class="fab fa-whatsapp" aria-hidden="true"></i> WhatsApp Us
            </a>
            <?php endif; ?>
            <a href="<?php echo appUrl('contact.php'); ?>" class="btn btn--white btn--lg">
                <i class="fas fa-envelope" aria-hidden="true"></i> Send a Message
            </a>
        </div>
    </div>
</section>

</main>

<?php require_once BASE_PATH . '/templates/footer.php'; ?>
