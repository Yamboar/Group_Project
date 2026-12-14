<?php
require_once __DIR__ . '/includes/admin-auth-check.php';
require_once BASE_PATH . '/models/ServiceModel.php';

$serviceModel = new ServiceModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action    = $_POST['action'] ?? '';
    $serviceId = (int)($_POST['service_id'] ?? 0);

    if ($serviceId > 0) {
        if ($action === 'delete') {
            $svc = $serviceModel->getById($serviceId);
            if ($svc) {
                if (!empty($svc['image_path'])) deleteUploadedFile($svc['image_path']);
                $serviceModel->delete($serviceId);
                setFlash('success', 'Service deleted.');
            }
        } elseif ($action === 'toggle_active') {
            $svc = $serviceModel->getById($serviceId);
            if ($svc) {
                $serviceModel->update($serviceId, array_merge($svc, ['is_active' => $svc['is_active'] ? 0 : 1]));
                setFlash('success', 'Service status updated.');
            }
        }
    }
    redirect(BASE_URL . '/admin/services.php');
}

$services       = $serviceModel->getAll();
$adminPageTitle = 'Services';
$adminSection   = 'services';
require_once BASE_PATH . '/admin/includes/admin-header.php';
?>

<?php renderFlash(); ?>

<div class="admin-page-header">
    <h2 class="admin-page-header__title">Services</h2>
    <a href="<?php echo appUrl('admin/service-add.php'); ?>" class="btn btn--primary btn--sm"><i class="fas fa-plus" aria-hidden="true"></i> Add Service</a>
</div>

<div class="admin-card" style="padding:0;">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width:50px;"></th>
                    <th>Name</th>
                    <th>Price Info</th>
                    <th>Featured</th>
                    <th>Active</th>
                    <th>Order</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($services)): ?>
                <tr><td colspan="7" style="text-align:center; padding:2rem; color:var(--color-text-light);">No services found.</td></tr>
                <?php endif; ?>
                <?php foreach ($services as $svc): ?>
                <tr>
                    <td>
                        <div style="width:44px; height:44px; background:var(--color-primary-light); border-radius:50%; display:flex; align-items:center; justify-content:center; color:var(--color-primary);">
                            <i class="<?php echo e($svc['icon_class'] ?: 'fas fa-cog'); ?>" aria-hidden="true"></i>
                        </div>
                    </td>
                    <td>
                        <strong><?php echo e($svc['name']); ?></strong>
                        <div style="font-size:0.75rem; color:var(--color-text-light);"><?php echo e($svc['slug']); ?></div>
                    </td>
                    <td style="font-size:0.85rem;"><?php echo e($svc['price_info'] ?? '—'); ?></td>
                    <td><?php echo $svc['is_featured'] ? '<span class="badge badge--blue">Yes</span>' : '<span class="badge badge--gray">No</span>'; ?></td>
                    <td><?php echo $svc['is_active'] ? '<span class="badge badge--green">Active</span>' : '<span class="badge badge--gray">Inactive</span>'; ?></td>
                    <td><?php echo $svc['display_order']; ?></td>
                    <td>
                        <div class="actions">
                            <a href="<?php echo appUrl('admin/service-edit.php'); ?>?id=<?php echo $svc['id']; ?>" class="btn btn--light btn--xs" title="Edit">
                                <i class="fas fa-edit" aria-hidden="true"></i>
                            </a>
                            <form method="POST" action="<?php echo appUrl('admin/services.php'); ?>" style="display:inline;">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="service_id" value="<?php echo $svc['id']; ?>">
                                <input type="hidden" name="action" value="toggle_active">
                                <button type="submit" class="btn btn--warning btn--xs" title="Toggle Active">
                                    <i class="fas fa-toggle-<?php echo $svc['is_active'] ? 'on' : 'off'; ?>" aria-hidden="true"></i>
                                </button>
                            </form>
                            <form method="POST" action="<?php echo appUrl('admin/services.php'); ?>" style="display:inline;">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="service_id" value="<?php echo $svc['id']; ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit"
                                        class="btn btn--danger btn--xs"
                                        data-confirm="Delete &quot;<?php echo e($svc['name']); ?>&quot;?"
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
