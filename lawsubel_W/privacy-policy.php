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
$pageTitle       = 'Privacy Policy';
$metaDescription = 'Privacy Policy for ' . $siteName . ' — how we collect, use, and protect your information.';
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
                <div class="breadcrumb__item">Privacy Policy</div>
            </nav>
            <h1 class="page-banner__title">Privacy Policy</h1>
        </div>
    </div>
</div>

<section class="section" aria-label="Privacy policy">
    <div class="container">
        <div class="prose">
            <p style="color:var(--color-text-light); font-style:italic; margin-bottom:2rem;">
                Last updated: <?php echo date('F Y'); ?>
            </p>

            <h2>1. Introduction</h2>
            <p>
                <?php echo e($siteName); ?> (&ldquo;we&rdquo;, &ldquo;us&rdquo;, or &ldquo;our&rdquo;) is committed to protecting your privacy. This Privacy Policy explains how we collect, use, and safeguard information when you visit our website or contact us. By using our website, you agree to the terms of this policy.
            </p>

            <h2>2. Information We Collect</h2>
            <p>We collect information in the following ways:</p>
            <ul>
                <li><strong>Contact form submissions:</strong> When you use our contact form, we collect your name, phone number, email address, and the content of your message.</li>
                <li><strong>Automatic data:</strong> Our server may log your IP address, browser type, and pages visited as part of standard web server logging. This data is used only for security and troubleshooting purposes.</li>
                <li><strong>WhatsApp communications:</strong> If you contact us via WhatsApp, your messages are processed through WhatsApp's platform and are subject to WhatsApp's Privacy Policy. We retain copies of such communications for business purposes.</li>
            </ul>

            <h2>3. How We Use Your Information</h2>
            <p>We use the information we collect to:</p>
            <ul>
                <li>Respond to your inquiries and provide the services or products you request.</li>
                <li>Send you quotations, service information, or other information you have requested.</li>
                <li>Improve our website and services.</li>
                <li>Comply with any legal obligations.</li>
            </ul>
            <p>We do not sell, trade, or otherwise transfer your personal information to third parties for marketing purposes.</p>

            <h2>4. Data Storage and Security</h2>
            <p>
                Contact messages submitted through our website are stored in our secure database on our web server. We take reasonable precautions to protect your personal information from unauthorized access, use, or disclosure. However, no method of transmission over the internet or electronic storage is 100% secure.
            </p>
            <p>
                We retain contact messages for a reasonable period to allow us to respond and follow up on your inquiry. You may request deletion of your data by contacting us.
            </p>

            <h2>5. Third-Party Services</h2>
            <p>Our website may link to or use the following third-party services:</p>
            <ul>
                <li><strong>WhatsApp (Meta):</strong> Our website contains links that open WhatsApp chats. Communications via WhatsApp are governed by WhatsApp's Privacy Policy.</li>
                <li><strong>Google Fonts:</strong> We use Google Fonts to display typography on this website. Google may collect limited data related to font requests. See Google's Privacy Policy for details.</li>
                <li><strong>Font Awesome:</strong> We use Font Awesome CDN for icons. This may involve requests to their CDN servers.</li>
            </ul>

            <h2>6. Cookies</h2>
            <p>
                Our website uses a session cookie to maintain your browsing session and to protect form submissions (CSRF protection). This cookie is essential for the proper functioning of the website and does not track you across other websites. No advertising or tracking cookies are used.
            </p>

            <h2>7. Your Rights</h2>
            <p>You have the right to:</p>
            <ul>
                <li>Request access to the personal data we hold about you.</li>
                <li>Request correction of inaccurate data.</li>
                <li>Request deletion of your data.</li>
                <li>Withdraw consent to our use of your data at any time (this will not affect processing that has already taken place).</li>
            </ul>
            <p>To exercise any of these rights, please contact us using the details below.</p>

            <h2>8. Children's Privacy</h2>
            <p>
                Our website is not directed at children under 13 years of age. We do not knowingly collect personal information from children.
            </p>

            <h2>9. Changes to This Policy</h2>
            <p>
                We may update this Privacy Policy from time to time. Changes will be posted on this page with an updated date. We encourage you to review this page periodically.
            </p>

            <h2>10. Contact Us</h2>
            <p>
                If you have any questions about this Privacy Policy or wish to exercise your data rights, please contact us:
            </p>
            <p>
                <strong><?php echo e($siteName); ?></strong><br>
                <?php echo e(setting('business_address', 'Sampa, Bono Region, Ghana')); ?>
                <?php if ($businessEmail): ?><br><a href="mailto:<?php echo e($businessEmail); ?>"><?php echo e($businessEmail); ?></a><?php endif; ?>
                <?php $phone = setting('business_phone'); if ($phone): ?><br><a href="tel:<?php echo e(preg_replace('/\s/', '', $phone)); ?>"><?php echo e($phone); ?></a><?php endif; ?>
            </p>
        </div>
    </div>
</section>

</main>

<?php require_once BASE_PATH . '/templates/footer.php'; ?>
