<?php
define('BASE_PATH', __DIR__);
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/csrf.php';
require_once BASE_PATH . '/includes/flash.php';
require_once BASE_PATH . '/models/ProductModel.php';
require_once BASE_PATH . '/models/CategoryModel.php';

startSecureSession();

$slug          = sanitizeString($_GET['slug'] ?? '', 220);
$productModel  = new ProductModel();
$categoryModel = new CategoryModel();
$product       = $slug ? $productModel->getBySlug($slug) : false;

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product Not Found';
    $currentPage = 'products';
    $isNotFound = true;
    require_once BASE_PATH . '/templates/header.php';
    echo '<main id="main-content"><section class="not-found-section"><div class="container"><p class="error-code">404</p><h1>Product Not Found</h1><p>The product you are looking for does not exist or has been removed.</p><div class="not-found-links"><a href="' . e(appUrl('products.php')) . '" class="btn btn--primary">Browse Products</a><a href="' . e(appUrl('')) . '" class="btn btn--secondary">Go Home</a></div></div></section></main>';
    require_once BASE_PATH . '/templates/footer.php';
    exit;
}

$additionalImages = $productModel->getImages($product['id']);
$relatedProducts  = !empty($product['category_id']) ? $productModel->getRelated($product['id'], $product['category_id'], 4) : [];

/* Work out whether this product belongs to the provisions store. */
$productCategory = !empty($product['category_id']) ? $categoryModel->getById((int)$product['category_id']) : null;
$parentCategory  = ($productCategory && !empty($productCategory['parent_id']))
    ? $categoryModel->getById((int)$productCategory['parent_id'])
    : null;
$isStoreProduct  = ($product['category_slug'] ?? '') === 'provisions-beverages'
    || ($parentCategory && $parentCategory['slug'] === 'provisions-beverages');
$storeParent     = $isStoreProduct
    ? (($productCategory && $productCategory['slug'] === 'provisions-beverages') ? $productCategory : $parentCategory)
    : null;

$waMessage       = 'Hello, I found Lawsubel Enterprise on your website. I would like to inquire about ' . $product['name'] . '. Please share more details.';
$pageTitle       = $product['name'];
$metaDescription = $product['short_description'] ?: mb_substr(strip_tags($product['description'] ?? ''), 0, 160);
$currentPage     = 'products';
$canonicalUrl    = baseAbsoluteUrl('product-detail.php?slug=' . rawurlencode($product['slug']));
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
                <?php if ($isStoreProduct): ?>
                <div class="breadcrumb__item"><a href="<?php echo appUrl('provisions.php'); ?>" class="breadcrumb__link">Provisions Store</a></div>
                <?php else: ?>
                <div class="breadcrumb__item"><a href="<?php echo appUrl('products.php'); ?>" class="breadcrumb__link">Products</a></div>
                <?php endif; ?>
                <?php if (!empty($product['category_name'])): ?>
                <span class="breadcrumb__separator" aria-hidden="true">›</span>
                <div class="breadcrumb__item">
                    <a href="<?php echo $isStoreProduct
                        ? e(appUrl('provisions.php?category=' . rawurlencode((string)$product['category_slug'])))
                        : e(appUrl('products.php?category=' . rawurlencode((string)$product['category_slug']))); ?>" class="breadcrumb__link"><?php echo e($product['category_name']); ?></a>
                </div>
                <?php endif; ?>
                <span class="breadcrumb__separator" aria-hidden="true">›</span>
                <div class="breadcrumb__item"><?php echo e($product['name']); ?></div>
            </nav>
            <h1 class="page-banner__title"><?php echo e($product['name']); ?></h1>
        </div>
    </div>
</div>

