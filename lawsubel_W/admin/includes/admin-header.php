<?php
require_once BASE_PATH . '/models/ContactModel.php';
$_contactModel  = new ContactModel();
$_unreadCount   = $_contactModel->countUnread();
$_adminSection  = $adminSection ?? '';
$_adminTitle    = $adminPageTitle ?? 'Admin';
$_adminUsername = $_SESSION['admin_username'] ?? 'Admin';
$_adminName     = $_SESSION['admin_name'] ?? 'Administrator';
$b              = BASE_URL;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($_adminTitle); ?> | Lawsubel CMS</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="<?php echo $b; ?>/assets/css/admin.css">
</head>
<body class="admin-body">
<div class="admin-wrapper">

<!-- ── Sidebar ──────────────────────────────────────────────── -->
<aside class="admin-sidebar" role="navigation" aria-label="Admin navigation">
    <div class="admin-sidebar__brand">
        <a href="<?php echo $b; ?>/admin/" class="admin-sidebar__brand-link">
            <img src="<?php echo $b; ?>/assets/images/logo-light.svg" alt="Lawsubel Enterprise" class="admin-sidebar__logo">
            <div>
                <div class="admin-sidebar__brand-text">Lawsubel CMS</div>
                <div class="admin-sidebar__brand-sub">Administration Panel</div>
            </div>
        </a>
    </div>

    <nav class="admin-nav">
        <div class="admin-nav__section-label">Main</div>

        <a href="<?php echo $b; ?>/admin/" class="admin-nav__link<?php echo $_adminSection === 'dashboard' ? ' admin-nav__link--active' : ''; ?>">
            <i class="fas fa-tachometer-alt" aria-hidden="true"></i>
            Dashboard
        </a>

        <div class="admin-nav__section-label">Content</div>

        <a href="<?php echo $b; ?>/admin/products.php" class="admin-nav__link<?php echo $_adminSection === 'products' ? ' admin-nav__link--active' : ''; ?>">
            <i class="fas fa-box-open" aria-hidden="true"></i>
            Products
        </a>

        <a href="<?php echo $b; ?>/admin/provisions.php" class="admin-nav__link<?php echo $_adminSection === 'provisions' ? ' admin-nav__link--active' : ''; ?>">
            <i class="fas fa-basket-shopping" aria-hidden="true"></i>
            Provisions Store
        </a>

        <a href="<?php echo $b; ?>/admin/categories.php" class="admin-nav__link<?php echo $_adminSection === 'categories' ? ' admin-nav__link--active' : ''; ?>">
            <i class="fas fa-tags" aria-hidden="true"></i>
            Categories
        </a>

        <a href="<?php echo $b; ?>/admin/services.php" class="admin-nav__link<?php echo $_adminSection === 'services' ? ' admin-nav__link--active' : ''; ?>">
            <i class="fas fa-tools" aria-hidden="true"></i>
            Services
        </a>

        <a href="<?php echo $b; ?>/admin/gallery.php" class="admin-nav__link<?php echo $_adminSection === 'gallery' ? ' admin-nav__link--active' : ''; ?>">
            <i class="fas fa-images" aria-hidden="true"></i>
            Gallery
        </a>

        <a href="<?php echo $b; ?>/admin/faqs.php" class="admin-nav__link<?php echo $_adminSection === 'faqs' ? ' admin-nav__link--active' : ''; ?>">
            <i class="fas fa-question-circle" aria-hidden="true"></i>
            FAQs
        </a>

        <div class="admin-nav__section-label">Communication</div>

        <a href="<?php echo $b; ?>/admin/messages.php" class="admin-nav__link<?php echo $_adminSection === 'messages' ? ' admin-nav__link--active' : ''; ?>">
            <i class="fas fa-envelope" aria-hidden="true"></i>
            Messages
            <?php if ($_unreadCount > 0): ?>
            <span class="admin-nav__badge" aria-label="<?php echo $_unreadCount; ?> unread"><?php echo $_unreadCount; ?></span>
            <?php endif; ?>
        </a>

        <div class="admin-nav__section-label">System</div>

        <a href="<?php echo $b; ?>/admin/settings.php" class="admin-nav__link<?php echo $_adminSection === 'settings' ? ' admin-nav__link--active' : ''; ?>">
            <i class="fas fa-cog" aria-hidden="true"></i>
            Settings
        </a>

        <a href="<?php echo $b; ?>/admin/change-password.php" class="admin-nav__link<?php echo $_adminSection === 'password' ? ' admin-nav__link--active' : ''; ?>">
            <i class="fas fa-key" aria-hidden="true"></i>
            Change Password
        </a>

        <a href="<?php echo $b; ?>/" class="admin-nav__link" target="_blank" rel="noopener" aria-label="View public website (opens in new tab)">
            <i class="fas fa-external-link-alt" aria-hidden="true"></i>
            View Website
        </a>

        <a href="<?php echo $b; ?>/admin/logout.php" class="admin-nav__link" style="color:rgba(255,100,100,0.7);" aria-label="Log out">
            <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
            Logout
        </a>
    </nav>
</aside>

<!-- ── Topbar ────────────────────────────────────────────────── -->
<header class="admin-topbar" role="banner">
    <div class="admin-topbar__left">
        <button class="admin-sidebar-toggle" aria-label="Toggle sidebar" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>
        <h1 class="admin-topbar__title"><?php echo e($_adminTitle); ?></h1>
    </div>
    <div class="admin-topbar__right">
        <div class="admin-topbar__user">
            <i class="fas fa-user-circle" aria-hidden="true"></i>
            <span><?php echo e($_adminName); ?></span>
        </div>
        <a href="<?php echo $b; ?>/admin/logout.php" class="btn btn--light btn--sm" aria-label="Log out">
            <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
        </a>
    </div>
</header>

<!-- ── Main Content starts here ─────────────────────────────── -->
<main class="admin-main" id="admin-main-content">
