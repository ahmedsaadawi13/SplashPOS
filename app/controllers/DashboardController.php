<?php
// FILE: /app/controllers/DashboardController.php

/**
 * DashboardController
 * Handles dashboard and main statistics
 */
class DashboardController extends Controller {

    /**
     * Default index action
     */
    public function index() {
        $this->requireAuth();

        // Get user role and redirect to appropriate dashboard
        $role = getUserRole();

        if ($role === 'platform_admin') {
            $this->platformDashboard();
        } else {
            $this->tenantDashboard();
        }
    }

    /**
     * Platform admin dashboard
     */
    private function platformDashboard() {
        $tenantModel = $this->model('Tenant');
        $userModel = $this->model('User');

        // Get statistics
        $totalTenants = $tenantModel->count();

        $data = [
            'title' => 'Platform Dashboard',
            'total_tenants' => $totalTenants,
            'recent_tenants' => $tenantModel->getAll(10)
        ];

        $this->view('dashboard/platform', $data);
    }

    /**
     * Tenant dashboard
     */
    private function tenantDashboard() {
        $saleModel = $this->model('Sale');
        $productModel = $this->model('Product');
        $branchModel = $this->model('Branch');
        $userModel = $this->model('User');
        $saleItemModel = $this->model('SaleItem');

        // Get today's date
        $today = date('Y-m-d');
        $thisMonth = date('Y-m-01');

        // Get statistics
        $todayStats = $saleModel->getStats(null, $today, $today);
        $monthStats = $saleModel->getStats(null, $thisMonth, $today);

        // Get recent sales
        $recentSales = $saleModel->getAll(10);

        // Get top products
        $topProducts = $saleItemModel->getTopProducts(getTenantId(), 5);

        // Get low stock alerts
        $branches = $branchModel->getActive();
        $lowStockItems = [];
        $stockModel = $this->model('Stock');

        foreach ($branches as $branch) {
            $branchLowStock = $stockModel->getLowStock($branch['id']);
            if (!empty($branchLowStock)) {
                $lowStockItems = array_merge($lowStockItems, $branchLowStock);
            }
        }

        // Get counts
        $totalProducts = $productModel->count();
        $totalBranches = $branchModel->count();

        $data = [
            'title' => 'Dashboard',
            'today_stats' => $todayStats,
            'month_stats' => $monthStats,
            'recent_sales' => $recentSales,
            'top_products' => $topProducts,
            'low_stock_items' => array_slice($lowStockItems, 0, 10),
            'total_products' => $totalProducts,
            'total_branches' => $totalBranches
        ];

        $this->view('dashboard/index', $data);
    }
}
