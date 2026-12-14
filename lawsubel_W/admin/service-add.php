<?php
require_once __DIR__ . '/includes/admin-auth-check.php';
require_once BASE_PATH . '/models/ServiceModel.php';

$serviceModel = new ServiceModel();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $name = sanitizeString($_POST['name'] ?? '', 200);
    $slug = sanitizeString($_POST['slug'] ?? '', 220);
    if (empty($slug)) $slug = slugify($name);
    if (mb_strlen($name) < 2) $errors['name'] = 'Service name is required.';
    if (empty($slug)) {
        $errors['slug'] = 'Slug is required.';
    } elseif ($serviceModel->slugExists($slug)) {
        $errors['slug'] = 'This slug is already in use. Please choose another.';
    }

    $imagePath = null;
    if (!empty($_FILES['image']['name'])) {
        try {
            $imagePath = handleImageUpload($_FILES['image'], 'services');
        } catch (RuntimeException $e) {
            $errors['image'] = $e->getMessage();
        }
    }

    if (empty($errors)) {
        $id = $serviceModel->create([
            'name'              => $name,
            'slug'              => $slug,
            'short_description' => sanitizeString($_POST['short_description'] ?? '', 500),
            'description'       => sanitizeString($_POST['description'] ?? '', 5000),
            'price_info'        => sanitizeString($_POST['price_info'] ?? '', 300),
            'icon_class'        => sanitizeString($_POST['icon_class'] ?? '', 80),
            'is_featured'       => isset($_POST['is_featured']) ? 1 : 0,
            'is_active'         => isset($_POST['is_active']) ? 1 : 0,
            'display_order'     => (int)($_POST['display_order'] ?? 0),
            'cta_text'          => sanitizeString($_POST['cta_text'] ?? 'Request This Service', 100),
        ]);
        if ($imagePath) $serviceModel->updateImage($id, $imagePath);
        setFlash('success', 'Service "' . $name . '" added.');
        redirect(BASE_URL . '/admin/services.php');
    }
}

$adminPageTitle = 'Add Service';
$adminSection   = 'services';
require_once BASE_PATH . '/admin/includes/admin-header.php';
?>

<div class="admin-page-header">
    <h2 class="admin-page-header__title">Add New Service</h2>
    <a href="<?php echo appUrl('admin/services.php'); ?>" class="btn btn--light btn--sm"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back</a>
</div>

<div class="admin-card">
    <?php if (!empty($errors)): ?><div class="alert alert--error">Please fix the errors below.</div><?php endif; ?>

    <form method="POST" action="<?php echo appUrl('admin/service-add.php'); ?>" enctype="multipart/form-data" class="admin-form">
        <?php echo csrfField(); ?>

        <div class="form-row">
            <div class="form-group">
                <label for="input-name" class="form-label">Service Name <span class="form-required">*</span></label>
                <input type="text" id="input-name" name="name" class="form-control" value="<?php echo e($_POST['name'] ?? ''); ?>" required maxlength="200">
                <?php if (isset($errors['name'])): ?><div class="form-error"><?php echo e($errors['name']); ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="input-slug" class="form-label">Slug</label>
                <input type="text" id="input-slug" name="slug" class="form-control" value="<?php echo e($_POST['slug'] ?? ''); ?>" maxlength="220" placeholder="auto-generated">
                <?php if (isset($errors['slug'])): ?><div class="form-error"><?php echo e($errors['slug']); ?></div><?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="short_description" class="form-label">Short Description</label>
            <input type="text" id="short_description" name="short_description" class="form-control" value="<?php echo e($_POST['short_description'] ?? ''); ?>" maxlength="500">
        </div>

        <div class="form-group">
            <label for="description" class="form-label">Full Description</label>
            <textarea id="description" name="description" class="form-control" rows="8"><?php echo e($_POST['description'] ?? ''); ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="price_info" class="form-label">Price Info</label>
                <input type="text" id="price_info" name="price_info" class="form-control" value="<?php echo e($_POST['price_info'] ?? ''); ?>" maxlength="300" placeholder="e.g. Contact us for a quotation">
            </div>
            <div class="form-group">
                <label for="icon_class" class="form-label">Font Awesome Icon Class</label>
                <input type="text" id="icon_class" name="icon_class" class="form-control" value="<?php echo e($_POST['icon_class'] ?? ''); ?>" maxlength="80" placeholder="e.g. fas fa-tint">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="cta_text" class="form-label">CTA Button Text</label>
                <input type="text" id="cta_text" name="cta_text" class="form-control" value="<?php echo e($_POST['cta_text'] ?? 'Request This Service'); ?>" maxlength="100">
            </div>
            <div class="form-group">
                <label for="display_order" class="form-label">Display Order</label>
                <input type="number" id="display_order" name="display_order" class="form-control" value="<?php echo e($_POST['display_order'] ?? '0'); ?>" min="0">
            </div>
        </div>

        <div class="form-group" style="display:flex; gap:1.5rem; align-items:center;">
            <label class="form-check">
                <input type="checkbox" name="is_featured" value="1" <?php echo isset($_POST['is_featured']) ? 'checked' : ''; ?>> Featured
            </label>
            <label class="form-check">
                <input type="checkbox" name="is_active" value="1" <?php echo ($_SERVER['REQUEST_METHOD'] !== 'POST' || isset($_POST['is_active'])) ? 'checked' : ''; ?>> Active
            </label>
        </div>

        <div class="form-group">
            <label for="image" class="form-label">Service Image</label>
            <input type="file" id="image" name="image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="image-preview">
            <img id="image-preview" src="" alt="" class="image-preview">
            <?php if (isset($errors['image'])): ?><div class="form-error"><?php echo e($errors['image']); ?></div><?php endif; ?>
        </div>

        <div style="display:flex; gap:0.75rem;">
            <button type="submit" class="btn btn--primary"><i class="fas fa-save" aria-hidden="true"></i> Save Service</button>
            <a href="<?php echo appUrl('admin/services.php'); ?>" class="btn btn--light">Cancel</a>
        </div>
    </form>
</div>

<?php require_once BASE_PATH . '/admin/includes/admin-footer.php'; ?>
