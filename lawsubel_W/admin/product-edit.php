<?php
require_once __DIR__ . '/includes/admin-auth-check.php';
require_once BASE_PATH . '/models/ProductModel.php';
require_once BASE_PATH . '/models/CategoryModel.php';

$productModel  = new ProductModel();
$categoryModel = new CategoryModel();
$productId     = (int)($_GET['id'] ?? 0);
$product       = $productId ? $productModel->getById($productId) : false;

if (!$product) {
    setFlash('error', 'Product not found.');
    redirect(BASE_URL . '/admin/products.php');
}

$storeMode = (($_GET['store'] ?? $_POST['store'] ?? '') === 'provisions');
$storeRoot = $storeMode ? $categoryModel->getBySlug('provisions-beverages') : false;
$storeIds  = $storeRoot ? $categoryModel->getTreeIds((int)$storeRoot['id']) : [];
if ($storeMode && !in_array((int)$product['category_id'], $storeIds, true)) {
    // The product is not part of the provisions store, so use the normal editor.
    $storeMode = false;
}
$storeQuery = $storeMode ? '&store=provisions' : '';
$backUrl    = $storeMode ? appUrl('admin/provisions.php') : appUrl('admin/products.php');

$categories = $categoryModel->getAll();
if ($storeMode) {
    $allowed    = array_flip($storeIds);
    $categories = array_values(array_filter($categories, static fn(array $c): bool => isset($allowed[(int)$c['id']])));
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    // Handle image deletion
    if (!empty($_POST['delete_extra_image'])) {
        $imageId = (int)$_POST['delete_extra_image'];
        $img = $productModel->deleteImage($imageId);
        if ($img) deleteUploadedFile($img['image_path']);
        redirect(BASE_URL . '/admin/product-edit.php?id=' . $productId . $storeQuery);
    }

    $name    = sanitizeString($_POST['name'] ?? '', 200);
    $slug    = sanitizeString($_POST['slug'] ?? '', 220);

    if (mb_strlen($name) < 2) $errors['name'] = 'Product name is required.';
    if (empty($slug)) $slug = slugify($name);
    if (empty($slug)) {
        $errors['slug'] = 'Slug is required.';
    } elseif ($productModel->slugExists($slug, $productId)) {
        $errors['slug'] = 'This slug is already in use. Please choose another.';
    }

    $catId = (int)($_POST['category_id'] ?? 0);
    if ($storeMode && !in_array($catId, $storeIds, true)) {
        $errors['category_id'] = 'Please choose a category inside the Provisions Store.';
    }

    // Handle image upload
    $newImagePath = null;
    if (!empty($_FILES['image']['name'])) {
        try {
            $newImagePath = handleImageUpload($_FILES['image'], 'products');
        } catch (RuntimeException $e) {
            $errors['image'] = $e->getMessage();
        }
    }

    if (empty($errors)) {
        $productModel->update($productId, [
            'category_id'       => $catId ?: null,
            'name'              => $name,
            'slug'              => $slug,
            'short_description' => sanitizeString($_POST['short_description'] ?? '', 500),
            'description'       => sanitizeString($_POST['description'] ?? '', 5000),
            'price'             => $_POST['price'],
            'sale_price'        => $_POST['sale_price'],
            'unit'              => sanitizeString($_POST['unit'] ?? '', 80),
            'currency'          => sanitizeString($_POST['currency'] ?? 'GHS', 10),
            'availability'      => in_array($_POST['availability'] ?? '', ['in_stock','out_of_stock','on_order']) ? $_POST['availability'] : 'in_stock',
            'is_featured'       => isset($_POST['is_featured']) ? 1 : 0,
            'is_active'         => isset($_POST['is_active']) ? 1 : 0,
            'display_order'     => (int)($_POST['display_order'] ?? 0),
        ]);

        if ($newImagePath) {
            if (!empty($product['image_path'])) deleteUploadedFile($product['image_path']);
            $productModel->updateImage($productId, $newImagePath);
        }

        // Additional image upload
        if (!empty($_FILES['extra_image']['name'])) {
            try {
                $extraPath = handleImageUpload($_FILES['extra_image'], 'products');
                $productModel->addImage($productId, $extraPath, sanitizeString($_POST['extra_image_alt'] ?? '', 200));
            } catch (RuntimeException $e) {
                // non-fatal
            }
        }

        setFlash('success', 'Product updated successfully.');
        if ($storeMode) {
            redirect(BASE_URL . '/admin/provisions.php');
        }
        redirect(BASE_URL . '/admin/product-edit.php?id=' . $productId);
    }

    $product = array_merge($product, $_POST, [
        'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
        'is_active'   => isset($_POST['is_active']) ? 1 : 0,
    ]);
}

