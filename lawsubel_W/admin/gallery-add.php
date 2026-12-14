<?php
require_once __DIR__ . '/includes/admin-auth-check.php';
require_once BASE_PATH . '/models/GalleryModel.php';

$galleryModel = new GalleryModel();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    if (empty($_FILES['image']['name'])) {
        $errors['image'] = 'An image file is required.';
    } else {
        try {
            $imagePath = handleImageUpload($_FILES['image'], 'gallery');
        } catch (RuntimeException $e) {
            $errors['image'] = $e->getMessage();
        }
    }

    if (empty($errors)) {
        $galleryModel->create([
            'title'         => sanitizeString($_POST['title'] ?? '', 200),
            'caption'       => sanitizeString($_POST['caption'] ?? '', 500),
            'image_path'    => $imagePath,
            'category'      => sanitizeString($_POST['category'] ?? '', 80),
            'is_featured'   => isset($_POST['is_featured']) ? 1 : 0,
            'is_active'     => isset($_POST['is_active']) ? 1 : 0,
            'display_order' => (int)($_POST['display_order'] ?? 0),
        ]);
        setFlash('success', 'Gallery image uploaded successfully.');
        redirect(BASE_URL . '/admin/gallery.php');
    }
}

$adminPageTitle = 'Upload Gallery Image';
$adminSection   = 'gallery';
require_once BASE_PATH . '/admin/includes/admin-header.php';
?>

<div class="admin-page-header">
    <h2 class="admin-page-header__title">Upload Gallery Image</h2>
    <a href="<?php echo appUrl('admin/gallery.php'); ?>" class="btn btn--light btn--sm"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back</a>
</div>

<div class="admin-card">
    <?php if (!empty($errors)): ?><div class="alert alert--error">Please fix the errors below.</div><?php endif; ?>

    <form method="POST" action="<?php echo appUrl('admin/gallery-add.php'); ?>" enctype="multipart/form-data" class="admin-form">
        <?php echo csrfField(); ?>

        <div class="form-group">
            <label for="image" class="form-label">Image File <span class="form-required">*</span></label>
            <input type="file"
                   id="image"
                   name="image"
                   class="form-control"
                   accept="image/jpeg,image/png,image/webp,image/gif"
                   data-preview="image-preview"
                   required>
            <div class="form-hint">JPEG, PNG, WebP, or GIF. Max 5 MB. MIME type is validated server-side.</div>
            <img id="image-preview" src="" alt="Preview" class="image-preview">
            <?php if (isset($errors['image'])): ?><div class="form-error"><?php echo e($errors['image']); ?></div><?php endif; ?>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="title" class="form-label">Title</label>
                <input type="text" id="title" name="title" class="form-control" value="<?php echo e($_POST['title'] ?? ''); ?>" maxlength="200" placeholder="Image title (optional)">
            </div>
            <div class="form-group">
                <label for="category" class="form-label">Category</label>
                <input type="text" id="category" name="category" class="form-control" value="<?php echo e($_POST['category'] ?? ''); ?>" maxlength="80" placeholder="e.g. Borehole Drilling, Equipment">
            </div>
        </div>

        <div class="form-group">
            <label for="caption" class="form-label">Caption</label>
            <textarea id="caption" name="caption" class="form-control" rows="3" maxlength="500" placeholder="Optional image caption..."><?php echo e($_POST['caption'] ?? ''); ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="display_order" class="form-label">Display Order</label>
                <input type="number" id="display_order" name="display_order" class="form-control" value="<?php echo e($_POST['display_order'] ?? '0'); ?>" min="0">
            </div>
            <div class="form-group" style="display:flex; align-items:flex-end; gap:1.5rem; padding-bottom:0.1rem;">
                <label class="form-check">
                    <input type="checkbox" name="is_featured" value="1" <?php echo isset($_POST['is_featured']) ? 'checked' : ''; ?>> Featured on homepage
                </label>
                <label class="form-check">
                    <input type="checkbox" name="is_active" value="1" <?php echo ($_SERVER['REQUEST_METHOD'] !== 'POST' || isset($_POST['is_active'])) ? 'checked' : ''; ?>> Active (visible)
                </label>
            </div>
        </div>

        <div style="display:flex; gap:0.75rem; margin-top:1rem;">
            <button type="submit" class="btn btn--primary"><i class="fas fa-upload" aria-hidden="true"></i> Upload Image</button>
            <a href="<?php echo appUrl('admin/gallery.php'); ?>" class="btn btn--light">Cancel</a>
        </div>
    </form>
</div>

<?php require_once BASE_PATH . '/admin/includes/admin-footer.php'; ?>
