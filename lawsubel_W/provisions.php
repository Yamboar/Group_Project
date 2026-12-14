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

/* The provisions store lives under one top-level category. Subcategories let
   the admin keep food, drinks, wine and household items neatly separated. */
$storeSlug     = defined('PROVISIONS_STORE_SLUG') ? PROVISIONS_STORE_SLUG : 'provisions-beverages';
$storeCategory = $categoryModel->getBySlug($storeSlug);
$subcategories = $storeCategory ? $categoryModel->getChildren((int)$storeCategory['id'], true) : [];
$storeIds      = $storeCategory ? $categoryModel->getTreeIds((int)$storeCategory['id']) : [];

$categorySlug = sanitizeString($_GET['category'] ?? '', 130);
$search       = sanitizeString($_GET['search'] ?? '', 100);
$sort         = sanitizeString($_GET['sort'] ?? '', 20);
$currentPage  = max(1, (int)($_GET['page'] ?? 1));
$allowedSorts = ['default', 'price_asc', 'price_desc', 'newest', 'name_desc'];
if (!in_array($sort, $allowedSorts, true)) $sort = 'default';

$selectedCategory = null;
if ($categorySlug !== '' && $storeCategory && $categorySlug !== $storeCategory['slug']) {
    foreach ($subcategories as $subcategory) {
        if ($subcategory['slug'] === $categorySlug) {
            $selectedCategory = $subcategory;
            break;
        }
    }
}

// The store root means "show everything"; only subcategories narrow the scope.
$scopeIds = $selectedCategory ? [$selectedCategory['id']] : $storeIds;
$filters  = ['active_only' => true, 'category_ids' => $scopeIds, 'sort' => $sort];
if ($search !== '') $filters['search'] = $search;

$total    = $storeCategory ? $productModel->count($filters) : 0;
$perPage  = max(12, PRODUCTS_PER_PAGE * 2);
$pager    = paginate($total, $perPage, $currentPage);
$products = $storeCategory ? $productModel->getAll($filters, $perPage, $pager['offset']) : [];

/* Category tiles with live counts. */
$categoryCounts = [];
if ($storeCategory) {
    $categoryCounts[(int)$storeCategory['id']] = $productModel->count(['active_only' => true, 'category_ids' => $storeIds]);
    foreach ($subcategories as $subcategory) {
        $categoryCounts[(int)$subcategory['id']] = $productModel->count([
            'active_only'  => true,
            'category_ids' => [$subcategory['id']],
        ]);
    }
}

/* Keep products visually grouped by subcategory when browsing "All". */
$groupedProducts = [];
foreach ($products as $product) {
    $groupKey = $product['category_slug'] ?: 'other';
    $groupedProducts[$groupKey][] = $product;
}
$groupMeta = [];
if ($storeCategory) $groupMeta[$storeCategory['slug']] = $storeCategory;
foreach ($subcategories as $subcategory) $groupMeta[$subcategory['slug']] = $subcategory;

$baseUrl = appUrl('provisions.php');
$queryParams = array_filter([
    'category' => $categorySlug,
    'search'   => $search,
    'sort'     => $sort !== 'default' ? $sort : '',
]);
if ($queryParams) $baseUrl .= '?' . http_build_query($queryParams);

$pageTitle       = $selectedCategory ? $selectedCategory['name'] . ' — Provisions Store' : 'Provisions Store';
$metaDescription = $selectedCategory
    ? 'Shop ' . $selectedCategory['name'] . ' at Lawsubel Enterprise in Sampa, Bono Region, Ghana. Live prices, retail and wholesale quantities.'
    : 'Browse foodstuffs, drinks, wine, spirits and household essentials at Lawsubel Enterprise in Sampa, Bono Region, Ghana. See current prices and order by WhatsApp.';
$currentPageNav  = 'provisions';
$canonicalUrl    = baseAbsoluteUrl('provisions.php');
$pageUrl         = $canonicalUrl;

/* ItemList structured data helps search engines understand the catalogue. */
$itemList = [
    '@context'        => 'https://schema.org',
    '@type'           => 'ItemList',
    'name'            => 'Lawsubel Enterprise Provisions Store',
    'itemListElement' => [],
];
foreach ($products as $index => $product) {
    $offer = [
        '@type'         => 'Offer',
        'priceCurrency' => $product['currency'] ?: 'GHS',
        'availability'  => $product['availability'] === 'in_stock'
            ? 'https://schema.org/InStock'
            : ($product['availability'] === 'on_order'
                ? 'https://schema.org/PreOrder'
                : 'https://schema.org/OutOfStock'),
        'url'           => baseAbsoluteUrl('product-detail.php?slug=' . rawurlencode($product['slug'])),
    ];
    $price = productPriceValue($product);
    if ($price !== null) $offer['price'] = number_format($price, 2, '.', '');

    $item = [
        '@type'    => 'Product',
        'name'     => $product['name'],
        'url'      => $offer['url'],
        'offers'   => $offer,
    ];
    if (!empty($product['image_path'])) $item['image'] = baseAbsoluteUrl('uploads/' . ltrim($product['image_path'], '/'));
    if (!empty($product['short_description'])) $item['description'] = $product['short_description'];

    $itemList['itemListElement'][] = [
        '@type'    => 'ListItem',
        'position' => $index + 1,
        'item'     => $item,
    ];
}

