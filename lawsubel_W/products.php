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

$productModel  = new ProductModel();
$categoryModel = new CategoryModel();

$categorySlug  = sanitizeString($_GET['category'] ?? '', 130);
$search        = sanitizeString($_GET['search'] ?? '', 100);
$currentPage   = max(1, (int)($_GET['page'] ?? 1));

$selectedCategory = null;
if ($categorySlug) {
    $selectedCategory = $categoryModel->getBySlug($categorySlug);
}

$filters = ['active_only' => true];
if ($selectedCategory) {
    // Include child categories when browsing a top-level category.
    $filters['category_ids'] = $categoryModel->getTreeIds((int)$selectedCategory['id']);
}
if ($search) $filters['search'] = $search;

$total      = $productModel->count($filters);
$pager      = paginate($total, PRODUCTS_PER_PAGE, $currentPage);
$products   = $productModel->getAll($filters, PRODUCTS_PER_PAGE, $pager['offset']);
$categories = $categoryModel->getTopLevel(true);

$pageTitle       = $selectedCategory ? $selectedCategory['name'] . ' — Products' : 'Products';
$metaDescription = $selectedCategory
    ? 'Browse ' . $selectedCategory['name'] . ' products from Lawsubel Enterprise in Sampa, Ghana.'
    : 'Browse all products from Lawsubel Enterprise — borehole equipment, provisions and beverages. Sampa, Bono Region, Ghana.';
$currentPageNav  = 'products';

$baseUrl = appUrl('products.php') . '?' . http_build_query(array_filter(['category' => $categorySlug, 'search' => $search]));

require_once BASE_PATH . '/templates/header.php';
?>

<main id="main-content">

<div class="page-banner">
    <div class="container">
        <div class="page-banner__content">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <div class="breadcrumb__item"><a href="<?php echo appUrl(''); ?>" class="breadcrumb__link">Home</a></div>
                <span class="breadcrumb__separator" aria-hidden="true">›</span>
                <div class="breadcrumb__item">Products</div>
                <?php if ($selectedCategory): ?>
                <span class="breadcrumb__separator" aria-hidden="true">›</span>
                <div class="breadcrumb__item"><?php echo e($selectedCategory['name']); ?></div>
                <?php endif; ?>
            </nav>
            <h1 class="page-banner__title"><?php echo $selectedCategory ? e($selectedCategory['name']) : 'All Products'; ?></h1>
        </div>
    </div>
</div>

