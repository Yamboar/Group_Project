<?php
define('BASE_PATH', __DIR__);
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/csrf.php';
require_once BASE_PATH . '/includes/flash.php';

startSecureSession();

$pageTitle       = 'About Us';
$metaDescription = 'Learn about Lawsubel Enterprise — our mission, vision, values, and commitment to borehole services and provisions in the Bono Region of Ghana.';
$currentPage     = 'about';

require_once BASE_PATH . '/templates/header.php';
?>

<main id="main-content">

<!-- ── Page Banner ─────────────────────────────────────────── -->
<div class="page-banner">
    <div class="container">
        <div class="page-banner__content">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <div class="breadcrumb__item"><a href="<?php echo appUrl(''); ?>" class="breadcrumb__link">Home</a></div>
                <span class="breadcrumb__separator" aria-hidden="true">›</span>
                <div class="breadcrumb__item">About Us</div>
            </nav>
            <h1 class="page-banner__title">About Lawsubel Enterprise</h1>
        </div>
    </div>
</div>

<!-- ── Company Introduction ────────────────────────────────── -->
<section class="section" aria-label="Company introduction">
    <div class="container">
        <div class="animate-on-scroll" style="max-width:800px; margin-inline:auto; text-align:center;">
            <div class="section-header">
                <h2 class="section-header__title">Who We Are</h2>
            </div>
            <p style="font-size:1.05rem; color:var(--color-text-light); line-height:1.8;">
                <?php echo e(setting('about_intro', 'Lawsubel Enterprise is a Sampa-based company serving households, businesses, farms, schools, churches, NGOs, and institutions across the Bono Region of Ghana and Côte d\'Ivoire.')); ?>
            </p>
        </div>
    </div>
</section>

<!-- ── Mission, Vision, Values ─────────────────────────────── -->
<section class="section section--alt" aria-label="Mission, vision, and values">
    <div class="container">
        <div class="section-header animate-on-scroll">
            <h2 class="section-header__title">Our Foundation</h2>
            <p class="section-header__subtitle">The principles that guide everything we do</p>
        </div>
        <div style="display:grid; grid-template-columns:1fr; gap:1.5rem;">
            <style>
            @media(min-width:768px){.mvv-grid{grid-template-columns:1fr 1fr 1fr !important;}}
            </style>
            <div class="mvv-grid" style="display:grid; grid-template-columns:1fr; gap:1.5rem;">
                <div class="card animate-on-scroll">
                    <div style="color:var(--color-primary); font-size:2rem; margin-bottom:1rem;">
                        <i class="fas fa-bullseye" aria-hidden="true"></i>
                    </div>
                    <h3 style="margin-bottom:0.75rem;">Our Mission</h3>
                    <p style="color:var(--color-text-light); font-size:0.95rem; line-height:1.7;">
                        <?php echo e(setting('about_mission', 'To provide reliable, affordable borehole drilling, water solutions, and quality provisions to households, businesses, and institutions across the Bono Region and beyond.')); ?>
                    </p>
                </div>
                <div class="card animate-on-scroll">
                    <div style="color:var(--color-primary); font-size:2rem; margin-bottom:1rem;">
                        <i class="fas fa-eye" aria-hidden="true"></i>
                    </div>
                    <h3 style="margin-bottom:0.75rem;">Our Vision</h3>
                    <p style="color:var(--color-text-light); font-size:0.95rem; line-height:1.7;">
                        <?php echo e(setting('about_vision', 'To be the most trusted provider of borehole services and provisions in the Bono Region, known for fair prices, quality work, and excellent customer service.')); ?>
                    </p>
                </div>
                <div class="card animate-on-scroll">
                    <div style="color:var(--color-primary); font-size:2rem; margin-bottom:1rem;">
                        <i class="fas fa-heart" aria-hidden="true"></i>
                    </div>
                    <h3 style="margin-bottom:0.75rem;">Our Values</h3>
                    <div style="color:var(--color-text-light); font-size:0.95rem; line-height:1.7;">
                        <?php
                        $values = setting('about_values', '');
                        if ($values) {
                            echo '<ul style="list-style:none; padding:0;">';
                            foreach (explode("\n", trim($values)) as $val) {
                                $val = trim($val);
                                if ($val) echo '<li style="margin-bottom:0.4rem; display:flex; gap:0.5rem; align-items:flex-start;"><i class="fas fa-check-circle" style="color:var(--color-accent); margin-top:3px; flex-shrink:0;" aria-hidden="true"></i><span>' . e($val) . '</span></li>';
                            }
                            echo '</ul>';
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── Company History ──────────────────────────────────────── -->
<section class="section" aria-label="Company history">
    <div class="container">
        <div style="max-width:760px; margin-inline:auto;" class="animate-on-scroll">
            <div class="section-header" style="text-align:left;">
                <h2 class="section-header__title" style="text-align:left;">Our Story</h2>
            </div>
            <p style="color:var(--color-text-light); font-size:1rem; line-height:1.8;">
                <?php echo e(setting('about_history', 'Lawsubel Enterprise was established to bring professional, affordable borehole and water solutions to communities across the Bono Region, alongside a convenient supply of quality household provisions.')); ?>
            </p>
        </div>
    </div>
</section>

<!-- ── Service Area ─────────────────────────────────────────── -->
<section class="section section--alt" aria-label="Service area">
    <div class="container">
        <div class="section-header animate-on-scroll">
            <h2 class="section-header__title">Our Service Area</h2>
        </div>
        <div style="max-width:700px; margin-inline:auto; text-align:center;" class="animate-on-scroll">
            <div style="font-size:3rem; color:var(--color-primary); margin-bottom:1.25rem;">
                <i class="fas fa-map-marked-alt" aria-hidden="true"></i>
            </div>
            <p style="color:var(--color-text-light); font-size:1.05rem; line-height:1.8;">
                <?php echo e(setting('service_area', 'Sampa and throughout the Bono Region of Ghana, surrounding regions, and Côte d\'Ivoire')); ?>
            </p>
            <div style="margin-top:2rem; display:flex; gap:1rem; justify-content:center; flex-wrap:wrap;">
                <div style="background:var(--color-primary-light); border-radius:var(--radius-md); padding:0.75rem 1.25rem; display:flex; align-items:center; gap:0.5rem;">
                    <i class="fas fa-flag" style="color:var(--color-primary);" aria-hidden="true"></i>
                    <span style="font-weight:600; font-size:0.9rem;">Ghana</span>
                </div>
                <div style="background:var(--color-primary-light); border-radius:var(--radius-md); padding:0.75rem 1.25rem; display:flex; align-items:center; gap:0.5rem;">
                    <i class="fas fa-flag" style="color:var(--color-primary);" aria-hidden="true"></i>
                    <span style="font-weight:600; font-size:0.9rem;">Côte d'Ivoire</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── Contact CTA ──────────────────────────────────────────── -->
<section class="section section--green cta-section" aria-label="Contact us">
    <div class="container">
        <h2 class="cta-section__title">Ready to Work With Us?</h2>
        <p class="cta-section__sub">Get in touch today and let us help you with borehole services or provisions.</p>
        <div class="cta-section__actions">
            <?php $waLink = whatsappLink(); if ($waLink !== '#'): ?>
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