function provisionAvailabilityBadge(string $availability): string {
    if ($availability === 'in_stock') return '<span class="badge badge--green"><i class="fas fa-check" aria-hidden="true"></i> In Stock</span>';
    if ($availability === 'out_of_stock') return '<span class="badge badge--red">Out of Stock</span>';
    return '<span class="badge badge--orange">Available on Order</span>';
}

require_once BASE_PATH . '/templates/header.php';
?>

<main id="main-content">

<!-- ── Provisions store hero ─────────────────────────────────── -->
<section class="store-hero" aria-label="Provisions store">
    <div class="container">
        <div class="store-hero__inner">
            <div class="store-hero__content">
                <nav class="breadcrumb store-hero__breadcrumb" aria-label="Breadcrumb">
                    <div class="breadcrumb__item"><a href="<?php echo appUrl(''); ?>" class="breadcrumb__link">Home</a></div>
                    <span class="breadcrumb__separator" aria-hidden="true">›</span>
                    <div class="breadcrumb__item">Provisions Store</div>
                    <?php if ($selectedCategory): ?>
                    <span class="breadcrumb__separator" aria-hidden="true">›</span>
                    <div class="breadcrumb__item"><?php echo e($selectedCategory['name']); ?></div>
                    <?php endif; ?>
                </nav>
                <span class="store-hero__eyebrow"><i class="fas fa-store" aria-hidden="true"></i> Lawsubel Provisions Store</span>
                <h1 class="store-hero__title"><?php echo $selectedCategory ? e($selectedCategory['name']) : 'Your Everyday Store, Right Here in Sampa'; ?></h1>
                <p class="store-hero__subtitle">
                    <?php if ($selectedCategory && !empty($selectedCategory['description'])): ?>
                        <?php echo e($selectedCategory['description']); ?>
                    <?php else: ?>
                        Foodstuffs, drinks, wine and spirits, soap and household essentials — with clear prices and friendly service. Retail and wholesale quantities available.
                    <?php endif; ?>
                </p>
                <div class="store-hero__points">
                    <span><i class="fas fa-check-circle" aria-hidden="true"></i> Clear, current prices</span>
                    <span><i class="fas fa-check-circle" aria-hidden="true"></i> Retail &amp; wholesale</span>
                    <span><i class="fas fa-check-circle" aria-hidden="true"></i> Order by WhatsApp</span>
                </div>
            </div>

            <div class="store-hero__search-card">
                <h2 class="store-hero__search-title"><i class="fas fa-basket-shopping" aria-hidden="true"></i> Find a product</h2>
                <form method="GET" action="<?php echo appUrl('provisions.php'); ?>" class="store-search" role="search">
                    <?php if ($categorySlug): ?>
                    <input type="hidden" name="category" value="<?php echo e($categorySlug); ?>">
                    <?php endif; ?>
                    <label for="store-search-input" class="form-label">Search the store</label>
                    <div class="store-search__row">
                        <input type="search" id="store-search-input" name="search" value="<?php echo e($search); ?>" placeholder="Rice, oil, juice, soap..." class="form-control">
                        <button type="submit" class="btn btn--primary" aria-label="Search products"><i class="fas fa-search" aria-hidden="true"></i></button>
                    </div>
                    <label for="store-sort" class="form-label">Sort by</label>
                    <select id="store-sort" name="sort" class="form-control" onchange="this.form.submit()">
                        <option value="default" <?php echo $sort === 'default' ? 'selected' : ''; ?>>Recommended</option>
                        <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price: low to high</option>
                        <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price: high to low</option>
                        <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest first</option>
                        <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>Name: Z to A</option>
                    </select>
                    <?php if ($search !== '' || $categorySlug !== '' || $sort !== 'default'): ?>
                    <a href="<?php echo appUrl('provisions.php'); ?>" class="store-search__clear"><i class="fas fa-times" aria-hidden="true"></i> Clear filters</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- ── Category tiles ────────────────────────────────────────── -->
