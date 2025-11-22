<?php
// FILE: /app/controllers/SaleController.php

/**
 * SaleController
 * Handles POS and sales management
 */
class SaleController extends Controller {

    /**
     * POS screen
     */
    public function pos() {
        $this->requireRole(['tenant_admin', 'manager', 'cashier']);

        // Get user's branches
        $userModel = $this->model('User');
        $branches = $userModel->getUserBranches(getUserId());

        if (empty($branches)) {
            $this->setFlash('error', 'You are not assigned to any branch');
            $this->redirect('dashboard');
        }

        // Get selected branch or use first available
        $selectedBranchId = $_GET['branch_id'] ?? $branches[0]['id'];

        $productModel = $this->model('Product');
        $customerModel = $this->model('Customer');

        $data = [
            'title' => 'Point of Sale',
            'branches' => $branches,
            'selected_branch_id' => $selectedBranchId,
            'csrf_token' => $this->generateCSRF()
        ];

        $this->view('sales/pos', $data);
    }

    /**
     * Search products for POS (AJAX)
     */
    public function searchProducts() {
        $this->requireRole(['tenant_admin', 'manager', 'cashier']);

        $search = $_GET['q'] ?? '';
        $branchId = $_GET['branch_id'] ?? '';

        if (empty($search)) {
            $this->json([]);
        }

        $productModel = $this->model('Product');
        $stockModel = $this->model('Stock');

        // Search by name, SKU, or barcode
        $filters = [
            'search' => $search,
            'status' => 'active'
        ];

        $products = $productModel->getAllWithCategory(20, 0, $filters);

        // Add stock info
        foreach ($products as &$product) {
            $stock = $stockModel->getProductStock($product['id'], $branchId);
            $product['stock'] = $stock['current_quantity'] ?? 0;
        }

        $this->json($products);
    }

    /**
     * Process sale
     */
    public function process() {
        $this->requireRole(['tenant_admin', 'manager', 'cashier']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('sales/pos');
        }

        $this->validateCSRF();

        $branchId = $_POST['branch_id'] ?? '';
        $customerId = $_POST['customer_id'] ?? null;
        $items = json_decode($_POST['items'] ?? '[]', true);
        $paymentMethod = $_POST['payment_method'] ?? 'cash';
        $amountPaid = floatval($_POST['amount_paid'] ?? 0);

        // Validate
        if (empty($branchId) || empty($items)) {
            $this->json(['success' => false, 'message' => 'Invalid sale data'], 400);
        }

        // Check subscription limit
        $saleModel = $this->model('Sale');
        $currentMonthlyInvoices = $saleModel->countMonthlyInvoices(getTenantId());
        $limitCheck = checkSubscriptionLimit(getTenantId(), 'invoices', $currentMonthlyInvoices);

        if (!$limitCheck['allowed']) {
            $this->json(['success' => false, 'message' => $limitCheck['message']], 403);
        }

        // Calculate totals
        $subtotal = 0;
        $taxAmount = 0;
        $saleItems = [];

        $productModel = $this->model('Product');
        $stockModel = $this->model('Stock');

        foreach ($items as $item) {
            $product = $productModel->find($item['product_id']);

            if (!$product) {
                $this->json(['success' => false, 'message' => 'Product not found'], 400);
            }

            // Check stock
            $stockCheck = checkStockAvailability($item['product_id'], $branchId, $item['quantity']);
            if (!$stockCheck['available']) {
                $this->json(['success' => false, 'message' => $stockCheck['message']], 400);
            }

            $quantity = $item['quantity'];
            $unitPrice = $product['selling_price'];
            $taxRate = $product['tax_rate'] ?? 0;
            $itemTax = calculateTax($unitPrice * $quantity, $taxRate);
            $lineTotal = ($unitPrice * $quantity) + $itemTax;

            $saleItems[] = [
                'product_id' => $product['id'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'tax_rate' => $taxRate,
                'tax_amount' => $itemTax,
                'discount_amount' => 0,
                'line_total' => $lineTotal
            ];

            $subtotal += $unitPrice * $quantity;
            $taxAmount += $itemTax;
        }

        $total = $subtotal + $taxAmount;
        $change = $amountPaid - $total;

        // Create sale
        $invoiceNumber = generateInvoiceNumber('INV');

        $saleData = [
            'tenant_id' => getTenantId(),
            'branch_id' => $branchId,
            'customer_id' => $customerId ?: null,
            'invoice_number' => $invoiceNumber,
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'discount_amount' => 0,
            'total' => $total,
            'payment_method' => $paymentMethod,
            'amount_paid' => $amountPaid,
            'change_amount' => $change,
            'status' => 'completed',
            'cashier_id' => getUserId()
        ];

        $saleId = $saleModel->createWithItems($saleData, $saleItems);

        if ($saleId) {
            logActivity('sale_create', "Created sale: {$invoiceNumber}");
            $this->json([
                'success' => true,
                'message' => 'Sale completed successfully',
                'sale_id' => $saleId,
                'invoice_number' => $invoiceNumber,
                'total' => $total,
                'change' => $change
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to create sale'], 500);
        }
    }

    /**
     * List sales
     */
    public function index() {
        $this->requireAuth();

        $saleModel = $this->model('Sale');
        $branchModel = $this->model('Branch');

        // Get filters
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $perPage = ITEMS_PER_PAGE;
        $offset = ($page - 1) * $perPage;

        $filters = [
            'branch_id' => $_GET['branch_id'] ?? '',
            'date_from' => $_GET['date_from'] ?? '',
            'date_to' => $_GET['date_to'] ?? '',
            'status' => $_GET['status'] ?? '',
            'search' => $_GET['search'] ?? ''
        ];

        $sales = $saleModel->getAll($perPage, $offset, $filters);
        $total = $saleModel->countAll($filters);

        $data = [
            'title' => 'Sales',
            'sales' => $sales,
            'branches' => $branchModel->getActive(),
            'filters' => $filters,
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'total_pages' => ceil($total / $perPage)
            ]
        ];

        $this->view('sales/index', $data);
    }

    /**
     * View sale details
     */
    public function view($id) {
        $this->requireAuth();

        $saleModel = $this->model('Sale');
        $sale = $saleModel->getWithItems($id);

        if (!$sale) {
            $this->setFlash('error', 'Sale not found');
            $this->redirect('sales');
        }

        $data = [
            'title' => 'Sale Details',
            'sale' => $sale
        ];

        $this->view('sales/view', $data);
    }
}
