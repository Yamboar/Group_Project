<?php
require_once __DIR__ . '/includes/admin-auth-check.php';
require_once BASE_PATH . '/models/ProductModel.php';

$productModel = new ProductModel();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action    = $_POST['action'] ?? '';
    $productId = (int)($_POST['product_id'] ?? 0);

    if ($productId > 0) {
        if ($action === 'delete') {
            $product = $productModel->getById($productId);
            if ($product) {
                if (!empty($product['image_path'])) deleteUploadedFile($product['image_path']);
                $productModel->delete($productId);
                setFlash('success', 'Product deleted successfully.');
            }
        } elseif ($action === 'toggle_active') {
            $product = $productModel->getById($productId);
            if ($product) {
                $productModel->update($productId, array_merge($product, ['is_active' => $product['is_active'] ? 0 : 1]));
                setFlash('success', 'Product status updated.');
            }
        }
    }
    redirect(BASE_URL . '/admin/products.php');
}

$currentPage = max(1, (int)($_GET['page'] ?? 1));
$search      = sanitizeString($_GET['search'] ?? '', 100);
$filters     = [];
if ($search) $filters['search'] = $search;

$total    = $productModel->count($filters);
$pager    = paginate($total, ADMIN_ITEMS_PER_PAGE, $currentPage);
$products = $productModel->getAll($filters, ADMIN_ITEMS_PER_PAGE, $pager['offset']);

$adminPageTitle = 'Products';
$adminSection   = 'products';
require_once BASE_PATH . '/admin/includes/admin-header.php';
?>

<?php renderFlash(); ?>

<div class="admin-page-header">
    <h2 class="admin-page-header__title">Products <span style="font-weight:400; color:var(--color-text-light);">(<?php echo $total; ?>)</span></h2>
    <div class="admin-page-header__actions">
        <a href="<?php echo appUrl('admin/product-add.php'); ?>" class="btn btn--primary btn--sm">
            <i class="fas fa-plus" aria-hidden="true"></i> Add Product
        </a>
    </div>
</div>

<!-- Search -->
<form method="GET" action="<?php echo appUrl('admin/products.php'); ?>" style="display:flex; gap:0.5rem; margin-bottom:1.25rem; max-width:400px;">
    <input type="search" name="search" value="<?php echo e($search); ?>" placeholder="Search products..." class="form-control" style="flex:1;">
    <button type="submit" class="btn btn--primary btn--sm"><i class="fas fa-search" aria-hidden="true"></i></button>
    <?php if ($search): ?><a href="<?php echo appUrl('admin/products.php'); ?>" class="btn btn--light btn--sm">Clear</a><?php endif; ?>
</form>

<div class="admin-card" style="padding:0;">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width:50px;"></th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Availability</th>
                    <th>Featured</th>
                    <th>Active</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                <tr><td colspan="8" style="text-align:center; color:var(--color-text-light); padding:2rem;">No products found.</td></tr>
                <?php endif; ?>
                <?php foreach ($products as $product): ?>
                <tr>
                    <td>
                        <img src="<?php echo e(uploadUrl($product['image_path'])); ?>"
                             alt=""
                             class="cell-thumbnail">
                    </td>
                    <td>
                        <strong><?php echo e($product['name']); ?></strong>
                        <div style="font-size:0.75rem; color:var(--color-text-light);"><?php echo e($product['slug']); ?></div>
                    </td>
                    <td><?php echo e($product['category_name'] ?? '—'); ?></td>
                    <td>
                        <strong><?php echo e(formatPrice(productPriceValue($product), $product['currency'])); ?></strong>
                        <?php if (!empty($product['unit'])): ?>
                        <div style="font-size:0.72rem; color:var(--color-text-light);"><?php echo e($product['unit']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($product['availability'] === 'in_stock'): ?>
                        <span class="badge badge--green">In Stock</span>
                        <?php elseif ($product['availability'] === 'out_of_stock'): ?>
                        <span class="badge badge--red">Out of Stock</span>
                        <?php else: ?>
                        <span class="badge badge--orange">On Order</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $product['is_featured'] ? '<span class="badge badge--blue">Yes</span>' : '<span class="badge badge--gray">No</span>'; ?></td>
                    <td><?php echo $product['is_active'] ? '<span class="badge badge--green">Active</span>' : '<span class="badge badge--gray">Inactive</span>'; ?></td>
                    <td>
                        <div class="actions">
                            <a href="<?php echo appUrl('admin/product-edit.php'); ?>?id=<?php echo $product['id']; ?>" class="btn btn--light btn--xs" title="Edit">
                                <i class="fas fa-edit" aria-hidden="true"></i>
                            </a>
                            <form method="POST" action="<?php echo appUrl('admin/products.php'); ?>" style="display:inline;">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <input type="hidden" name="action" value="toggle_active">
                                <button type="submit" class="btn btn--warning btn--xs" title="Toggle Active">
                                    <i class="fas fa-toggle-<?php echo $product['is_active'] ? 'on' : 'off'; ?>" aria-hidden="true"></i>
                                </button>
                            </form>
                            <form method="POST" action="<?php echo appUrl('admin/products.php'); ?>" style="display:inline;">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit"
                                        class="btn btn--danger btn--xs"
                                        data-confirm="Delete &quot;<?php echo e($product['name']); ?>&quot;? This cannot be undone."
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

<?php echo paginationLinks($pager, appUrl('admin/products.php') . ($search ? '?search=' . urlencode($search) : '')); ?>

<?php require_once BASE_PATH . '/admin/includes/admin-footer.php'; ?>
