<?php
$currentUri = $_SERVER['REQUEST_URI'] ?? '/';
$currentPage = $currentPage ?? '';
function navActive(string $page, string $uri, string $current): string {
    if ($current === $page) return ' nav__link--active';
    $base = parse_url(BASE_URL, PHP_URL_PATH) ?: '';
    $rel  = substr($uri, strlen($base));
    if ($page !== 'home' && str_starts_with(ltrim($rel, '/'), $page)) return ' nav__link--active';
    return '';
}
$logoPath = setting('logo_path');
$siteName = setting('site_name', 'Lawsubel Enterprise');
$waLink   = whatsappLink();
$b        = BASE_URL;
?>
<header class="site-header" role="banner">
    <div class="container">
        <nav class="nav" aria-label="Main navigation">
            <!-- Brand -->
            <a href="<?php echo $b; ?>/" class="nav__brand" aria-label="<?php echo e($siteName); ?> - Homepage">
                <?php if (!empty($logoPath)): ?>
                    <img src="<?php echo e(uploadUrl($logoPath)); ?>" alt="<?php echo e($siteName); ?> logo" class="nav__logo" width="160" height="48">
                <?php else: ?>
                    <img src="<?php echo $b; ?>/assets/images/logo.svg" alt="<?php echo e($siteName); ?>" class="nav__logo" width="165" height="44">
                <?php endif; ?>
            </a>

            <!-- Desktop Nav -->
            <ul class="nav__menu" role="list" id="nav-menu">
                <li class="nav__item">
                    <a href="<?php echo $b; ?>/" class="nav__link<?php echo navActive('home', $currentUri, $currentPage); ?>">Home</a>
                </li>
                <li class="nav__item">
                    <a href="<?php echo $b; ?>/about.php" class="nav__link<?php echo navActive('about', $currentUri, $currentPage); ?>">About</a>
                </li>
                <li class="nav__item">
                    <a href="<?php echo $b; ?>/services.php" class="nav__link<?php echo navActive('services', $currentUri, $currentPage); ?>">Services</a>
                </li>
                <li class="nav__item nav__item--dropdown">
                    <a href="<?php echo $b; ?>/products.php" class="nav__link nav__dropdown-toggle<?php echo navActive('products', $currentUri, $currentPage); ?>" aria-haspopup="true" aria-expanded="false">
                        Products <i class="fas fa-chevron-down nav__dropdown-icon" aria-hidden="true"></i>
                    </a>
                    <ul class="nav__dropdown" role="list">
                        <?php foreach (navCategories() as $navCategory): ?>
                        <li><a href="<?php echo e(appUrl('products.php?category=' . rawurlencode($navCategory['slug']))); ?>" class="nav__dropdown-link"><?php echo e($navCategory['name']); ?></a></li>
                        <?php endforeach; ?>
                        <li><a href="<?php echo $b; ?>/products.php" class="nav__dropdown-link">All Products</a></li>
                    </ul>
                </li>
                <li class="nav__item">
                    <a href="<?php echo $b; ?>/provisions.php" class="nav__link nav__link--store<?php echo navActive('provisions', $currentUri, $currentPage); ?>">
                        <i class="fas fa-basket-shopping nav__link-icon" aria-hidden="true"></i> Provisions Store
                    </a>
                </li>
                <li class="nav__item">
                    <a href="<?php echo $b; ?>/gallery.php" class="nav__link<?php echo navActive('gallery', $currentUri, $currentPage); ?>">Gallery</a>
                </li>
                <li class="nav__item">
                    <a href="<?php echo $b; ?>/faq.php" class="nav__link<?php echo navActive('faq', $currentUri, $currentPage); ?>">FAQ</a>
                </li>
                <li class="nav__item">
                    <a href="<?php echo $b; ?>/contact.php" class="nav__link<?php echo navActive('contact', $currentUri, $currentPage); ?>">Contact</a>
                </li>
            </ul>

            <!-- Nav CTA -->
            <div class="nav__actions">
                <?php if ($waLink !== '#'): ?>
                <a href="<?php echo e($waLink); ?>" class="btn btn--primary btn--sm nav__cta" target="_blank" rel="noopener noreferrer" aria-label="Chat on WhatsApp">
                    <i class="fab fa-whatsapp" aria-hidden="true"></i>
                    <span>WhatsApp</span>
                </a>
                <?php endif; ?>
                <button class="nav__toggle" id="nav-toggle" aria-expanded="false" aria-controls="nav-menu" aria-label="Toggle navigation menu">
                    <span class="nav__toggle-bar"></span>
                    <span class="nav__toggle-bar"></span>
                    <span class="nav__toggle-bar"></span>
                </button>
            </div>
        </nav>
    </div>
    <div class="nav__overlay" id="nav-overlay" aria-hidden="true"></div>
</header>
