<?php
define('BASE_PATH', __DIR__);
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/csrf.php';
require_once BASE_PATH . '/includes/flash.php';
require_once BASE_PATH . '/models/ServiceModel.php';
require_once BASE_PATH . '/models/ProductModel.php';
require_once BASE_PATH . '/models/CategoryModel.php';
require_once BASE_PATH . '/models/GalleryModel.php';

startSecureSession();

$serviceModel  = new ServiceModel();
$productModel  = new ProductModel();
$categoryModel = new CategoryModel();
$galleryModel  = new GalleryModel();

$featuredServices  = $serviceModel->getFeatured();
$featuredProducts  = $productModel->getAll(['active_only' => true, 'featured' => true], 8, 0);
$featuredGallery   = $galleryModel->getFeatured(6);

/* Provisions store preview on the homepage. */
$storeCategory   = $categoryModel->getBySlug('provisions-beverages');
$storeSubcats    = $storeCategory ? $categoryModel->getChildren((int)$storeCategory['id'], true) : [];
$storeIds        = $storeCategory ? $categoryModel->getTreeIds((int)$storeCategory['id']) : [];
$storeProducts   = [];
$storeTotal      = 0;
if ($storeCategory) {
    $storeFilters = ['active_only' => true, 'category_ids' => $storeIds];
    $storeTotal   = $productModel->count($storeFilters);
    $storeProducts = $productModel->getAll($storeFilters + ['featured' => true], 4, 0);
    if (count($storeProducts) < 4) {
        $storeProducts = $productModel->getAll($storeFilters, 4, 0);
    }
}

$pageTitle       = setting('site_name', 'Lawsubel Enterprise');
$metaDescription = setting('site_description', 'Professional borehole drilling, equipment supply, and quality provisions in the Bono Region, Ghana.');
$currentPage     = 'home';

require_once BASE_PATH . '/templates/header.php';
?>

<main id="main-content">

<!-- ── Hero Section ────────────────────────────────────────── -->
<section class="hero" aria-label="Welcome to Lawsubel Enterprise">
    <div class="container">
        <div class="hero__content">
            <span class="hero__eyebrow">
                <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                Sampa, Bono Region, Ghana
            </span>
            <h1 class="hero__title">
                <?php echo e(setting('hero_heading', 'Borehole Drilling & Quality Provisions')); ?>
            </h1>
            <p class="hero__subtitle">
                <?php echo e(setting('hero_subheading', 'Professional borehole drilling, pumps, and equipment — plus a wide range of provisions and beverages. Based in Sampa, serving the Bono Region and beyond.')); ?>
            </p>
            <div class="hero__actions">
                <a href="<?php echo e(appUrl(setting('hero_cta_primary_url', '/services.php'))); ?>" class="btn btn--white btn--lg">
                    <i class="fas fa-tools" aria-hidden="true"></i>
                    <?php echo e(setting('hero_cta_primary_text', 'Request a Service')); ?>
                </a>
                <a href="<?php echo e(appUrl(setting('hero_cta_secondary_url', '/products.php'))); ?>" class="btn btn--outline-white btn--lg">
                    <i class="fas fa-box-open" aria-hidden="true"></i>
                    <?php echo e(setting('hero_cta_secondary_text', 'View Products')); ?>
                </a>
            </div>
            <div class="hero__areas">
                <a href="<?php echo appUrl('services.php'); ?>" class="hero__area-badge">
                    <i class="fas fa-tint" aria-hidden="true"></i>
                    Borehole Services
                </a>
                <a href="<?php echo appUrl('provisions.php'); ?>" class="hero__area-badge">
                    <i class="fas fa-shopping-basket" aria-hidden="true"></i>
                    Provisions Store
                </a>
            </div>

            <!-- Stats Row -->
            <div class="stats-row" aria-label="Key facts">
                <div class="stat-item">
                    <div class="stat-item__value">Bono</div>
                    <div class="stat-item__label">Region Served</div>
                </div>
                <div class="stat-item">
                    <div class="stat-item__value">CI</div>
                    <div class="stat-item__label">Also Côte d'Ivoire</div>
                </div>
                <div class="stat-item">
                    <div class="stat-item__value">2</div>
                    <div class="stat-item__label">Business Areas</div>
                </div>
                <div class="stat-item">
                    <div class="stat-item__value">24/7</div>
                    <div class="stat-item__label">WhatsApp Contact</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── Business Areas ───────────────────────────────────────── -->
