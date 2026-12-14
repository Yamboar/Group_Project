<?php
$siteName        = setting('site_name', 'Lawsubel Enterprise');
$pageTitleValue  = trim((string)($pageTitle ?? ''));
$fullTitle       = ($pageTitleValue === '' || strcasecmp($pageTitleValue, $siteName) === 0)
    ? $siteName
    : $pageTitleValue . ' | ' . $siteName;
$metaDescription = $metaDescription ?? setting('site_description', 'Lawsubel Enterprise — Professional borehole drilling and quality provisions in the Bono Region, Ghana.');
$canonicalUrl    = (isset($canonicalUrl) && $canonicalUrl !== '') ? $canonicalUrl : currentUrl(false);
$pageUrl         = (isset($pageUrl) && $pageUrl !== '') ? $pageUrl : currentUrl(true);
$shareImage      = setting('logo_path') ? uploadUrl(setting('logo_path')) : '';
$isNotFound      = !empty($isNotFound);
$robots          = $isNotFound ? 'noindex, follow' : 'index, follow';
$organization    = [
    '@context'    => 'https://schema.org',
    '@type'       => 'LocalBusiness',
    'name'        => $siteName,
    'description' => strip_tags($metaDescription),
    'url'         => baseAbsoluteUrl(),
    'address'     => [
        '@type'           => 'PostalAddress',
        'streetAddress'   => setting('business_address', 'Sampa, Bono Region, Ghana'),
        'addressLocality' => 'Sampa',
        'addressRegion'   => 'Bono Region',
        'addressCountry'  => 'GH',
    ],
];
if (setting('business_phone')) $organization['telephone'] = setting('business_phone');
if (setting('business_email')) $organization['email']     = setting('business_email');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($fullTitle); ?></title>
    <meta name="description" content="<?php echo e($metaDescription); ?>">
    <meta name="robots" content="<?php echo e($robots); ?>">
    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?php echo e($pageTitleValue !== '' ? $pageTitleValue : $siteName); ?>">
    <meta property="og:description" content="<?php echo e($metaDescription); ?>">
    <meta property="og:url" content="<?php echo e($pageUrl); ?>">
    <meta property="og:site_name" content="<?php echo e($siteName); ?>">
    <?php if ($shareImage): ?>
    <meta property="og:image" content="<?php echo e($shareImage); ?>">
    <?php endif; ?>
    <!-- Twitter Card -->
    <meta name="twitter:card" content="<?php echo $shareImage ? 'summary_large_image' : 'summary'; ?>">
    <meta name="twitter:title" content="<?php echo e($pageTitleValue !== '' ? $pageTitleValue : $siteName); ?>">
    <meta name="twitter:description" content="<?php echo e($metaDescription); ?>">
    <?php if ($shareImage): ?>
    <meta name="twitter:image" content="<?php echo e($shareImage); ?>">
    <?php endif; ?>
    <!-- Canonical -->
    <?php if (!$isNotFound): ?>
    <link rel="canonical" href="<?php echo e($canonicalUrl); ?>">
    <?php endif; ?>
    <!-- Favicon -->
    <?php if (!empty(setting('favicon_path'))): ?>
    <link rel="icon" href="<?php echo e(uploadUrl(setting('favicon_path'))); ?>">
    <?php else: ?>
    <link rel="icon" href="<?php echo e(appUrl('assets/images/favicon.svg')); ?>" type="image/svg+xml">
    <?php endif; ?>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <!-- Main Stylesheet -->
    <link rel="stylesheet" href="<?php echo e(appUrl('assets/css/style.css')); ?>">
    <!-- Structured data -->
    <script type="application/ld+json">
    <?php echo json_encode($organization, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
    </script>
</head>
<body>
<a href="#main-content" class="skip-link">Skip to main content</a>
<?php require_once BASE_PATH . '/templates/nav.php'; ?>
