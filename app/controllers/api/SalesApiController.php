<?php
// FILE: /app/controllers/api/SalesApiController.php

/**
 * SalesApiController
 * REST API for creating sales from external systems
 */
class SalesApiController extends Controller {

    private $apiKey;
    private $tenantId;

    /**
     * Constructor - authenticate API request
     */
    public function __construct() {
        parent::__construct();

        // Get API key from header
        $headers = getallheaders();
        $apiKeyValue = $headers['X-API-KEY'] ?? $headers['X-Api-Key'] ?? '';

        if (empty($apiKeyValue)) {
            $this->json(['error' => 'API key required'], 401);
        }

        // Validate API key
        $apiKeyModel = $this->model('ApiKey');
        $this->apiKey = $apiKeyModel->findByKey($apiKeyValue);

        if (!$this->apiKey) {
            $this->json(['error' => 'Invalid API key'], 401);
        }

        $this->tenantId = $this->apiKey['tenant_id'];

        // Update last used
        $apiKeyModel->updateLastUsed($this->apiKey['id']);

        // Set tenant context
        $_SESSION['tenant_id'] = $this->tenantId;
    }

    /**
     * Create sale
     * POST /api/sales
     */
    public function create() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['error' => 'Method not allowed'], 405);
        }

        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input) {
            $this->json(['error' => 'Invalid JSON'], 400);
        }

        $branchId = $input['branch_id'] ?? '';
        $items = $input['items'] ?? [];
        $customerInfo = $input['customer'] ?? [];
        $paymentMethod = $input['payment_method'] ?? 'other';
        $externalReference = $input['external_reference'] ?? '';

        // Validate required fields
        if (empty($branchId) || empty($items)) {
            $this->json(['error' => 'branch_id and items are required'], 400);
        }

        // Validate branch belongs to tenant
        $branchModel = $this->model('Branch');
        $branchModel->setTenantId($this->tenantId);
        $branch = $branchModel->find($branchId);

        if (!$branch) {
            $this->json(['error' => 'Branch not found'], 404);
        }

        // Find or create customer
        $customerId = null;
        if (!empty($customerInfo)) {
            $customerModel = $this->model('Customer');
            $customerModel->setTenantId($this->tenantId);

            if (!empty($customerInfo['phone'])) {
                $customer = $customerModel->findByPhone($customerInfo['phone']);
                if (!$customer) {
                    $customerId = $customerModel->create([
                        'name' => $customerInfo['name'] ?? 'API Customer',
                        'phone' => $customerInfo['phone'],
                        'email' => $customerInfo['email'] ?? null
                    ]);
                } else {
                    $customerId = $customer['id'];
                }
            }
        }

        // Process items
        $productModel = $this->model('Product');
        $productModel->setTenantId($this->tenantId);

        $subtotal = 0;
        $taxAmount = 0;
        $saleItems = [];

        foreach ($items as $item) {
            // Find product by ID or SKU
            if (!empty($item['product_id'])) {
                $product = $productModel->find($item['product_id']);
            } elseif (!empty($item['product_sku'])) {
                $product = $productModel->findBySKU($item['product_sku']);
            } else {
                $this->json(['error' => 'product_id or product_sku required for each item'], 400);
            }

            if (!$product) {
                $this->json(['error' => 'Product not found: ' . ($item['product_id'] ?? $item['product_sku'])], 404);
            }

            $quantity = $item['quantity'] ?? 1;

            // Check stock availability
            $stockCheck = checkStockAvailability($product['id'], $branchId, $quantity);
            if (!$stockCheck['available']) {
                $this->json(['error' => $stockCheck['message']], 400);
            }

            // Use provided unit price or product's selling price
            $unitPrice = isset($item['unit_price']) ? floatval($item['unit_price']) : $product['selling_price'];

            // Validate unit price if provided
            if (isset($item['unit_price']) && abs($unitPrice - $product['selling_price']) > 0.01) {
                // Price differs - could log warning but proceed
            }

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

        // Create sale
        $invoiceNumber = generateInvoiceNumber('INV');

        $saleData = [
            'tenant_id' => $this->tenantId,
            'branch_id' => $branchId,
            'customer_id' => $customerId,
            'invoice_number' => $invoiceNumber,
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'discount_amount' => 0,
            'total' => $total,
            'payment_method' => $paymentMethod,
            'amount_paid' => $total,
            'change_amount' => 0,
            'status' => 'completed',
            'external_reference' => $externalReference,
            'cashier_id' => 1 // Use a system user for API sales
        ];

        $saleModel = $this->model('Sale');
        $saleModel->setTenantId($this->tenantId);

        $saleId = $saleModel->createWithItems($saleData, $saleItems);

        if ($saleId) {
            logActivity('api_sale_create', "Created sale via API: {$invoiceNumber}", 1, $this->tenantId);

            $this->json([
                'success' => true,
                'message' => 'Sale created successfully',
                'data' => [
                    'sale_id' => $saleId,
                    'invoice_number' => $invoiceNumber,
                    'subtotal' => $subtotal,
                    'tax_amount' => $taxAmount,
                    'total' => $total
                ]
            ], 201);
        } else {
            $this->json(['error' => 'Failed to create sale'], 500);
        }
    }
}
