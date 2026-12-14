<?php
define('BASE_PATH', __DIR__);
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/csrf.php';
require_once BASE_PATH . '/includes/flash.php';
require_once BASE_PATH . '/models/FaqModel.php';

startSecureSession();

$faqModel    = new FaqModel();
$faqs        = $faqModel->getAll(true);

// Group by category
$grouped = [];
foreach ($faqs as $faq) {
    $cat = $faq['category'] ?: 'General';
    $grouped[$cat][] = $faq;
}

$pageTitle       = 'Frequently Asked Questions';
$metaDescription = 'Find answers to common questions about Lawsubel Enterprise borehole drilling services, provisions, pricing, and service areas.';
$currentPage     = 'faq';

require_once BASE_PATH . '/templates/header.php';
?>

<main id="main-content">

<div class="page-banner">
    <div class="container">
        <div class="page-banner__content">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <div class="breadcrumb__item"><a href="<?php echo appUrl(''); ?>" class="breadcrumb__link">Home</a></div>
                <span class="breadcrumb__separator" aria-hidden="true">›</span>
                <div class="breadcrumb__item">FAQ</div>
            </nav>
            <h1 class="page-banner__title">Frequently Asked Questions</h1>
        </div>
    </div>
</div>

<section class="section" aria-label="Frequently asked questions">
    <div class="container">
        <div class="animate-on-scroll" style="max-width:700px; margin-inline:auto; text-align:center; margin-bottom:3rem;">
            <p style="color:var(--color-text-light); font-size:1.05rem;">
                Can't find your answer here? <a href="<?php echo appUrl('contact.php'); ?>">Contact us</a> and we'll be happy to help.
            </p>
        </div>

        <?php if (!empty($grouped)): ?>
        <div class="faq-section">
            <?php foreach ($grouped as $category => $items): ?>
            <div class="faq-category animate-on-scroll" aria-label="<?php echo e($category); ?> questions">
                <h2 class="faq-category__title">
                    <i class="fas fa-tag" style="margin-right:0.5rem; font-size:0.9rem;" aria-hidden="true"></i>
                    <?php echo e($category); ?>
                </h2>
                <?php foreach ($items as $faq): ?>
                <details class="faq-item" itemscope itemtype="https://schema.org/Question">
                    <summary class="faq-item__question" itemprop="name">
                        <?php echo e($faq['question']); ?>
                        <i class="fas fa-plus faq-item__icon" aria-hidden="true"></i>
                    </summary>
                    <div class="faq-item__answer" itemprop="acceptedAnswer" itemscope itemtype="https://schema.org/Answer">
                        <div itemprop="text"><?php echo nl2br(e($faq['answer'])); ?></div>
                    </div>
                </details>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p style="text-align:center; color:var(--color-text-light);">FAQs are being updated. Please check back soon or <a href="<?php echo appUrl('contact.php'); ?>">contact us</a> directly.</p>
        <?php endif; ?>

        <!-- Contact Prompt -->
        <div style="text-align:center; margin-top:4rem; padding:2.5rem; background:var(--color-primary-light); border-radius:var(--radius-lg);" class="animate-on-scroll">
            <h3 style="margin-bottom:0.75rem;">Still have questions?</h3>
            <p style="color:var(--color-text-light); margin-bottom:1.5rem;">Our team is happy to answer any questions you have about our services or products.</p>
            <div style="display:flex; gap:1rem; justify-content:center; flex-wrap:wrap;">
                <?php $waLink = whatsappLink(); if ($waLink !== '#'): ?>
                <a href="<?php echo e($waLink); ?>" class="btn btn--whatsapp" target="_blank" rel="noopener noreferrer">
                    <i class="fab fa-whatsapp" aria-hidden="true"></i> WhatsApp Us
                </a>
                <?php endif; ?>
                <a href="<?php echo appUrl('contact.php'); ?>" class="btn btn--primary">
                    <i class="fas fa-envelope" aria-hidden="true"></i> Send a Message
                </a>
            </div>
        </div>
    </div>
</section>

</main>

<?php require_once BASE_PATH . '/templates/footer.php'; ?>
