<?php
require_once __DIR__ . '/includes/admin-auth-check.php';
require_once BASE_PATH . '/models/GalleryModel.php';

$galleryModel = new GalleryModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action  = $_POST['action'] ?? '';
    $itemId  = (int)($_POST['item_id'] ?? 0);

    if ($itemId > 0) {
        if ($action === 'delete') {
            $item = $galleryModel->delete($itemId);
            if ($item) deleteUploadedFile($item['image_path']);
            setFlash('success', 'Gallery item deleted.');
        } elseif ($action === 'toggle_active') {
            $item = $galleryModel->getById($itemId);
            if ($item) {
                $galleryModel->update($itemId, array_merge($item, ['is_active' => $item['is_active'] ? 0 : 1]));
                setFlash('success', 'Status updated.');
            }
        } elseif ($action === 'toggle_featured') {
            $item = $galleryModel->getById($itemId);
            if ($item) {
                $galleryModel->update($itemId, array_merge($item, ['is_featured' => $item['is_featured'] ? 0 : 1]));
                setFlash('success', 'Featured status updated.');
            }
        }
    }
    redirect(BASE_URL . '/admin/gallery.php');
}

$items          = $galleryModel->getAll(false);
$adminPageTitle = 'Gallery';
$adminSection   = 'gallery';
require_once BASE_PATH . '/admin/includes/admin-header.php';
?>

<?php renderFlash(); ?>

<div class="admin-page-header">
    <h2 class="admin-page-header__title">Gallery <span style="font-weight:400; color:var(--color-text-light);">(<?php echo count($items); ?>)</span></h2>
    <a href="<?php echo appUrl('admin/gallery-add.php'); ?>" class="btn btn--primary btn--sm"><i class="fas fa-upload" aria-hidden="true"></i> Upload Image</a>
</div>

<div class="admin-card" style="padding:0;">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width:70px;"></th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Featured</th>
                    <th>Active</th>
                    <th>Order</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                <tr><td colspan="7" style="text-align:center; padding:2rem; color:var(--color-text-light);">No gallery images yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td>
                        <img src="<?php echo e(uploadUrl($item['image_path'])); ?>"
                             alt="<?php echo e($item['title'] ?? ''); ?>"
                             class="cell-thumbnail">
                    </td>
                    <td><?php echo e($item['title'] ?? '—'); ?></td>
                    <td><?php echo e($item['category'] ?? '—'); ?></td>
                    <td><?php echo $item['is_featured'] ? '<span class="badge badge--blue">Yes</span>' : '<span class="badge badge--gray">No</span>'; ?></td>
                    <td><?php echo $item['is_active'] ? '<span class="badge badge--green">Active</span>' : '<span class="badge badge--gray">Inactive</span>'; ?></td>
                    <td><?php echo $item['display_order']; ?></td>
                    <td>
                        <div class="actions">
                            <form method="POST" action="<?php echo appUrl('admin/gallery.php'); ?>" style="display:inline;">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                <input type="hidden" name="action" value="toggle_active">
                                <button type="submit" class="btn btn--warning btn--xs" title="Toggle Active">
                                    <i class="fas fa-toggle-<?php echo $item['is_active'] ? 'on' : 'off'; ?>" aria-hidden="true"></i>
                                </button>
                            </form>
                            <form method="POST" action="<?php echo appUrl('admin/gallery.php'); ?>" style="display:inline;">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                <input type="hidden" name="action" value="toggle_featured">
                                <button type="submit" class="btn btn--light btn--xs" title="Toggle Featured">
                                    <i class="fas fa-star" style="color:<?php echo $item['is_featured'] ? '#d97706' : 'var(--color-gray-400)'; ?>;" aria-hidden="true"></i>
                                </button>
                            </form>
                            <form method="POST" action="<?php echo appUrl('admin/gallery.php'); ?>" style="display:inline;">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit"
                                        class="btn btn--danger btn--xs"
                                        data-confirm="Delete this gallery image?"
                                        title="Delete">
                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once BASE_PATH . '/admin/includes/admin-footer.php'; ?>
