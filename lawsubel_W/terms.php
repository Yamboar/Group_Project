<?php
define('BASE_PATH', __DIR__);
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/csrf.php';
require_once BASE_PATH . '/includes/flash.php';

startSecureSession();

$siteName        = setting('site_name', 'Lawsubel Enterprise');
$businessEmail   = setting('business_email', '');
$pageTitle       = 'Terms & Conditions';
$metaDescription = 'Terms and conditions for using the ' . $siteName . ' website and services.';
$currentPage     = '';

require_once BASE_PATH . '/templates/header.php';
?>

<main id="main-content">

<div class="page-banner">
    <div class="container">
        <div class="page-banner__content">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <div class="breadcrumb__item"><a href="<?php echo appUrl(''); ?>" class="breadcrumb__link">Home</a></div>
                <span class="breadcrumb__separator" aria-hidden="true">›</span>
                <div class="breadcrumb__item">Terms &amp; Conditions</div>
            </nav>
            <h1 class="page-banner__title">Terms &amp; Conditions</h1>
        </div>
    </div>
</div>

<section class="section" aria-label="Terms and conditions">
    <div class="container">
        <div class="prose">
            <p style="color:var(--color-text-light); font-style:italic; margin-bottom:2rem;">
                Last updated: <?php echo date('F Y'); ?>
            </p>

            <h2>1. Acceptance of Terms</h2>
            <p>
                By accessing and using the <?php echo e($siteName); ?> website (&ldquo;the Website&rdquo;), you accept and agree to be bound by these Terms and Conditions. If you do not agree to these terms, please do not use this Website.
            </p>

            <h2>2. About <?php echo e($siteName); ?></h2>
            <p>
                <?php echo e($siteName); ?> is a business based in Sampa, Bono Region, Ghana. We provide borehole drilling services, borehole equipment supply, pump installation, polytank stand construction, and the sale of provisions and beverages. This Website provides information about our services and products and allows visitors to contact us.
            </p>

            <h2>3. Use of This Website</h2>
            <p>You agree to use this Website only for lawful purposes and in a manner that does not infringe the rights of others. You must not:</p>
            <ul>
                <li>Use the Website in any way that violates applicable laws or regulations in Ghana or your jurisdiction.</li>
                <li>Transmit any unsolicited or unauthorised advertising or promotional material (spam).</li>
                <li>Attempt to gain unauthorized access to any part of the Website or its related systems.</li>
                <li>Use the Website to distribute harmful, offensive, or illegal content.</li>
            </ul>

            <h2>4. Information Accuracy and Pricing</h2>
            <p>
                We make every effort to ensure the information on this Website is accurate and up to date. However, we do not warrant the completeness or accuracy of any information provided.
            </p>
            <p>
                <strong>Prices are subject to change without notice.</strong> Product and service prices displayed on this Website (if any) are indicative only and may not reflect current pricing. Please contact us directly for current, confirmed pricing before making any purchasing decisions.
            </p>
            <p>
                Product availability, service schedules, and other operational details may also change. Always confirm details directly with us before proceeding.
            </p>

            <h2>5. No Online Ordering</h2>
            <p>
                This Website does not currently support online ordering, payment processing, or e-commerce transactions. All purchases and service agreements are made directly with <?php echo e($siteName); ?> through phone, WhatsApp, email, or in-person communication. We are not responsible for any misunderstanding arising from information displayed on this Website without prior confirmation from us.
            </p>

            <h2>6. Intellectual Property</h2>
            <p>
                The content on this Website, including text, images, logos, and graphics, is the property of <?php echo e($siteName); ?> and is protected by applicable copyright and intellectual property laws. You may not reproduce, distribute, or use any content from this Website without our prior written consent.
            </p>

            <h2>7. Third-Party Links</h2>
            <p>
                This Website may contain links to third-party websites (such as WhatsApp). These links are provided for convenience only. We do not endorse or take responsibility for the content or practices of any third-party websites. Your use of such websites is at your own risk.
            </p>

            <h2>8. Limitation of Liability</h2>
            <p>
                To the fullest extent permitted by law, <?php echo e($siteName); ?> shall not be liable for any direct, indirect, incidental, or consequential loss or damage arising from your use of this Website or reliance on any information provided herein.
            </p>

            <h2>9. Governing Law</h2>
            <p>
                These Terms and Conditions are governed by and construed in accordance with the laws of the Republic of Ghana. Any disputes arising in connection with these terms shall be subject to the jurisdiction of the courts of Ghana.
            </p>

            <h2>10. Changes to These Terms</h2>
            <p>
                We may update these Terms and Conditions at any time by posting revised terms on this page. Continued use of the Website after changes are posted constitutes your acceptance of the revised terms.
            </p>

            <h2>11. Contact</h2>
            <p>
                For any questions regarding these Terms and Conditions, please contact us:
            </p>
            <p>
                <strong><?php echo e($siteName); ?></strong><br>
                <?php echo e(setting('business_address', 'Sampa, Bono Region, Ghana')); ?>
                <?php if ($businessEmail): ?><br><a href="mailto:<?php echo e($businessEmail); ?>"><?php echo e($businessEmail); ?></a><?php endif; ?>
            </p>
        </div>
    </div>
</section>

</main>

<?php require_once BASE_PATH . '/templates/footer.php'; ?>
