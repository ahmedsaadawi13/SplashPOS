<?php
// FILE: /app/controllers/api/ProductsApiController.php

/**
 * ProductsApiController
 * REST API for products
 */
class ProductsApiController extends Controller {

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
     * List products
     * GET /api/products
     */
    public function index() {
        $productModel = $this->model('Product');
        $productModel->setTenantId($this->tenantId);

        // Get query parameters
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 20;
        $perPage = min($perPage, 100); // Max 100 per page
        $offset = ($page - 1) * $perPage;

        $filters = [
            'category_id' => $_GET['category_id'] ?? '',
            'search' => $_GET['search'] ?? '',
            'barcode' => $_GET['barcode'] ?? '',
            'sku' => $_GET['sku'] ?? '',
            'status' => 'active'
        ];

        // Special handling for barcode/sku direct lookup
        if (!empty($filters['barcode'])) {
            $product = $productModel->findByBarcode($filters['barcode']);
            $this->json([
                'success' => true,
                'data' => $product ? [$product] : [],
                'total' => $product ? 1 : 0
            ]);
        }

        if (!empty($filters['sku'])) {
            $product = $productModel->findBySKU($filters['sku']);
            $this->json([
                'success' => true,
                'data' => $product ? [$product] : [],
                'total' => $product ? 1 : 0
            ]);
        }

        $products = $productModel->getAllWithCategory($perPage, $offset, $filters);
        $total = $productModel->countWithFilters($filters);

        $this->json([
            'success' => true,
            'data' => $products,
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'total_pages' => ceil($total / $perPage)
            ]
        ]);
    }

    /**
     * Get single product
     * GET /api/products/{id}
     */
    public function show($id) {
        $productModel = $this->model('Product');
        $productModel->setTenantId($this->tenantId);

        $product = $productModel->find($id);

        if (!$product) {
            $this->json(['error' => 'Product not found'], 404);
        }

        // Get stock levels
        $branchModel = $this->model('Branch');
        $branchModel->setTenantId($this->tenantId);
        $stockModel = $this->model('Stock');

        $branches = $branchModel->getActive();
        $stockLevels = [];

        foreach ($branches as $branch) {
            $stock = $stockModel->getProductStock($id, $branch['id']);
            $stockLevels[] = [
                'branch_id' => $branch['id'],
                'branch_name' => $branch['name'],
                'branch_code' => $branch['code'],
                'quantity' => $stock['current_quantity'] ?? 0
            ];
        }

        $product['stock_levels'] = $stockLevels;

        $this->json([
            'success' => true,
            'data' => $product
        ]);
    }
}
