<?php
require_once __DIR__ . '/includes/admin-auth-check.php';
require_once BASE_PATH . '/models/ProductModel.php';
require_once BASE_PATH . '/models/CategoryModel.php';

$productModel  = new ProductModel();
$categoryModel = new CategoryModel();

$storeRoot = $categoryModel->getBySlug('provisions-beverages');
$storeIds  = $storeRoot ? $categoryModel->getTreeIds((int)$storeRoot['id']) : [];
$storeSubs = $storeRoot ? $categoryModel->getChildren((int)$storeRoot['id']) : [];

// Handle status / delete actions, restricted to products inside the store tree.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action    = $_POST['action'] ?? '';
    $productId = (int)($_POST['product_id'] ?? 0);
    $product   = $productId ? $productModel->getById($productId) : false;

    if ($product && in_array((int)$product['category_id'], $storeIds, true)) {
        if ($action === 'delete') {
            if (!empty($product['image_path'])) deleteUploadedFile($product['image_path']);
            $productModel->delete($productId);
            setFlash('success', 'Provision product deleted.');
        } elseif ($action === 'toggle_active') {
            $productModel->update($productId, array_merge($product, ['is_active' => $product['is_active'] ? 0 : 1]));
            setFlash('success', 'Product status updated.');
        }
    }
    redirect(BASE_URL . '/admin/provisions.php');
}

$currentPage    = max(1, (int)($_GET['page'] ?? 1));
$search         = sanitizeString($_GET['search'] ?? '', 100);
$categoryFilter = (int)($_GET['category'] ?? 0);
$storeSubIds    = array_map(static fn(array $sub): int => (int)$sub['id'], $storeSubs);
if ($categoryFilter && !in_array($categoryFilter, $storeSubIds, true)) $categoryFilter = 0;

$filters = ['category_ids' => $categoryFilter ? [$categoryFilter] : $storeIds];
if ($search !== '') $filters['search'] = $search;

$total    = $productModel->count($filters);
$pager    = paginate($total, ADMIN_ITEMS_PER_PAGE, $currentPage);
$products = $productModel->getAll($filters, ADMIN_ITEMS_PER_PAGE, $pager['offset']);

$stats = [
    'total'      => $productModel->count(['category_ids' => $storeIds]),
    'active'     => $productModel->count(['category_ids' => $storeIds, 'active_only' => true]),
    'out_stock'  => $productModel->count(['category_ids' => $storeIds, 'availability' => 'out_of_stock']),
    'categories' => count($storeSubs),
];

$adminPageTitle = 'Provisions Store';
$adminSection   = 'provisions';
require_once BASE_PATH . '/admin/includes/admin-header.php';
?>

<?php renderFlash(); ?>

<div class="admin-page-header">
    <div>
        <h2 class="admin-page-header__title">Provisions Store <span style="font-weight:400; color:var(--color-text-light);">(<?php echo $stats['total']; ?>)</span></h2>
        <p style="font-size:0.83rem; color:var(--color-text-light); margin-top:0.2rem;">Manage the foodstuffs, drinks, wine and household items shown on the public store.</p>
    </div>
    <div class="admin-page-header__actions">
        <a href="<?php echo appUrl('provisions.php'); ?>" class="btn btn--light btn--sm" target="_blank" rel="noopener">
            <i class="fas fa-external-link-alt" aria-hidden="true"></i> View Store
        </a>
        <a href="<?php echo appUrl('admin/product-add.php'); ?>?store=provisions" class="btn btn--primary btn--sm">
            <i class="fas fa-plus" aria-hidden="true"></i> Add Provision Product
        </a>
    </div>
</div>

