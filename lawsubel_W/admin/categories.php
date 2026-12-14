<?php
require_once __DIR__ . '/includes/admin-auth-check.php';
require_once BASE_PATH . '/models/CategoryModel.php';

$categoryModel = new CategoryModel();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = sanitizeString($_POST['name'] ?? '', 120);
        $slug = sanitizeString($_POST['slug'] ?? '', 130);
        if (empty($slug)) $slug = slugify($name);
        if (mb_strlen($name) < 2) {
            $errors['name'] = 'Category name is required.';
        } elseif (empty($slug)) {
            $errors['slug'] = 'Slug is required.';
        } elseif ($categoryModel->slugExists($slug)) {
            $errors['slug'] = 'This slug is already in use. Please choose another.';
        } else {
            $categoryModel->create([
                'name'          => $name,
                'slug'          => $slug,
                'description'   => sanitizeString($_POST['description'] ?? '', 500),
                'parent_id'     => (int)($_POST['parent_id'] ?? 0) ?: null,
                'display_order' => (int)($_POST['display_order'] ?? 0),
                'is_active'     => isset($_POST['is_active']) ? 1 : 0,
            ]);
            setFlash('success', 'Category created.');
            redirect(BASE_URL . '/admin/categories.php');
        }
    } elseif ($action === 'delete') {
        $catId = (int)($_POST['category_id'] ?? 0);
        if ($catId > 0) {
            $count  = $categoryModel->getTreeProductCount($catId);
            $childs = $categoryModel->hasChildren($catId);
            if ($childs) {
                setFlash('error', 'Cannot delete: this category has subcategories. Delete or move them first.');
            } elseif ($count > 0) {
                setFlash('error', 'Cannot delete: this category has ' . $count . ' product(s). Reassign or delete them first.');
            } else {
                $categoryModel->delete($catId);
                setFlash('success', 'Category deleted.');
            }
        }
        redirect(BASE_URL . '/admin/categories.php');
    } elseif ($action === 'toggle_active') {
        $catId = (int)($_POST['category_id'] ?? 0);
        $cat   = $categoryModel->getById($catId);
        if ($cat) {
            $categoryModel->update($catId, array_merge($cat, ['is_active' => $cat['is_active'] ? 0 : 1]));
            setFlash('success', 'Category status updated.');
        }
        redirect(BASE_URL . '/admin/categories.php');
    }
}

$categories     = $categoryModel->getAll();
$parentOptions  = $categoryModel->getTopLevel(false);
$categoryById   = [];
foreach ($categories as $categoryRow) $categoryById[(int)$categoryRow['id']] = $categoryRow;
$adminPageTitle = 'Categories';
$adminSection   = 'categories';
require_once BASE_PATH . '/admin/includes/admin-header.php';
?>

<?php renderFlash(); ?>

<div class="admin-page-header">
    <h2 class="admin-page-header__title">Categories</h2>
</div>

<!-- Add Category Form -->
<div class="admin-card">
    <div class="admin-card__header">
        <h3 class="admin-card__title">Add New Category</h3>
    </div>
    <form method="POST" action="<?php echo appUrl('admin/categories.php'); ?>" class="admin-form">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="create">
        <div class="form-row">
            <div class="form-group">
                <label for="input-name" class="form-label">Name <span class="form-required">*</span></label>
                <input type="text" id="input-name" name="name" class="form-control" value="<?php echo e($_POST['name'] ?? ''); ?>" required maxlength="120" placeholder="Category name">
                <?php if (isset($errors['name'])): ?><div class="form-error"><?php echo e($errors['name']); ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="input-slug" class="form-label">Slug</label>
                <input type="text" id="input-slug" name="slug" class="form-control" value="<?php echo e($_POST['slug'] ?? ''); ?>" maxlength="130" placeholder="auto-generated">
                <?php if (isset($errors['slug'])): ?><div class="form-error"><?php echo e($errors['slug']); ?></div><?php endif; ?>
            </div>
        </div>
        <div class="form-row form-row--3">
            <div class="form-group">
                <label for="parent_id" class="form-label">Parent Category</label>
                <select id="parent_id" name="parent_id" class="form-control">
                    <option value="">— None (top level) —</option>
                    <?php foreach ($parentOptions as $parent): ?>
                    <option value="<?php echo (int)$parent['id']; ?>" <?php echo (int)($_POST['parent_id'] ?? 0) === (int)$parent['id'] ? 'selected' : ''; ?>>
                        <?php echo e($parent['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-hint">Use a parent to nest items, e.g. Foodstuff under Provisions.</div>
            </div>
            <div class="form-group">
                <label for="description" class="form-label">Description</label>
                <input type="text" id="description" name="description" class="form-control" value="<?php echo e($_POST['description'] ?? ''); ?>" maxlength="500" placeholder="Optional description">
            </div>
            <div class="form-group">
                <label for="display_order" class="form-label">Display Order</label>
                <input type="number" id="display_order" name="display_order" class="form-control" value="<?php echo e($_POST['display_order'] ?? '0'); ?>" min="0">
            </div>
        </div>
        <label class="form-check" style="margin-bottom:1rem;">
            <input type="checkbox" name="is_active" value="1" <?php echo ($_SERVER['REQUEST_METHOD'] !== 'POST' || isset($_POST['is_active'])) ? 'checked' : ''; ?>> Active
        </label>
        <button type="submit" class="btn btn--primary btn--sm"><i class="fas fa-plus" aria-hidden="true"></i> Add Category</button>
    </form>
</div>

<!-- Categories Table -->
<div class="admin-card" style="padding:0;">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Parent</th>
                    <th>Slug</th>
                    <th>Products</th>
                    <th>Order</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($categories)): ?>
                <tr><td colspan="7" style="text-align:center; color:var(--color-text-light); padding:2rem;">No categories yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($categories as $cat): ?>
                <tr>
                    <td><strong><?php echo e($cat['name']); ?></strong></td>
                    <td><?php echo !empty($cat['parent_id']) && isset($categoryById[(int)$cat['parent_id']]) ? e($categoryById[(int)$cat['parent_id']]['name']) : '<span style="color:var(--color-text-light);">—</span>'; ?></td>
                    <td style="font-size:0.8rem; color:var(--color-text-light);"><?php echo e($cat['slug']); ?></td>
                    <td><?php echo $categoryModel->getTreeProductCount((int)$cat['id']); ?></td>
                    <td><?php echo $cat['display_order']; ?></td>
                    <td><?php echo $cat['is_active'] ? '<span class="badge badge--green">Active</span>' : '<span class="badge badge--gray">Inactive</span>'; ?></td>
                    <td>
                        <div class="actions">
                            <form method="POST" action="<?php echo appUrl('admin/categories.php'); ?>" style="display:inline;">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                                <input type="hidden" name="action" value="toggle_active">
                                <button type="submit" class="btn btn--warning btn--xs" title="Toggle Active">
                                    <i class="fas fa-toggle-<?php echo $cat['is_active'] ? 'on' : 'off'; ?>" aria-hidden="true"></i>
                                </button>
                            </form>
                            <form method="POST" action="<?php echo appUrl('admin/categories.php'); ?>" style="display:inline;">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit"
                                        class="btn btn--danger btn--xs"
                                        data-confirm="Delete category &quot;<?php echo e($cat['name']); ?>&quot;?"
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
