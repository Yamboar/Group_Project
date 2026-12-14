<?php
$siteName   = setting('site_name', 'Lawsubel Enterprise');
$tagline    = setting('site_tagline', 'Your Trusted Partner for Borehole Services & Quality Provisions');
$phone      = setting('business_phone');
$waNumber   = setting('business_whatsapp');
$email      = setting('business_email');
$address    = setting('business_address', 'Sampa, Bono Region, Ghana');
$fbUrl      = setting('facebook_url');
$igUrl      = setting('instagram_url');
$twUrl      = setting('twitter_url');
$ytUrl      = setting('youtube_url');
$aboutIntro = setting('about_intro');
$shortAbout = $aboutIntro ? mb_substr($aboutIntro, 0, 160) . '...' : 'Professional borehole drilling, equipment supply, and quality provisions based in Sampa, Bono Region, Ghana.';
$b          = BASE_URL;
?>
<footer class="site-footer" role="contentinfo">
    <div class="footer__top">
        <div class="container">
            <div class="footer__grid">
                <!-- Brand Column -->
                <div class="footer__col footer__col--brand">
                    <a href="<?php echo $b; ?>/" class="footer__brand-link" aria-label="<?php echo e($siteName); ?>">
                        <img src="<?php echo $b; ?>/assets/images/logo-light.svg" alt="<?php echo e($siteName); ?>" class="footer__logo" width="165" height="44" loading="lazy">
                    </a>
                    <p class="footer__tagline"><?php echo e($tagline); ?></p>
                    <p class="footer__about"><?php echo e($shortAbout); ?></p>
                    <?php if ($fbUrl || $igUrl || $twUrl || $ytUrl): ?>
                    <div class="footer__social" aria-label="Social media links">
                        <?php if ($fbUrl): ?><a href="<?php echo e($fbUrl); ?>" class="footer__social-link" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><i class="fab fa-facebook-f" aria-hidden="true"></i></a><?php endif; ?>
                        <?php if ($igUrl): ?><a href="<?php echo e($igUrl); ?>" class="footer__social-link" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><i class="fab fa-instagram" aria-hidden="true"></i></a><?php endif; ?>
                        <?php if ($twUrl): ?><a href="<?php echo e($twUrl); ?>" class="footer__social-link" target="_blank" rel="noopener noreferrer" aria-label="Twitter/X"><i class="fab fa-x-twitter" aria-hidden="true"></i></a><?php endif; ?>
                        <?php if ($ytUrl): ?><a href="<?php echo e($ytUrl); ?>" class="footer__social-link" target="_blank" rel="noopener noreferrer" aria-label="YouTube"><i class="fab fa-youtube" aria-hidden="true"></i></a><?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Services Column -->
                <div class="footer__col">
                    <h3 class="footer__heading">Our Services</h3>
                    <ul class="footer__list" role="list">
                        <?php foreach (footerServices() as $footerService): ?>
                        <li><a href="<?php echo e(appUrl('service-detail.php?slug=' . rawurlencode($footerService['slug']))); ?>" class="footer__link"><?php echo e($footerService['name']); ?></a></li>
                        <?php endforeach; ?>
                        <li><a href="<?php echo $b; ?>/services.php" class="footer__link">All Services &rarr;</a></li>
                    </ul>
                </div>

                <!-- Products Column -->
                <div class="footer__col">
                    <h3 class="footer__heading">Shop &amp; Products</h3>
                    <ul class="footer__list" role="list">
                        <li><a href="<?php echo $b; ?>/provisions.php" class="footer__link footer__link--store"><i class="fas fa-basket-shopping" aria-hidden="true"></i> Provisions Store</a></li>
                        <?php foreach (navCategories() as $footerCategory): ?>
                        <li><a href="<?php echo e(appUrl('products.php?category=' . rawurlencode($footerCategory['slug']))); ?>" class="footer__link"><?php echo e($footerCategory['name']); ?></a></li>
                        <?php endforeach; ?>
                        <li><a href="<?php echo $b; ?>/products.php" class="footer__link">All Products</a></li>
                        <li><a href="<?php echo $b; ?>/gallery.php" class="footer__link">Gallery</a></li>
                        <li><a href="<?php echo $b; ?>/faq.php" class="footer__link">FAQ</a></li>
                    </ul>
                </div>

                <!-- Contact Column -->
                <div class="footer__col">
                    <h3 class="footer__heading">Contact Us</h3>
                    <ul class="footer__contact-list" role="list">
                        <li class="footer__contact-item">
                            <i class="fas fa-map-marker-alt footer__contact-icon" aria-hidden="true"></i>
                            <span><?php echo e($address ?: 'Not yet configured'); ?></span>
                        </li>
                        <?php if ($phone): ?>
                        <li class="footer__contact-item">
                            <i class="fas fa-phone footer__contact-icon" aria-hidden="true"></i>
                            <a href="tel:<?php echo e(preg_replace('/\s/', '', $phone)); ?>" class="footer__link"><?php echo e($phone); ?></a>
                        </li>
                        <?php else: ?>
                        <li class="footer__contact-item">
                            <i class="fas fa-phone footer__contact-icon" aria-hidden="true"></i>
                            <span class="footer__not-configured">Not yet configured</span>
                        </li>
                        <?php endif; ?>
                        <?php if ($waNumber): ?>
                        <li class="footer__contact-item">
                            <i class="fab fa-whatsapp footer__contact-icon" aria-hidden="true"></i>
                            <a href="<?php echo e(whatsappLink()); ?>" class="footer__link" target="_blank" rel="noopener noreferrer">WhatsApp Us</a>
                        </li>
                        <?php endif; ?>
                        <?php if ($email): ?>
                        <li class="footer__contact-item">
                            <i class="fas fa-envelope footer__contact-icon" aria-hidden="true"></i>
                            <a href="mailto:<?php echo e($email); ?>" class="footer__link"><?php echo e($email); ?></a>
                        </li>
                        <?php else: ?>
                        <li class="footer__contact-item">
                            <i class="fas fa-envelope footer__contact-icon" aria-hidden="true"></i>
                            <span class="footer__not-configured">Not yet configured</span>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer Bottom Bar -->
    <div class="footer__bottom">
        <div class="container">
            <div class="footer__bottom-inner">
                <p class="footer__copy">&copy; <?php echo date('Y'); ?> <?php echo e($siteName); ?>. All rights reserved.</p>
                <nav class="footer__legal-nav" aria-label="Legal pages">
                    <a href="<?php echo $b; ?>/privacy-policy.php" class="footer__legal-link">Privacy Policy</a>
                    <span aria-hidden="true">|</span>
                    <a href="<?php echo $b; ?>/terms.php" class="footer__legal-link">Terms &amp; Conditions</a>
                    <span aria-hidden="true">|</span>
                    <a href="<?php echo $b; ?>/sitemap.xml" class="footer__legal-link">Sitemap</a>
                </nav>
            </div>
        </div>
    </div>
</footer>

<?php require_once BASE_PATH . '/templates/whatsapp-button.php'; ?>
<script src="<?php echo BASE_URL; ?>/assets/js/main.js" defer></script>
</body>
</html>