$additionalImages = $productModel->getImages($productId);
$adminPageTitle   = $storeMode ? 'Edit Provision Product' : 'Edit Product';
$adminSection     = $storeMode ? 'provisions' : 'products';
require_once BASE_PATH . '/admin/includes/admin-header.php';
?>

<div class="admin-page-header">
    <h2 class="admin-page-header__title"><?php echo $storeMode ? 'Edit Provision Product' : 'Edit Product'; ?></h2>
    <a href="<?php echo $backUrl; ?>" class="btn btn--light btn--sm"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back</a>
</div>

<?php renderFlash(); ?>

<div class="admin-card">
    <?php if (!empty($errors)): ?>
    <div class="alert alert--error">Please fix the errors below.</div>
    <?php endif; ?>

    <form method="POST" action="<?php echo appUrl('admin/product-edit.php'); ?>?id=<?php echo $productId; ?><?php echo $storeQuery; ?>" enctype="multipart/form-data" class="admin-form">
        <?php echo csrfField(); ?>
        <?php if ($storeMode): ?><input type="hidden" name="store" value="provisions"><?php endif; ?>

        <div class="form-row">
            <div class="form-group">
                <label for="input-name" class="form-label">Product Name <span class="form-required">*</span></label>
                <input type="text" id="input-name" name="name" class="form-control" value="<?php echo e($product['name']); ?>" required maxlength="200">
                <?php if (isset($errors['name'])): ?><div class="form-error"><?php echo e($errors['name']); ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="input-slug" class="form-label">URL Slug <span class="form-required">*</span></label>
                <input type="text" id="input-slug" name="slug" class="form-control" value="<?php echo e($product['slug']); ?>" maxlength="220">
                <?php if (isset($errors['slug'])): ?><div class="form-error"><?php echo e($errors['slug']); ?></div><?php endif; ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="category_id" class="form-label">Category</label>
                <select id="category_id" name="category_id" class="form-control">
                    <?php if (!$storeMode): ?><option value="">— No Category —</option><?php endif; ?>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo (int)$product['category_id'] === (int)$cat['id'] ? 'selected' : ''; ?>>
                        <?php echo !empty($cat['parent_id']) ? '— ' : ''; ?><?php echo e($cat['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($storeMode): ?>
                <div class="form-hint">Products can be moved between Provisions Store subcategories at any time.</div>
                <?php endif; ?>
                <?php if (isset($errors['category_id'])): ?><div class="form-error"><?php echo e($errors['category_id']); ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="availability" class="form-label">Availability</label>
                <select id="availability" name="availability" class="form-control">
                    <option value="in_stock" <?php echo $product['availability'] === 'in_stock' ? 'selected' : ''; ?>>In Stock</option>
                    <option value="out_of_stock" <?php echo $product['availability'] === 'out_of_stock' ? 'selected' : ''; ?>>Out of Stock</option>
                    <option value="on_order" <?php echo $product['availability'] === 'on_order' ? 'selected' : ''; ?>>On Order</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="short_description" class="form-label">Short Description</label>
            <input type="text" id="short_description" name="short_description" class="form-control" value="<?php echo e($product['short_description']); ?>" maxlength="500">
        </div>

        <div class="form-group">
            <label for="description" class="form-label">Full Description</label>
            <textarea id="description" name="description" class="form-control" rows="8"><?php echo e($product['description']); ?></textarea>
        </div>

        <div class="form-row form-row--3">
            <div class="form-group">
                <label for="price" class="form-label">Price</label>
                <input type="number" id="price" name="price" class="form-control" value="<?php echo e($product['price']); ?>" step="0.01" min="0">
            </div>
            <div class="form-group">
                <label for="sale_price" class="form-label">Sale Price</label>
                <input type="number" id="sale_price" name="sale_price" class="form-control" value="<?php echo e($product['sale_price']); ?>" step="0.01" min="0">
            </div>
            <div class="form-group">
                <label for="currency" class="form-label">Currency</label>
                <select id="currency" name="currency" class="form-control">
                    <option value="GHS" <?php echo $product['currency'] === 'GHS' ? 'selected' : ''; ?>>GHS</option>
                    <option value="USD" <?php echo $product['currency'] === 'USD' ? 'selected' : ''; ?>>USD</option>
                    <option value="XOF" <?php echo $product['currency'] === 'XOF' ? 'selected' : ''; ?>>XOF</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="unit" class="form-label">Pack Size / Unit</label>
            <input type="text" id="unit" name="unit" class="form-control" value="<?php echo e($product['unit'] ?? ''); ?>" maxlength="80" placeholder="e.g. 5 kg bag, 1 L bottle, carton of 24">
            <div class="form-hint">Shown under the price on the storefront.</div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="display_order" class="form-label">Display Order</label>
                <input type="number" id="display_order" name="display_order" class="form-control" value="<?php echo e($product['display_order']); ?>" min="0">
            </div>
            <div class="form-group" style="display:flex; align-items:flex-end; gap:1.5rem;">
                <label class="form-check">
                    <input type="checkbox" name="is_featured" value="1" <?php echo $product['is_featured'] ? 'checked' : ''; ?>>
                    Featured
                </label>
                <label class="form-check">
                    <input type="checkbox" name="is_active" value="1" <?php echo $product['is_active'] ? 'checked' : ''; ?>>
                    Active
                </label>
            </div>
        </div>

        <!-- Current Image -->
        <div class="form-group">
            <label class="form-label">Main Image</label>
            <?php if (!empty($product['image_path'])): ?>
            <div class="current-image-wrap">
                <img src="<?php echo e(uploadUrl($product['image_path'])); ?>" alt="Current image" class="current-image">
                <span style="font-size:0.8rem; color:var(--color-text-light);">Current image</span>
            </div>
            <?php endif; ?>
            <input type="file" id="image" name="image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="image-preview">
            <div class="form-hint">Upload a new image to replace the current one.</div>
            <img id="image-preview" src="" alt="" class="image-preview">
            <?php if (isset($errors['image'])): ?><div class="form-error"><?php echo e($errors['image']); ?></div><?php endif; ?>
        </div>

        <div style="display:flex; gap:0.75rem; margin-top:1rem;">
            <button type="submit" class="btn btn--primary"><i class="fas fa-save" aria-hidden="true"></i> Save Changes</button>
            <a href="<?php echo $backUrl; ?>" class="btn btn--light">Cancel</a>
        </div>
    </form>
</div>

<!-- Additional Images -->
<div class="admin-card" style="margin-top:1.5rem;">
    <div class="admin-card__header">
        <h3 class="admin-card__title">Additional Images</h3>
    </div>

    <?php if (!empty($additionalImages)): ?>
    <div style="display:flex; flex-wrap:wrap; gap:1rem; margin-bottom:1.5rem;">
        <?php foreach ($additionalImages as $img): ?>
        <div style="text-align:center;">
            <img src="<?php echo e(uploadUrl($img['image_path'])); ?>"
                 alt="<?php echo e($img['alt_text']); ?>"
                 style="width:100px; height:80px; object-fit:cover; border-radius:var(--radius-md); border:1px solid var(--color-gray-200);">
            <form method="POST" action="<?php echo appUrl('admin/product-edit.php'); ?>?id=<?php echo $productId; ?><?php echo $storeQuery; ?>" style="margin-top:0.3rem;">
                <?php echo csrfField(); ?>
                <input type="hidden" name="delete_extra_image" value="<?php echo $img['id']; ?>">
                <button type="submit" class="btn btn--danger btn--xs" data-confirm="Remove this image?">
                    <i class="fas fa-trash" aria-hidden="true"></i>
                </button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="<?php echo appUrl('admin/product-edit.php'); ?>?id=<?php echo $productId; ?><?php echo $storeQuery; ?>" enctype="multipart/form-data" class="admin-form">
        <?php echo csrfField(); ?>
        <div class="form-row">
            <div class="form-group">
                <label for="extra_image" class="form-label">Add Another Image</label>
                <input type="file" id="extra_image" name="extra_image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="extra-preview">
                <img id="extra-preview" src="" alt="" class="image-preview">
            </div>
            <div class="form-group">
                <label for="extra_image_alt" class="form-label">Alt Text</label>
                <input type="text" id="extra_image_alt" name="extra_image_alt" class="form-control" placeholder="Image description">
            </div>
        </div>
        <button type="submit" class="btn btn--secondary btn--sm">
            <i class="fas fa-upload" aria-hidden="true"></i> Upload Image
        </button>
    </form>
</div>

<?php require_once BASE_PATH . '/admin/includes/admin-footer.php'; ?>
