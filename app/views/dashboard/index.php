<!-- FILE: /app/views/dashboard/index.php -->
<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="dashboard">
    <h2>Dashboard</h2>

    <div class="stats-grid">
        <div class="stat-card">
            <h3>Today's Sales</h3>
            <p class="stat-value"><?php echo View::formatCurrency($today_stats['total_revenue'] ?? 0); ?></p>
            <p class="stat-label"><?php echo $today_stats['total_sales'] ?? 0; ?> invoices</p>
        </div>

        <div class="stat-card">
            <h3>This Month</h3>
            <p class="stat-value"><?php echo View::formatCurrency($month_stats['total_revenue'] ?? 0); ?></p>
            <p class="stat-label"><?php echo $month_stats['total_sales'] ?? 0; ?> invoices</p>
        </div>

        <div class="stat-card">
            <h3>Products</h3>
            <p class="stat-value"><?php echo $total_products; ?></p>
            <p class="stat-label">Total products</p>
        </div>

        <div class="stat-card">
            <h3>Branches</h3>
            <p class="stat-value"><?php echo $total_branches; ?></p>
            <p class="stat-label">Active branches</p>
        </div>
    </div>

    <div class="dashboard-grid">
        <div class="dashboard-section">
            <h3>Recent Sales</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Branch</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_sales)): ?>
                    <tr>
                        <td colspan="5">No sales found</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($recent_sales as $sale): ?>
                    <tr>
                        <td><?php echo View::escape($sale['invoice_number']); ?></td>
                        <td><?php echo View::escape($sale['branch_name']); ?></td>
                        <td><?php echo View::formatDate($sale['sale_date'], 'Y-m-d H:i'); ?></td>
                        <td><?php echo View::formatCurrency($sale['total']); ?></td>
                        <td><span class="badge badge-<?php echo $sale['status']; ?>"><?php echo View::escape($sale['status']); ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="dashboard-section">
            <h3>Top Selling Products</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Qty Sold</th>
                        <th>Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($top_products)): ?>
                    <tr>
                        <td colspan="3">No data available</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($top_products as $product): ?>
                    <tr>
                        <td><?php echo View::escape($product['name']); ?></td>
                        <td><?php echo View::formatNumber($product['total_quantity'], 0); ?></td>
                        <td><?php echo View::formatCurrency($product['total_revenue']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (!empty($low_stock_items)): ?>
    <div class="dashboard-section alert-section">
        <h3>Low Stock Alerts</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>SKU</th>
                    <th>Current Stock</th>
                    <th>Reorder Level</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($low_stock_items as $item): ?>
                <tr class="warning">
                    <td><?php echo View::escape($item['product_name']); ?></td>
                    <td><?php echo View::escape($item['sku']); ?></td>
                    <td><?php echo $item['current_quantity']; ?></td>
                    <td><?php echo $item['reorder_level']; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
