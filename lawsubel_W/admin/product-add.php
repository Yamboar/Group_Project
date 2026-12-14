<?php
require_once __DIR__ . '/includes/admin-auth-check.php';
require_once BASE_PATH . '/models/ProductModel.php';
require_once BASE_PATH . '/models/CategoryModel.php';

$productModel  = new ProductModel();
$categoryModel = new CategoryModel();
$errors        = [];

$storeMode = (($_GET['store'] ?? $_POST['store'] ?? '') === 'provisions');
$storeRoot = $storeMode ? $categoryModel->getBySlug('provisions-beverages') : false;
$storeIds  = $storeRoot ? $categoryModel->getTreeIds((int)$storeRoot['id']) : [];

$categories = $categoryModel->getAll();
if ($storeMode) {
    $allowed    = array_flip($storeIds);
    $categories = array_values(array_filter($categories, static fn(array $c): bool => isset($allowed[(int)$c['id']])));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $name    = sanitizeString($_POST['name'] ?? '', 200);
    $slug    = sanitizeString($_POST['slug'] ?? '', 220);
    $catId   = (int)($_POST['category_id'] ?? 0);

    if ($storeMode) {
        if (!in_array($catId, $storeIds, true)) {
            $errors['category_id'] = 'Please choose a category inside the Provisions Store.';
        }
    }

    if (mb_strlen($name) < 2) $errors['name'] = 'Product name is required.';
    if (empty($slug)) $slug = slugify($name);
    if (empty($slug)) {
        $errors['slug'] = 'Slug is required.';
    } elseif ($productModel->slugExists($slug)) {
        $errors['slug'] = 'This slug is already in use. Please choose another.';
    }

    $imagePath = null;
    if (!empty($_FILES['image']['name'])) {
        try {
            $imagePath = handleImageUpload($_FILES['image'], 'products');
        } catch (RuntimeException $e) {
            $errors['image'] = $e->getMessage();
        }
    }

    if (empty($errors)) {
        $productModel->create([
            'category_id'       => $catId ?: null,
            'name'              => $name,
            'slug'              => $slug,
            'short_description' => sanitizeString($_POST['short_description'] ?? '', 500),
            'description'       => sanitizeString($_POST['description'] ?? '', 5000),
            'price'             => $_POST['price'] !== '' ? $_POST['price'] : '',
            'sale_price'        => $_POST['sale_price'] !== '' ? $_POST['sale_price'] : '',
            'unit'              => sanitizeString($_POST['unit'] ?? '', 80),
            'currency'          => sanitizeString($_POST['currency'] ?? 'GHS', 10),
            'availability'      => in_array($_POST['availability'] ?? '', ['in_stock','out_of_stock','on_order']) ? $_POST['availability'] : 'in_stock',
            'image_path'        => $imagePath,
            'is_featured'       => isset($_POST['is_featured']) ? 1 : 0,
            'is_active'         => isset($_POST['is_active']) ? 1 : 0,
            'display_order'     => (int)($_POST['display_order'] ?? 0),
        ]);
        setFlash('success', 'Product "' . $name . '" added successfully.');
        redirect(BASE_URL . ($storeMode ? '/admin/provisions.php' : '/admin/products.php'));
    }
}

$adminPageTitle = $storeMode ? 'Add Provision Product' : 'Add Product';
$adminSection   = 'products';
require_once BASE_PATH . '/admin/includes/admin-header.php';
?>

<div class="admin-page-header">
    <h2 class="admin-page-header__title"><?php echo $storeMode ? 'Add Provision Product' : 'Add New Product'; ?></h2>
    <a href="<?php echo appUrl($storeMode ? 'admin/provisions.php' : 'admin/products.php'); ?>" class="btn btn--light btn--sm"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back</a>
</div>

