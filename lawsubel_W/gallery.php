<?php
define('BASE_PATH', __DIR__);
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/csrf.php';
require_once BASE_PATH . '/includes/flash.php';
require_once BASE_PATH . '/models/GalleryModel.php';

startSecureSession();

$galleryModel    = new GalleryModel();
$categoryFilter  = sanitizeString($_GET['category'] ?? '', 80);
$currentPageNum  = max(1, (int)($_GET['page'] ?? 1));
$perPage         = 12;

$allCategories   = $galleryModel->getCategories();

if ($categoryFilter) {
    $allItems = $galleryModel->getByCategory($categoryFilter, true);
    $total    = count($allItems);
    $pager    = paginate($total, $perPage, $currentPageNum);
    $items    = array_slice($allItems, $pager['offset'], $perPage);
} else {
    $total    = $galleryModel->count(true);
    $pager    = paginate($total, $perPage, $currentPageNum);
    $items    = $galleryModel->getAll(true, $perPage, $pager['offset']);
}

$baseUrl         = appUrl('gallery.php') . ($categoryFilter ? '?category=' . urlencode($categoryFilter) : '');
$pageTitle       = 'Gallery';
$metaDescription = 'View our gallery of borehole drilling projects, installations, and completed work by Lawsubel Enterprise in the Bono Region, Ghana.';
$currentPage     = 'gallery';

require_once BASE_PATH . '/templates/header.php';
?>

<main id="main-content">

<div class="page-banner">
    <div class="container">
        <div class="page-banner__content">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <div class="breadcrumb__item"><a href="<?php echo appUrl(''); ?>" class="breadcrumb__link">Home</a></div>
                <span class="breadcrumb__separator" aria-hidden="true">›</span>
                <div class="breadcrumb__item">Gallery</div>
            </nav>
            <h1 class="page-banner__title">Our Gallery</h1>
        </div>
    </div>
</div>

<section class="section" aria-label="Gallery">
    <div class="container">

        <div style="text-align:center; margin-bottom:2.5rem;" class="animate-on-scroll">
            <p style="color:var(--color-text-light); max-width:600px; margin-inline:auto;">
                A visual record of our borehole drilling projects, installations, and deliveries across the Bono Region and beyond.
            </p>
        </div>

        <!-- Category filter -->
        <?php if (!empty($allCategories)): ?>
        <nav class="category-tabs" aria-label="Filter gallery by category">
            <a href="<?php echo appUrl('gallery.php'); ?>" class="category-tab<?php echo !$categoryFilter ? ' category-tab--active' : ''; ?>">All</a>
            <?php foreach ($allCategories as $cat): ?>
            <a href="<?php echo appUrl('gallery.php'); ?>?category=<?php echo e(urlencode($cat)); ?>"
               class="category-tab<?php echo $categoryFilter === $cat ? ' category-tab--active' : ''; ?>">
                <?php echo e($cat); ?>
            </a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>

        <?php if (!empty($items)): ?>
        <div class="gallery-grid" role="list" aria-label="Gallery images">
            <?php foreach ($items as $item): ?>
            <div class="gallery-item animate-on-scroll"
                 data-lightbox="1"
                 data-src="<?php echo e(uploadUrl($item['image_path'])); ?>"
                 data-alt="<?php echo e($item['title'] ?? ''); ?>"
                 data-caption="<?php echo e(($item['title'] ?? '') . (!empty($item['caption']) ? ' — ' . mb_substr($item['caption'], 0, 100) : '')); ?>"
                 role="listitem button"
                 tabindex="0"
                 aria-label="View: <?php echo e($item['title'] ?? 'Gallery image'); ?>">
                <img src="<?php echo e(uploadUrl($item['image_path'])); ?>"
                     alt="<?php echo e($item['title'] ?? 'Gallery image'); ?>"
                     loading="lazy">
                <div class="gallery-item__overlay">
                    <?php if (!empty($item['title'])): ?>
                    <span class="gallery-item__caption"><?php echo e($item['title']); ?></span>
                    <?php endif; ?>
                </div>
                <i class="fas fa-search-plus gallery-item__icon" aria-hidden="true"></i>
            </div>
            <?php endforeach; ?>
        </div>

        <?php echo paginationLinks($pager, $baseUrl); ?>

        <?php else: ?>
        <div style="text-align:center; padding:4rem 0;">
            <i class="fas fa-images" style="font-size:3rem; color:var(--color-gray-400); margin-bottom:1rem;" aria-hidden="true"></i>
            <p style="color:var(--color-text-light);">No gallery images available yet. Check back soon!</p>
        </div>
        <?php endif; ?>

    </div>
</section>

</main>

<?php require_once BASE_PATH . '/templates/footer.php'; ?>