<?php if ($storeCategory): ?>
<section class="store-categories section--tight" aria-label="Shop by category">
    <div class="container">
        <div class="store-category-grid">
            <a href="<?php echo appUrl('provisions.php'); ?>"
               class="store-category-card<?php echo !$selectedCategory ? ' store-category-card--active' : ''; ?>">
                <span class="store-category-card__icon"><i class="fas fa-store" aria-hidden="true"></i></span>
                <span class="store-category-card__body">
                    <span class="store-category-card__name">All Products</span>
                    <span class="store-category-card__count"><?php echo (int)($categoryCounts[(int)$storeCategory['id']] ?? 0); ?> items</span>
                </span>
            </a>
            <?php foreach ($subcategories as $subcategory): ?>
            <a href="<?php echo appUrl('provisions.php'); ?>?category=<?php echo e($subcategory['slug']); ?>"
               class="store-category-card<?php echo ($selectedCategory && (int)$selectedCategory['id'] === (int)$subcategory['id']) ? ' store-category-card--active' : ''; ?>">
                <span class="store-category-card__icon"><i class="<?php echo e(provisionCategoryIcon($subcategory['slug'])); ?>" aria-hidden="true"></i></span>
                <span class="store-category-card__body">
                    <span class="store-category-card__name"><?php echo e($subcategory['name']); ?></span>
                    <span class="store-category-card__count"><?php echo (int)($categoryCounts[(int)$subcategory['id']] ?? 0); ?> items</span>
                </span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ── Catalogue ─────────────────────────────────────────────── -->
<section class="section store-catalogue" aria-label="Provision products">
    <div class="container">
        <div class="store-toolbar">
            <div>
                <h2 class="store-toolbar__title">
                    <?php echo $selectedCategory ? e($selectedCategory['name']) : 'All Provisions'; ?>
                </h2>
                <p class="store-toolbar__count">
                    <?php echo $total; ?> product<?php echo $total !== 1 ? 's' : ''; ?>
                    <?php if ($search !== ''): ?> for &ldquo;<?php echo e($search); ?>&rdquo;<?php endif; ?>
                </p>
            </div>
            <p class="store-toolbar__note"><i class="fas fa-info-circle" aria-hidden="true"></i> Prices are in Ghana Cedis and may change with the market.</p>
        </div>

        <?php if (!$storeCategory): ?>
        <div class="store-empty">
            <i class="fas fa-store-slash" aria-hidden="true"></i>
            <h2>The provisions store is being set up</h2>
            <p>Please check back soon, or <a href="<?php echo appUrl('contact.php'); ?>">contact us</a> to ask about the products you need.</p>
        </div>
        <?php elseif (empty($products)): ?>
        <div class="store-empty">
            <i class="fas fa-basket-shopping" aria-hidden="true"></i>
            <h2>No products found</h2>
            <p>
                <?php if ($search !== ''): ?>
                    We could not find anything for &ldquo;<?php echo e($search); ?>&rdquo;.
                <?php else: ?>
                    There are no products in this category right now.
                <?php endif; ?>
                <a href="<?php echo appUrl('provisions.php'); ?>">Browse the whole store</a> or <a href="<?php echo appUrl('contact.php'); ?>">ask us for an item</a>.
            </p>
        </div>
        <?php else: ?>
            <?php foreach ($groupedProducts as $groupKey => $groupProducts): ?>
                <?php
                $group = $groupMeta[$groupKey] ?? null;
                $groupName = $group['name'] ?? 'More from our store';
                $groupSlug = $group['slug'] ?? '';
                ?>
                <div class="store-group">
                    <div class="store-group__header">
                        <h3 class="store-group__title">
                            <i class="<?php echo e(provisionCategoryIcon($groupSlug)); ?>" aria-hidden="true"></i>
                            <?php echo e($groupName); ?>
                        </h3>
                        <?php if ($groupSlug && (!$selectedCategory || $selectedCategory['slug'] !== $groupSlug)): ?>
                        <a href="<?php echo appUrl('provisions.php'); ?>?category=<?php echo e($groupSlug); ?>" class="store-group__link">View category <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                        <?php endif; ?>
                    </div>

                    <div class="products-grid store-products-grid">
                        <?php foreach ($groupProducts as $product): ?>
                        <?php
                        $price    = productPriceValue($product);
                        $wasPrice = productPriceWas($product);
                        $waLink   = whatsappLink('Hello Lawsubel Enterprise, I would like to order ' . $product['name'] . ' from your Provisions Store. Please confirm the current price and availability.');
                        ?>
                        <article class="product-card store-product-card animate-on-scroll">
                            <div class="product-card__image store-product-card__image">
                                <img src="<?php echo e(uploadUrl($product['image_path'])); ?>"
                                     alt="<?php echo e($product['name']); ?>"
                                     loading="lazy">
                                <?php if ($product['availability'] === 'out_of_stock'): ?>
                                <span class="store-product-card__ribbon">Out of stock</span>
                                <?php elseif ($wasPrice !== null): ?>
                                <span class="store-product-card__ribbon store-product-card__ribbon--sale">Sale</span>
                                <?php endif; ?>
                            </div>
                            <div class="product-card__body">
                                <?php if (!empty($product['category_name'])): ?>
                                <div class="product-card__category"><?php echo e($product['category_name']); ?></div>
                                <?php endif; ?>
                                <h3 class="product-card__title"><?php echo e($product['name']); ?></h3>
                                <?php if (!empty($product['short_description'])): ?>
                                <p class="store-product-card__desc"><?php echo e($product['short_description']); ?></p>
                                <?php endif; ?>

                                <div class="store-product-card__price-row">
                                    <div class="product-card__price store-product-card__price">
                                        <?php echo e(formatPrice($price, $product['currency'])); ?>
                                        <?php if ($wasPrice !== null): ?>
                                        <span class="store-product-card__was"><?php echo e(formatPrice($wasPrice, $product['currency'])); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($product['unit'])): ?>
                                    <div class="store-product-card__unit"><?php echo e($product['unit']); ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="product-card__availability">
                                    <?php echo provisionAvailabilityBadge($product['availability']); ?>
                                </div>
                                <div class="product-card__actions">
                                    <a href="<?php echo appUrl('product-detail.php'); ?>?slug=<?php echo e($product['slug']); ?>" class="btn btn--secondary btn--sm">Details</a>
                                    <?php if ($waLink !== '#'): ?>
                                    <a href="<?php echo e($waLink); ?>"
                                       class="btn btn--whatsapp btn--sm"
                                       target="_blank" rel="noopener noreferrer"
                                       aria-label="Order <?php echo e($product['name']); ?> on WhatsApp">
                                        <i class="fab fa-whatsapp" aria-hidden="true"></i> Order
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php echo paginationLinks($pager, $baseUrl); ?>
        <?php endif; ?>
    </div>
