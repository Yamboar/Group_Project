<?php
require_once __DIR__ . '/includes/admin-auth-check.php';
require_once BASE_PATH . '/models/ProductModel.php';
require_once BASE_PATH . '/models/ServiceModel.php';
require_once BASE_PATH . '/models/GalleryModel.php';
require_once BASE_PATH . '/models/ContactModel.php';

$productModel = new ProductModel();
$serviceModel = new ServiceModel();
$galleryModel = new GalleryModel();
$contactModel = new ContactModel();

$totalProducts    = $productModel->count();
$totalServices    = count($serviceModel->getAll());
$totalGallery     = $galleryModel->count();
$unreadMessages   = $contactModel->countUnread();
$totalMessages    = $contactModel->count();
$recentMessages   = $contactModel->getAll('', 5, 0);

$adminPageTitle = 'Dashboard';
$adminSection   = 'dashboard';
require_once BASE_PATH . '/admin/includes/admin-header.php';
?>

<?php renderFlash(); ?>

<div class="admin-page-header">
    <h2 class="admin-page-header__title">Dashboard</h2>
    <div class="admin-page-header__actions">
        <a href="<?php echo appUrl('admin/product-add.php'); ?>" class="btn btn--primary btn--sm">
            <i class="fas fa-plus" aria-hidden="true"></i> Add Product
        </a>
        <a href="<?php echo appUrl('admin/service-add.php'); ?>" class="btn btn--secondary btn--sm">
            <i class="fas fa-plus" aria-hidden="true"></i> Add Service
        </a>
    </div>
</div>

<!-- Stats -->
<div class="admin-stats" aria-label="Site statistics">
    <div class="admin-stat-card">
        <div class="admin-stat-card__icon"><i class="fas fa-box-open" aria-hidden="true"></i></div>
        <div class="admin-stat-card__value"><?php echo $totalProducts; ?></div>
        <div class="admin-stat-card__label">Total Products</div>
    </div>
    <div class="admin-stat-card">
        <div class="admin-stat-card__icon"><i class="fas fa-tools" aria-hidden="true"></i></div>
        <div class="admin-stat-card__value"><?php echo $totalServices; ?></div>
        <div class="admin-stat-card__label">Services</div>
    </div>
    <div class="admin-stat-card">
        <div class="admin-stat-card__icon"><i class="fas fa-images" aria-hidden="true"></i></div>
        <div class="admin-stat-card__value"><?php echo $totalGallery; ?></div>
        <div class="admin-stat-card__label">Gallery Images</div>
    </div>
    <div class="admin-stat-card<?php echo $unreadMessages > 0 ? ' admin-stat-card--alert' : ''; ?>">
        <div class="admin-stat-card__icon"><i class="fas fa-envelope" aria-hidden="true"></i></div>
        <div class="admin-stat-card__value"><?php echo $unreadMessages; ?></div>
        <div class="admin-stat-card__label">Unread Messages</div>
    </div>
</div>

<div style="display:grid; grid-template-columns:1fr; gap:1.5rem;">
    <style>@media(min-width:1024px){.dash-grid{grid-template-columns:1fr 300px !important;}}</style>
    <div class="dash-grid" style="display:grid; grid-template-columns:1fr; gap:1.5rem;">

        <!-- Recent Messages -->
        <div class="admin-card">
            <div class="admin-card__header">
                <h3 class="admin-card__title">
                    <i class="fas fa-envelope" style="margin-right:0.5rem; color:var(--color-primary);" aria-hidden="true"></i>
                    Recent Messages
                    <?php if ($unreadMessages > 0): ?>
                    <span class="badge badge--red" style="margin-left:0.5rem;"><?php echo $unreadMessages; ?> unread</span>
                    <?php endif; ?>
                </h3>
                <a href="<?php echo appUrl('admin/messages.php'); ?>" class="btn btn--light btn--sm">View All</a>
            </div>
            <?php if (!empty($recentMessages)): ?>
            <div class="table-responsive">
                <table class="admin-table recent-messages-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Subject</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentMessages as $msg): ?>
                        <tr class="<?php echo $msg['status'] === 'unread' ? 'row--unread' : ''; ?>">
                            <td><?php echo e($msg['name']); ?></td>
                            <td class="cell-truncate"><?php echo e($msg['subject']); ?></td>
                            <td><?php echo date('d M Y', strtotime($msg['created_at'])); ?></td>
                            <td>
                                <?php if ($msg['status'] === 'unread'): ?>
                                <span class="badge badge--blue">Unread</span>
                                <?php elseif ($msg['status'] === 'read'): ?>
                                <span class="badge badge--gray">Read</span>
                                <?php elseif ($msg['status'] === 'replied'): ?>
                                <span class="badge badge--green">Replied</span>
                                <?php else: ?>
                                <span class="badge badge--red">Spam</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?php echo appUrl('admin/message-view.php'); ?>?id=<?php echo $msg['id']; ?>" class="btn btn--light btn--xs">View</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p style="color:var(--color-text-light); font-size:0.875rem;">No messages yet.</p>
            <?php endif; ?>
        </div>

        <!-- Quick Links -->
        <div>
            <div class="admin-card">
                <div class="admin-card__header">
                    <h3 class="admin-card__title">Quick Links</h3>
                </div>
                <div style="display:flex; flex-direction:column; gap:0.5rem;">
                    <a href="<?php echo appUrl('admin/product-add.php'); ?>" class="btn btn--primary btn--full btn--sm">
                        <i class="fas fa-plus" aria-hidden="true"></i> Add Product
                    </a>
                    <a href="<?php echo appUrl('admin/service-add.php'); ?>" class="btn btn--secondary btn--full btn--sm">
                        <i class="fas fa-plus" aria-hidden="true"></i> Add Service
                    </a>
                    <a href="<?php echo appUrl('admin/gallery-add.php'); ?>" class="btn btn--light btn--full btn--sm">
                        <i class="fas fa-upload" aria-hidden="true"></i> Upload Gallery Image
                    </a>
                    <a href="<?php echo appUrl('admin/faqs.php'); ?>" class="btn btn--light btn--full btn--sm">
                        <i class="fas fa-question-circle" aria-hidden="true"></i> Manage FAQs
                    </a>
                    <a href="<?php echo appUrl('admin/settings.php'); ?>" class="btn btn--light btn--full btn--sm">
                        <i class="fas fa-cog" aria-hidden="true"></i> Site Settings
                    </a>
                    <hr style="border:none; border-top:1px solid var(--color-gray-200); margin:0.25rem 0;">
                    <a href="<?php echo appUrl(''); ?>" target="_blank" rel="noopener" class="btn btn--light btn--full btn--sm">
                        <i class="fas fa-external-link-alt" aria-hidden="true"></i> View Website
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once BASE_PATH . '/admin/includes/admin-footer.php'; ?>