<div class="admin-card">
    <?php if (!empty($errors)): ?>
    <div class="alert alert--error">Please fix the errors below and try again.</div>
    <?php endif; ?>

    <form method="POST" action="<?php echo appUrl('admin/product-add.php'); ?>" enctype="multipart/form-data" class="admin-form">
        <?php echo csrfField(); ?>
        <?php if ($storeMode): ?><input type="hidden" name="store" value="provisions"><?php endif; ?>

        <div class="form-row">
            <div class="form-group">
                <label for="input-name" class="form-label">Product Name <span class="form-required">*</span></label>
                <input type="text" id="input-name" name="name" class="form-control" value="<?php echo e($_POST['name'] ?? ''); ?>" required maxlength="200" placeholder="Product name">
                <?php if (isset($errors['name'])): ?><div class="form-error"><?php echo e($errors['name']); ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="input-slug" class="form-label">URL Slug <span class="form-required">*</span></label>
                <input type="text" id="input-slug" name="slug" class="form-control" value="<?php echo e($_POST['slug'] ?? ''); ?>" maxlength="220" placeholder="auto-generated-from-name">
                <div class="form-hint">Leave blank to auto-generate from name. Use lowercase letters, numbers, and hyphens only.</div>
                <?php if (isset($errors['slug'])): ?><div class="form-error"><?php echo e($errors['slug']); ?></div><?php endif; ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="category_id" class="form-label">Category</label>
                <select id="category_id" name="category_id" class="form-control">
                    <?php if (!$storeMode): ?><option value="">— No Category —</option><?php endif; ?>
                    <?php
                    $selectedCatId = isset($_POST['category_id'])
                        ? (int)$_POST['category_id']
                        : ($storeMode && $storeRoot ? (int)$storeRoot['id'] : 0);
                    ?>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo $selectedCatId === (int)$cat['id'] ? 'selected' : ''; ?>>
                        <?php echo !empty($cat['parent_id']) ? '— ' : ''; ?><?php echo e($cat['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($storeMode): ?>
                <div class="form-hint">Choose a subcategory so the product is grouped correctly in the Provisions Store.</div>
                <?php endif; ?>
                <?php if (isset($errors['category_id'])): ?><div class="form-error"><?php echo e($errors['category_id']); ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="availability" class="form-label">Availability</label>
                <select id="availability" name="availability" class="form-control">
                    <option value="in_stock" <?php echo ($_POST['availability'] ?? 'in_stock') === 'in_stock' ? 'selected' : ''; ?>>In Stock</option>
                    <option value="out_of_stock" <?php echo ($_POST['availability'] ?? '') === 'out_of_stock' ? 'selected' : ''; ?>>Out of Stock</option>
                    <option value="on_order" <?php echo ($_POST['availability'] ?? '') === 'on_order' ? 'selected' : ''; ?>>On Order</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="short_description" class="form-label">Short Description</label>
            <input type="text" id="short_description" name="short_description" class="form-control" value="<?php echo e($_POST['short_description'] ?? ''); ?>" maxlength="500" placeholder="Brief one-line description">
        </div>

        <div class="form-group">
            <label for="description" class="form-label">Full Description</label>
            <textarea id="description" name="description" class="form-control" rows="8" placeholder="Full product description..."><?php echo e($_POST['description'] ?? ''); ?></textarea>
        </div>

        <div class="form-row form-row--3">
            <div class="form-group">
                <label for="price" class="form-label">Price</label>
                <input type="number" id="price" name="price" class="form-control" value="<?php echo e($_POST['price'] ?? ''); ?>" step="0.01" min="0" placeholder="Leave blank = Contact for Price">
            </div>
            <div class="form-group">
                <label for="sale_price" class="form-label">Sale Price</label>
                <input type="number" id="sale_price" name="sale_price" class="form-control" value="<?php echo e($_POST['sale_price'] ?? ''); ?>" step="0.01" min="0">
            </div>
            <div class="form-group">
                <label for="currency" class="form-label">Currency</label>
                <select id="currency" name="currency" class="form-control">
                    <option value="GHS" <?php echo ($_POST['currency'] ?? 'GHS') === 'GHS' ? 'selected' : ''; ?>>GHS (Ghana Cedi)</option>
                    <option value="USD" <?php echo ($_POST['currency'] ?? '') === 'USD' ? 'selected' : ''; ?>>USD</option>
                    <option value="XOF" <?php echo ($_POST['currency'] ?? '') === 'XOF' ? 'selected' : ''; ?>>XOF (CFA Franc)</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="unit" class="form-label">Pack Size / Unit</label>
            <input type="text" id="unit" name="unit" class="form-control" value="<?php echo e($_POST['unit'] ?? ''); ?>" maxlength="80" placeholder="e.g. 5 kg bag, 1 L bottle, carton of 24">
            <div class="form-hint">Shown under the price on the storefront. Leave blank if the price is for a single item.</div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="display_order" class="form-label">Display Order</label>
                <input type="number" id="display_order" name="display_order" class="form-control" value="<?php echo e($_POST['display_order'] ?? '0'); ?>" min="0">
                <div class="form-hint">Lower numbers appear first.</div>
            </div>
            <div class="form-group" style="display:flex; align-items:flex-end; gap:1.5rem; padding-bottom:0.1rem;">
                <label class="form-check">
                    <input type="checkbox" name="is_featured" value="1" <?php echo isset($_POST['is_featured']) ? 'checked' : ''; ?>>
                    Featured product
                </label>
                <label class="form-check">
                    <input type="checkbox" name="is_active" value="1" <?php echo ($_SERVER['REQUEST_METHOD'] !== 'POST' || isset($_POST['is_active'])) ? 'checked' : ''; ?>>
                    Active (visible on website)
                </label>
            </div>
        </div>

        <div class="form-group">
            <label for="image" class="form-label">Product Image</label>
            <input type="file" id="image" name="image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="image-preview">
            <div class="form-hint">JPEG, PNG, WebP, or GIF. Max 5 MB.</div>
            <img id="image-preview" src="" alt="Image preview" class="image-preview">
            <?php if (isset($errors['image'])): ?><div class="form-error"><?php echo e($errors['image']); ?></div><?php endif; ?>
        </div>

        <div style="display:flex; gap:0.75rem; margin-top:1rem;">
            <button type="submit" class="btn btn--primary"><i class="fas fa-save" aria-hidden="true"></i> Save Product</button>
            <a href="<?php echo appUrl($storeMode ? 'admin/provisions.php' : 'admin/products.php'); ?>" class="btn btn--light">Cancel</a>
        </div>
    </form>
</div>

<?php require_once BASE_PATH . '/admin/includes/admin-footer.php'; ?>