</section>

<!-- ── Ordering information ──────────────────────────────────── -->
<section class="store-info-band" aria-label="How to order">
    <div class="container">
        <div class="store-info-band__grid">
            <div class="store-info-band__item">
                <i class="fas fa-location-dot" aria-hidden="true"></i>
                <div>
                    <h2>Visit our store</h2>
                    <p><?php echo e(setting('business_address', 'Sampa, Bono Region, Ghana')); ?></p>
                </div>
            </div>
            <div class="store-info-band__item">
                <i class="fas fa-boxes-stacked" aria-hidden="true"></i>
                <div>
                    <h2>Retail &amp; wholesale</h2>
                    <p>Buy a single item or order in bulk for your shop, school, church or event.</p>
                </div>
            </div>
            <div class="store-info-band__item">
                <i class="fas fa-comments" aria-hidden="true"></i>
                <div>
                    <h2>Confirm stock &amp; price</h2>
                    <p>Send us a message and we will confirm the current price, quantity and pickup details.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── Order CTA ─────────────────────────────────────────────── -->
<section class="section section--alt store-cta" aria-label="Order from the provisions store">
    <div class="container">
        <div class="store-cta__inner">
            <div>
                <span class="store-cta__eyebrow">Need something special?</span>
                <h2>Can't find an item? Just ask.</h2>
                <p>We stock more than what is listed here. Tell us what you need and we will check availability and give you our best price.</p>
            </div>
            <div class="store-cta__actions">
                <?php $storeWa = whatsappLink('Hello Lawsubel Enterprise, I would like to ask about products in your Provisions Store.'); ?>
                <?php if ($storeWa !== '#'): ?>
                <a href="<?php echo e($storeWa); ?>" class="btn btn--whatsapp btn--lg" target="_blank" rel="noopener noreferrer">
                    <i class="fab fa-whatsapp" aria-hidden="true"></i> Chat on WhatsApp
                </a>
                <?php endif; ?>
                <?php $storePhone = setting('business_phone'); ?>
                <?php if ($storePhone): ?>
                <a href="tel:<?php echo e(preg_replace('/\s/', '', $storePhone)); ?>" class="btn btn--secondary btn--lg">
                    <i class="fas fa-phone" aria-hidden="true"></i> Call Us
                </a>
                <?php endif; ?>
                <a href="<?php echo appUrl('contact.php'); ?>" class="btn btn--light btn--lg">
                    <i class="fas fa-envelope" aria-hidden="true"></i> Send a Message
                </a>
            </div>
        </div>
    </div>
</section>

<script type="application/ld+json">
<?php echo json_encode($itemList, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
</script>

</main>

<?php require_once BASE_PATH . '/templates/footer.php'; ?>