<section class="business-areas section" aria-label="Business areas">
    <div class="container">
        <div class="section-header animate-on-scroll">
            <h2 class="section-header__title">What We Do</h2>
            <p class="section-header__subtitle">Two strong business areas under one trusted name</p>
        </div>
        <div class="business-areas__grid">
            <div class="business-area-card animate-on-scroll">
                <div class="business-area-card__icon">
                    <i class="fas fa-tint" aria-hidden="true"></i>
                </div>
                <h3 class="business-area-card__title">Borehole Services</h3>
                <p class="business-area-card__desc">Professional borehole drilling, pump installation, polytank stand construction, and borehole equipment supply for homes, farms, schools, and institutions across the Bono Region.</p>
                <a href="<?php echo appUrl('services.php'); ?>" class="btn btn--primary">Learn More &rarr;</a>
            </div>
            <div class="business-area-card animate-on-scroll">
                <div class="business-area-card__icon" style="background:#fff9e6; color:#d97706;">
                    <i class="fas fa-shopping-basket" aria-hidden="true"></i>
                </div>
                <h3 class="business-area-card__title">Provisions Store</h3>
                <p class="business-area-card__desc">Foodstuffs, drinks, wine and spirits, soap and household essentials — with clear prices and retail or wholesale quantities for households, businesses, and institutions.</p>
                <a href="<?php echo appUrl('provisions.php'); ?>" class="btn btn--primary">Visit the Store &rarr;</a>
            </div>
        </div>
    </div>
</section>

<!-- ── Provisions Store Preview ──────────────────────────────── -->
<?php if (!empty($storeProducts)): ?>
<section class="section home-store" aria-label="Provisions store">
    <div class="container">
        <div class="home-store__header animate-on-scroll">
            <div>
                <span class="home-store__eyebrow"><i class="fas fa-basket-shopping" aria-hidden="true"></i> Provisions Store</span>
                <h2>Everyday essentials, clearly priced</h2>
                <p>Foodstuffs, drinks, wine and household items — visit our dedicated store to see what is in stock and what it costs.</p>
            </div>
            <a href="<?php echo appUrl('provisions.php'); ?>" class="btn btn--primary">Browse the Store <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        </div>

        <?php if (!empty($storeSubcats)): ?>
        <div class="home-store__chips" aria-label="Store categories">
            <?php foreach ($storeSubcats as $subcat): ?>
            <a href="<?php echo e(appUrl('provisions.php?category=' . rawurlencode($subcat['slug']))); ?>" class="home-store__chip">
                <i class="<?php echo e(provisionCategoryIcon($subcat['slug'])); ?>" aria-hidden="true"></i> <?php echo e($subcat['name']); ?>
            </a>
            <?php endforeach; ?>
            <span class="home-store__chip home-store__chip--count"><?php echo (int)$storeTotal; ?> items in store</span>
        </div>
        <?php endif; ?>

        <div class="products-grid">
            <?php foreach ($storeProducts as $product): ?>
            <?php
            $price    = productPriceValue($product);
            $wasPrice = productPriceWas($product);
            ?>
            <article class="product-card store-product-card animate-on-scroll">
                <div class="product-card__image store-product-card__image">
                    <img src="<?php echo e(uploadUrl($product['image_path'])); ?>" alt="<?php echo e($product['name']); ?>" loading="lazy">
                    <?php if ($wasPrice !== null): ?>
                    <span class="store-product-card__ribbon store-product-card__ribbon--sale">Sale</span>
                    <?php endif; ?>
                </div>
                <div class="product-card__body">
                    <?php if (!empty($product['category_name'])): ?>
                    <div class="product-card__category"><?php echo e($product['category_name']); ?></div>
                    <?php endif; ?>
                    <h3 class="product-card__title"><?php echo e($product['name']); ?></h3>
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
                    <div class="product-card__actions">
                        <a href="<?php echo appUrl('product-detail.php'); ?>?slug=<?php echo e($product['slug']); ?>" class="btn btn--secondary btn--sm">Details</a>
                        <a href="<?php echo appUrl('provisions.php'); ?>" class="btn btn--primary btn--sm">Store</a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ── Featured Services ────────────────────────────────────── -->