<div class="admin-stats">
    <div class="admin-stat-card">
        <div class="admin-stat-card__icon"><i class="fas fa-basket-shopping" aria-hidden="true"></i></div>
        <div>
            <div class="admin-stat-card__value"><?php echo $stats['total']; ?></div>
            <div class="admin-stat-card__label">All store products</div>
        </div>
    </div>
    <div class="admin-stat-card">
        <div class="admin-stat-card__icon"><i class="fas fa-eye" aria-hidden="true"></i></div>
        <div>
            <div class="admin-stat-card__value"><?php echo $stats['active']; ?></div>
            <div class="admin-stat-card__label">Visible on website</div>
        </div>
    </div>
    <div class="admin-stat-card<?php echo $stats['out_stock'] > 0 ? ' admin-stat-card--alert' : ''; ?>">
        <div class="admin-stat-card__icon"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i></div>
        <div>
            <div class="admin-stat-card__value"><?php echo $stats['out_stock']; ?></div>
            <div class="admin-stat-card__label">Out of stock</div>
        </div>
    </div>
    <div class="admin-stat-card">
        <div class="admin-stat-card__icon"><i class="fas fa-layer-group" aria-hidden="true"></i></div>
        <div>
            <div class="admin-stat-card__value"><?php echo $stats['categories']; ?></div>
            <div class="admin-stat-card__label">Store categories</div>
        </div>
    </div>
</div>

<?php if (!$storeRoot): ?>
<div class="alert alert--error">The Provisions &amp; Beverages category could not be found. Restore the <code>provisions-beverages</code> category in Categories to manage the store.</div>
<?php endif; ?>

<!-- Filters -->
<form method="GET" action="<?php echo appUrl('admin/provisions.php'); ?>" style="display:flex; flex-wrap:wrap; gap:0.5rem; margin-bottom:1.25rem; max-width:680px;">
    <input type="search" name="search" value="<?php echo e($search); ?>" placeholder="Search provision products..." class="form-control" style="flex:1; min-width:180px;">
    <select name="category" class="form-control" style="max-width:220px;">
        <option value="">All store categories</option>
        <?php foreach ($storeSubs as $sub): ?>
        <option value="<?php echo (int)$sub['id']; ?>" <?php echo $categoryFilter === (int)$sub['id'] ? 'selected' : ''; ?>>— <?php echo e($sub['name']); ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn--primary btn--sm"><i class="fas fa-filter" aria-hidden="true"></i> Filter</button>
    <?php if ($search !== '' || $categoryFilter): ?>
    <a href="<?php echo appUrl('admin/provisions.php'); ?>" class="btn btn--light btn--sm">Clear</a>
    <?php endif; ?>
</form>

<div class="admin-card" style="padding:0;">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width:50px;"></th>
                    <th>Product</th>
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
                <tr><td colspan="8" style="text-align:center; color:var(--color-text-light); padding:2rem;">No provision products found. <a href="<?php echo appUrl('admin/product-add.php'); ?>?store=provisions">Add your first product</a>.</td></tr>
                <?php endif; ?>
                <?php foreach ($products as $product): ?>
                <tr>
                    <td>
                        <img src="<?php echo e(uploadUrl($product['image_path'])); ?>" alt="" class="cell-thumbnail">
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
                            <a href="<?php echo appUrl('admin/product-edit.php'); ?>?id=<?php echo $product['id']; ?>&store=provisions" class="btn btn--light btn--xs" title="Edit">
                                <i class="fas fa-edit" aria-hidden="true"></i>
                            </a>
                            <form method="POST" action="<?php echo appUrl('admin/provisions.php'); ?>" style="display:inline;">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <input type="hidden" name="action" value="toggle_active">
                                <button type="submit" class="btn btn--warning btn--xs" title="Toggle Active">
                                    <i class="fas fa-toggle-<?php echo $product['is_active'] ? 'on' : 'off'; ?>" aria-hidden="true"></i>
                                </button>
                            </form>
                            <form method="POST" action="<?php echo appUrl('admin/provisions.php'); ?>" style="display:inline;">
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

<?php
$paginationBase = appUrl('admin/provisions.php');
$paginationParams = array_filter([
    'search'   => $search,
    'category' => $categoryFilter ?: '',
]);
if ($paginationParams) $paginationBase .= '?' . http_build_query($paginationParams);
echo paginationLinks($pager, $paginationBase);
?>

<?php require_once BASE_PATH . '/admin/includes/admin-footer.php'; ?>