<section class="section" aria-label="Products">
    <div class="container">

        <!-- Search + Filter Row -->
        <div style="display:flex; flex-wrap:wrap; gap:1rem; align-items:flex-start; margin-bottom:2rem;">
            <form method="GET" action="<?php echo appUrl('products.php'); ?>" style="display:flex; gap:0.5rem; flex:1; min-width:200px;">
                <?php if ($categorySlug): ?>
                <input type="hidden" name="category" value="<?php echo e($categorySlug); ?>">
                <?php endif; ?>
                <input type="search"
                       name="search"
                       value="<?php echo e($search); ?>"
                       placeholder="Search products..."
                       class="form-control"
                       style="flex:1;">
                <button type="submit" class="btn btn--primary" aria-label="Search">
                    <i class="fas fa-search" aria-hidden="true"></i>
                </button>
            </form>
        </div>

        <!-- Category Tabs -->
        <nav class="category-tabs" aria-label="Filter by category">
            <a href="<?php echo appUrl('products.php'); ?>"
               class="category-tab<?php echo !$selectedCategory ? ' category-tab--active' : ''; ?>">
                All Products
            </a>
            <?php foreach ($categories as $cat): ?>
            <a href="<?php echo appUrl('products.php'); ?>?category=<?php echo e($cat['slug']); ?>"
               class="category-tab<?php echo ($selectedCategory && $selectedCategory['id'] === $cat['id']) ? ' category-tab--active' : ''; ?>">
                <?php echo e($cat['name']); ?>
            </a>
            <?php endforeach; ?>
        </nav>

        <!-- Description for selected category -->
        <?php if ($selectedCategory && !empty($selectedCategory['description'])): ?>
        <p style="color:var(--color-text-light); margin-bottom:1.5rem; font-size:0.95rem;">
            <?php echo e($selectedCategory['description']); ?>
        </p>
        <?php endif; ?>

        <?php if ($selectedCategory && $selectedCategory['slug'] === 'provisions-beverages'): ?>
        <div class="store-inline-cta">
            <div>
                <strong><i class="fas fa-basket-shopping" aria-hidden="true"></i> Looking for our provisions store?</strong>
                <span>Browse the dedicated store for prices, pack sizes and stock availability.</span>
            </div>
            <a href="<?php echo appUrl('provisions.php'); ?>" class="btn btn--primary btn--sm">Visit the Store</a>
        </div>
        <?php endif; ?>

        <!-- Results count -->
        <p style="color:var(--color-text-light); font-size:0.875rem; margin-bottom:1.5rem;">
            <?php echo $total; ?> product<?php echo $total !== 1 ? 's' : ''; ?> found
            <?php if ($search): ?> for &ldquo;<?php echo e($search); ?>&rdquo;<?php endif; ?>
        </p>

        <?php if (!empty($products)): ?>
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
            <article class="product-card animate-on-scroll">
                <div class="product-card__image">
                    <img src="<?php echo e(uploadUrl($product['image_path'])); ?>"
                         alt="<?php echo e($product['name']); ?>"
                         loading="lazy">
                </div>
                <div class="product-card__body">
                    <?php if (!empty($product['category_name'])): ?>
                    <div class="product-card__category"><?php echo e($product['category_name']); ?></div>
                    <?php endif; ?>
                    <h2 class="product-card__title"><?php echo e($product['name']); ?></h2>
                    <div class="product-card__price">
                        <?php echo e(formatPrice(productPriceValue($product), $product['currency'])); ?>
                        <?php if (productPriceWas($product) !== null): ?>
                        <span class="store-product-card__was"><?php echo e(formatPrice(productPriceWas($product), $product['currency'])); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($product['unit'])): ?>
                    <div class="store-product-card__unit" style="margin-top:-0.3rem; margin-bottom:0.5rem;"><?php echo e($product['unit']); ?></div>
                    <?php endif; ?>
                    <div class="product-card__availability">
                        <?php if ($product['availability'] === 'in_stock'): ?>
                        <span class="badge badge--green">In Stock</span>
                        <?php elseif ($product['availability'] === 'out_of_stock'): ?>
                        <span class="badge badge--red">Out of Stock</span>
                        <?php else: ?>
                        <span class="badge badge--orange">On Order</span>
                        <?php endif; ?>
                    </div>
                    <div class="product-card__actions">
                        <a href="<?php echo appUrl('product-detail.php'); ?>?slug=<?php echo e($product['slug']); ?>" class="btn btn--secondary btn--sm">View Details</a>
                        <?php $cardWa = whatsappLink('Hello, I would like to inquire about ' . $product['name'] . ' from your website.'); ?>
                        <?php if ($cardWa !== '#'): ?>
                        <a href="<?php echo e($cardWa); ?>"
                           class="btn btn--whatsapp btn--sm"
                           target="_blank" rel="noopener noreferrer"
                           aria-label="Ask on WhatsApp about <?php echo e($product['name']); ?>">
                            <i class="fab fa-whatsapp" aria-hidden="true"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php echo paginationLinks($pager, $baseUrl); ?>

        <?php else: ?>
        <div style="text-align:center; padding:3rem 0;">
            <i class="fas fa-box-open" style="font-size:3rem; color:var(--color-gray-400); margin-bottom:1rem;" aria-hidden="true"></i>
            <p style="color:var(--color-text-light);">
                <?php if ($search): ?>
                    No products found for &ldquo;<?php echo e($search); ?>&rdquo;. <a href="<?php echo appUrl('products.php'); ?><?php echo $categorySlug ? '?category=' . e($categorySlug) : ''; ?>">Clear search</a>
                <?php else: ?>
                    No products available in this category yet. Please check back later or <a href="<?php echo appUrl('contact.php'); ?>">contact us</a>.
                <?php endif; ?>
            </p>
        </div>
        <?php endif; ?>

    </div>
</section>

</main>

<?php require_once BASE_PATH . '/templates/footer.php'; ?>