<?php if (!empty($featuredServices)): ?>
<section class="section section--alt" aria-label="Our borehole services">
    <div class="container">
        <div class="section-header animate-on-scroll">
            <h2 class="section-header__title">Our Borehole Services</h2>
            <p class="section-header__subtitle">From drilling to equipment supply — we handle every aspect of your water solution</p>
        </div>
        <div class="services-grid">
            <?php foreach ($featuredServices as $svc): ?>
            <div class="service-card animate-on-scroll">
                <div class="service-card__body">
                    <div class="service-card__icon">
                        <i class="<?php echo e($svc['icon_class'] ?: 'fas fa-tools'); ?>" aria-hidden="true"></i>
                    </div>
                    <h3 class="service-card__title"><?php echo e($svc['name']); ?></h3>
                    <p class="service-card__desc"><?php echo e($svc['short_description']); ?></p>
                    <?php if (!empty($svc['price_info'])): ?>
                    <span class="service-card__price"><?php echo e($svc['price_info']); ?></span>
                    <?php endif; ?>
                    <a href="<?php echo appUrl('service-detail.php'); ?>?slug=<?php echo e($svc['slug']); ?>" class="service-card__link">
                        <?php echo e($svc['cta_text'] ?: 'Learn More'); ?> <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="section-cta-row">
            <a href="<?php echo appUrl('services.php'); ?>" class="btn btn--secondary btn--lg">View All Services</a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ── Why Choose Us ────────────────────────────────────────── -->
<section class="section" aria-label="Why choose Lawsubel Enterprise">
    <div class="container">
        <div class="section-header animate-on-scroll">
            <h2 class="section-header__title">Why Choose Us</h2>
            <p class="section-header__subtitle">We've built our reputation on these principles</p>
        </div>
        <div class="feature-grid">
            <div class="feature-card animate-on-scroll">
                <div class="feature-card__icon"><i class="fas fa-tags" aria-hidden="true"></i></div>
                <h3 class="feature-card__title">Low Prices</h3>
                <p class="feature-card__desc">We consistently offer the most competitive prices for both borehole services and provisions throughout the Bono Region.</p>
            </div>
            <div class="feature-card animate-on-scroll">
                <div class="feature-card__icon"><i class="fas fa-award" aria-hidden="true"></i></div>
                <h3 class="feature-card__title">Quality Service</h3>
                <p class="feature-card__desc">We do not cut corners. Every borehole project and product delivery meets our high standards for quality and reliability.</p>
            </div>
            <div class="feature-card animate-on-scroll">
                <div class="feature-card__icon"><i class="fas fa-hard-hat" aria-hidden="true"></i></div>
                <h3 class="feature-card__title">Experienced Team</h3>
                <p class="feature-card__desc">Our drilling and installation team brings hands-on experience across hundreds of successful borehole projects in the region.</p>
            </div>
            <div class="feature-card animate-on-scroll">
                <div class="feature-card__icon"><i class="fas fa-bolt" aria-hidden="true"></i></div>
                <h3 class="feature-card__title">Fast Delivery</h3>
                <p class="feature-card__desc">We respond quickly to inquiries, mobilize efficiently, and deliver services and products on schedule — every time.</p>
            </div>
        </div>
    </div>
</section>

<!-- ── Featured Products ─────────────────────────────────────── -->
<?php if (!empty($featuredProducts)): ?>
<section class="section section--alt" aria-label="Featured products">
    <div class="container">
        <div class="section-header animate-on-scroll">
            <h2 class="section-header__title">Featured Products</h2>
            <p class="section-header__subtitle">Borehole equipment, provisions, and beverages — all available from one trusted supplier</p>
        </div>
        <div class="products-grid">
            <?php foreach ($featuredProducts as $product): ?>
            <div class="product-card animate-on-scroll">
                <div class="product-card__image">
                    <img src="<?php echo e(uploadUrl($product['image_path'])); ?>"
                         alt="<?php echo e($product['name']); ?>"
                         loading="lazy">
                </div>
                <div class="product-card__body">
                    <?php if (!empty($product['category_name'])): ?>
                    <div class="product-card__category"><?php echo e($product['category_name']); ?></div>
                    <?php endif; ?>
                    <h3 class="product-card__title"><?php echo e($product['name']); ?></h3>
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
                        <?php $featuredWa = whatsappLink('Hello, I would like to inquire about ' . $product['name'] . ' from your website.'); ?>
                        <?php if ($featuredWa !== '#'): ?>
                        <a href="<?php echo e($featuredWa); ?>"
                           class="btn btn--whatsapp btn--sm"
                           target="_blank" rel="noopener noreferrer"
                           aria-label="Inquire about <?php echo e($product['name']); ?> on WhatsApp">
                            <i class="fab fa-whatsapp" aria-hidden="true"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="section-cta-row">
            <a href="<?php echo appUrl('products.php'); ?>" class="btn btn--secondary btn--lg">Browse All Products</a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ── Service Area ──────────────────────────────────────────── -->