<section class="section product-detail" aria-label="Product details">
    <div class="container">
        <div class="product-detail__layout">

            <!-- Image Gallery -->
            <div class="animate-on-scroll">
                <div class="product-detail__image-main">
                    <img src="<?php echo e(uploadUrl($product['image_path'])); ?>"
                         alt="<?php echo e($product['name']); ?>"
                         id="main-product-image"
                         loading="eager">
                </div>
                <?php if (!empty($additionalImages)): ?>
                <div style="display:flex; gap:0.5rem; margin-top:0.75rem; flex-wrap:wrap;">
                    <?php foreach ($additionalImages as $img): ?>
                    <div style="width:72px; height:72px; border-radius:var(--radius-md); overflow:hidden; border:2px solid var(--color-gray-200); cursor:pointer; flex-shrink:0;"
                         onclick="document.getElementById('main-product-image').src='<?php echo e(uploadUrl($img['image_path'])); ?>'">
                        <img src="<?php echo e(uploadUrl($img['image_path'])); ?>"
                             alt="<?php echo e($img['alt_text'] ?: $product['name']); ?>"
                             style="width:100%; height:100%; object-fit:cover;"
                             loading="lazy">
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Product Info -->
            <div class="product-detail__info animate-on-scroll">
                <?php if (!empty($product['category_name'])): ?>
                <div class="product-detail__category">
                    <a href="<?php echo appUrl('products.php'); ?>?category=<?php echo e($product['category_slug']); ?>"><?php echo e($product['category_name']); ?></a>
                </div>
                <?php endif; ?>

                <h1 class="product-detail__title"><?php echo e($product['name']); ?></h1>

                <div class="product-detail__price">
                    <?php echo e(formatPrice(productPriceValue($product), $product['currency'])); ?>
                    <?php if (productPriceWas($product) !== null): ?>
                    <span style="font-size:0.9rem; color:var(--color-text-light); font-weight:400; text-decoration:line-through; margin-left:0.5rem;">
                        <?php echo e(formatPrice(productPriceWas($product), $product['currency'])); ?>
                    </span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($product['unit'])): ?>
                <p class="product-detail__unit"><i class="fas fa-box" aria-hidden="true"></i> Sold as: <strong><?php echo e($product['unit']); ?></strong></p>
                <?php endif; ?>

                <div class="product-detail__availability">
                    <?php if ($product['availability'] === 'in_stock'): ?>
                    <span class="badge badge--green"><i class="fas fa-check" aria-hidden="true"></i> In Stock</span>
                    <?php elseif ($product['availability'] === 'out_of_stock'): ?>
                    <span class="badge badge--red">Out of Stock</span>
                    <?php else: ?>
                    <span class="badge badge--orange">Available on Order</span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($product['short_description'])): ?>
                <p style="font-size:1rem; color:var(--color-text-light); font-weight:500; margin-bottom:1.5rem; line-height:1.7;">
                    <?php echo e($product['short_description']); ?>
                </p>
                <?php endif; ?>

                <?php if (!empty($product['description'])): ?>
                <div class="product-detail__description">
                    <?php echo nl2br(e($product['description'])); ?>
                </div>
                <?php endif; ?>

                <div class="product-detail__actions">
                    <?php $waLink = whatsappLink($waMessage); if ($waLink !== '#'): ?>
                    <a href="<?php echo e($waLink); ?>"
                       class="btn btn--whatsapp btn--lg"
                       target="_blank" rel="noopener noreferrer">
                        <i class="fab fa-whatsapp" aria-hidden="true"></i> Ask on WhatsApp
                    </a>
                    <?php endif; ?>
                    <?php $phone = setting('business_phone'); if ($phone): ?>
                    <a href="tel:<?php echo e(preg_replace('/\s/', '', $phone)); ?>" class="btn btn--secondary btn--lg">
                        <i class="fas fa-phone" aria-hidden="true"></i> Call Us
                    </a>
                    <?php endif; ?>
                    <?php $email = setting('business_email'); if ($email): ?>
                    <a href="mailto:<?php echo e($email); ?>?subject=<?php echo rawurlencode('Inquiry: ' . $product['name']); ?>" class="btn btn--light btn--lg">
                        <i class="fas fa-envelope" aria-hidden="true"></i> Email Us
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Related Products -->
<?php if (!empty($relatedProducts)): ?>
<section class="related-section" aria-label="Related products">
    <div class="container">
        <div class="section-header animate-on-scroll">
            <h2 class="section-header__title">Related Products</h2>
        </div>
        <div class="products-grid">
            <?php foreach ($relatedProducts as $rel): ?>
            <article class="product-card animate-on-scroll">
                <div class="product-card__image">
                    <img src="<?php echo e(uploadUrl($rel['image_path'])); ?>"
                         alt="<?php echo e($rel['name']); ?>"
                         loading="lazy">
                </div>
                <div class="product-card__body">
                    <h3 class="product-card__title"><?php echo e($rel['name']); ?></h3>
                    <div class="product-card__price">
                        <?php echo e(formatPrice(productPriceValue($rel), $rel['currency'])); ?>
                        <?php if (productPriceWas($rel) !== null): ?>
                        <span class="store-product-card__was"><?php echo e(formatPrice(productPriceWas($rel), $rel['currency'])); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($rel['unit'])): ?>
                    <div class="store-product-card__unit" style="margin-top:-0.3rem; margin-bottom:0.5rem;"><?php echo e($rel['unit']); ?></div>
                    <?php endif; ?>
                    <div class="product-card__actions">
                        <a href="<?php echo appUrl('product-detail.php'); ?>?slug=<?php echo e($rel['slug']); ?>" class="btn btn--secondary btn--sm">View Details</a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

</main>

<?php require_once BASE_PATH . '/templates/footer.php'; ?>
