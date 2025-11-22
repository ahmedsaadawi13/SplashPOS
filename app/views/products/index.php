<!-- FILE: /app/views/products/index.php -->
<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="page-header">
    <h2>Products</h2>
    <?php if (hasRole(['tenant_admin', 'manager'])): ?>
    <a href="<?php echo APP_URL; ?>/products/create" class="btn btn-primary">Add Product</a>
    <?php endif; ?>
</div>

<div class="filter-section">
    <form method="GET" action="<?php echo APP_URL; ?>/products" class="filter-form">
        <div class="form-row">
            <div class="form-group">
                <input type="text" name="search" class="form-control" placeholder="Search products..."
                       value="<?php echo View::escape($filters['search']); ?>">
            </div>

            <div class="form-group">
                <select name="category_id" class="form-control">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>"
                            <?php echo $filters['category_id'] == $category['id'] ? 'selected' : ''; ?>>
                        <?php echo View::escape($category['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <select name="status" class="form-control">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $filters['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $filters['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>

            <button type="submit" class="btn btn-secondary">Filter</button>
            <a href="<?php echo APP_URL; ?>/products" class="btn btn-secondary">Clear</a>
        </div>
    </form>
</div>

<table class="table">
    <thead>
        <tr>
            <th>SKU</th>
            <th>Name</th>
            <th>Category</th>
            <th>Price</th>
            <th>Cost</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($products)): ?>
        <tr>
            <td colspan="7">No products found</td>
        </tr>
        <?php else: ?>
        <?php foreach ($products as $product): ?>
        <tr>
            <td><?php echo View::escape($product['sku']); ?></td>
            <td><?php echo View::escape($product['name']); ?></td>
            <td><?php echo View::escape($product['category_name'] ?? 'N/A'); ?></td>
            <td><?php echo View::formatCurrency($product['selling_price']); ?></td>
            <td><?php echo View::formatCurrency($product['cost_price']); ?></td>
            <td>
                <span class="badge badge-<?php echo $product['status']; ?>">
                    <?php echo View::escape($product['status']); ?>
                </span>
            </td>
            <td class="actions">
                <a href="<?php echo APP_URL; ?>/products/view/<?php echo $product['id']; ?>" class="btn btn-sm btn-info">View</a>
                <?php if (hasRole(['tenant_admin', 'manager'])): ?>
                <a href="<?php echo APP_URL; ?>/products/edit/<?php echo $product['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                <?php endif; ?>
                <?php if (isTenantAdmin()): ?>
                <a href="<?php echo APP_URL; ?>/products/delete/<?php echo $product['id']; ?>"
                   class="btn btn-sm btn-danger"
                   onclick="return confirm('Delete this product?')">Delete</a>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php if ($pagination['total_pages'] > 1): ?>
<div class="pagination">
    <?php
    $baseUrl = APP_URL . '/products';
    $queryParams = http_build_query(array_filter($filters));
    $baseUrl .= $queryParams ? '?' . $queryParams : '?';

    echo View::pagination(
        $pagination['total'],
        $pagination['per_page'],
        $pagination['current_page'],
        $baseUrl
    );
    ?>
</div>
<?php endif; ?>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