<section class="section service-area-section" aria-label="Service area">
    <div class="container">
        <div class="animate-on-scroll">
            <div class="service-area-icon">
                <i class="fas fa-map-marked-alt" aria-hidden="true"></i>
            </div>
            <h2>We Serve You Wherever You Are</h2>
            <p><?php echo e(setting('service_area', 'Sampa and throughout the Bono Region of Ghana, surrounding regions, and Côte d\'Ivoire')); ?></p>
            <div style="margin-top:2rem;">
                <a href="<?php echo appUrl('contact.php'); ?>" class="btn btn--primary">Contact Us Today</a>
            </div>
        </div>
    </div>
</section>

<!-- ── Gallery Preview ──────────────────────────────────────── -->
<?php if (!empty($featuredGallery)): ?>
<section class="section section--alt" aria-label="Gallery preview">
    <div class="container">
        <div class="section-header animate-on-scroll">
            <h2 class="section-header__title">Our Work</h2>
            <p class="section-header__subtitle">A glimpse of our borehole projects and completed installations</p>
        </div>
        <div class="gallery-grid">
            <?php foreach ($featuredGallery as $item): ?>
            <div class="gallery-item animate-on-scroll"
                 data-lightbox="1"
                 data-src="<?php echo e(uploadUrl($item['image_path'])); ?>"
                 data-alt="<?php echo e($item['title'] ?? ''); ?>"
                 data-caption="<?php echo e($item['title'] ?? ''); ?>"
                 role="button"
                 aria-label="View image: <?php echo e($item['title'] ?? 'Gallery image'); ?>">
                <img src="<?php echo e(uploadUrl($item['image_path'])); ?>"
                     alt="<?php echo e($item['title'] ?? 'Gallery image'); ?>"
                     loading="lazy">
                <div class="gallery-item__overlay">
                    <span class="gallery-item__caption"><?php echo e($item['title'] ?? ''); ?></span>
                </div>
                <i class="fas fa-expand-alt gallery-item__icon" aria-hidden="true"></i>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="section-cta-row">
            <a href="<?php echo appUrl('gallery.php'); ?>" class="btn btn--secondary btn--lg">View Full Gallery</a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ── Trust / Credibility ──────────────────────────────────── -->
<section class="section section--green trust-section" aria-label="About Lawsubel Enterprise">
    <div class="container">
        <div class="trust-section__inner animate-on-scroll">
            <h2 class="trust-section__title">A Business You Can Trust</h2>
            <p class="trust-section__body">
                <?php echo e(setting('about_intro', 'Lawsubel Enterprise is a Sampa-based company serving households, businesses, farms, schools, churches, NGOs, and institutions across the Bono Region of Ghana and Côte d\'Ivoire. We specialize in professional borehole drilling, borehole equipment supply, and the sale of quality provisions and beverages.')); ?>
            </p>
            <a href="<?php echo appUrl('about.php'); ?>" class="btn btn--outline-white">Learn More About Us</a>
        </div>
    </div>
</section>

<!-- ── Contact CTA ──────────────────────────────────────────── -->
<section class="section section--green cta-section" aria-label="Get in touch">
    <div class="container">
        <h2 class="cta-section__title">Ready to Get Started?</h2>
        <p class="cta-section__sub">Contact us today by WhatsApp, phone, or our online form. We're ready to help.</p>
        <div class="cta-section__actions">
            <?php $waLink = whatsappLink('Hello, I am interested in Lawsubel Enterprise services. Please assist me.'); ?>
            <?php if ($waLink !== '#'): ?>
            <a href="<?php echo e($waLink); ?>" class="btn btn--whatsapp btn--lg" target="_blank" rel="noopener noreferrer">
                <i class="fab fa-whatsapp" aria-hidden="true"></i> WhatsApp Us
            </a>
            <?php endif; ?>
            <?php $phone = setting('business_phone'); ?>
            <?php if ($phone): ?>
            <a href="tel:<?php echo e(preg_replace('/\s/', '', $phone)); ?>" class="btn btn--white btn--lg">
                <i class="fas fa-phone" aria-hidden="true"></i> Call Us
            </a>
            <?php endif; ?>
            <a href="<?php echo appUrl('contact.php'); ?>" class="btn btn--outline-white btn--lg">
                <i class="fas fa-envelope" aria-hidden="true"></i> Send a Message
            </a>
        </div>
    </div>
</section>

</main>

<?php require_once BASE_PATH . '/templates/footer.php'; ?>
