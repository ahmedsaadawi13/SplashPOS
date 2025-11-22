<?php
// FILE: /app/controllers/ProductController.php

/**
 * ProductController
 * Handles product management
 */
class ProductController extends Controller {

    /**
     * List products
     */
    public function index() {
        $this->requireAuth();

        $productModel = $this->model('Product');
        $categoryModel = $this->model('Category');

        // Get filters
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $perPage = ITEMS_PER_PAGE;
        $offset = ($page - 1) * $perPage;

        $filters = [
            'category_id' => $_GET['category_id'] ?? '',
            'search' => $_GET['search'] ?? '',
            'status' => $_GET['status'] ?? ''
        ];

        // Get products
        $products = $productModel->getAllWithCategory($perPage, $offset, $filters);
        $total = $productModel->countWithFilters($filters);

        $data = [
            'title' => 'Products',
            'products' => $products,
            'categories' => $categoryModel->getActive(),
            'filters' => $filters,
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'total_pages' => ceil($total / $perPage)
            ]
        ];

        $this->view('products/index', $data);
    }

    /**
     * Show create form
     */
    public function create() {
        $this->requireRole(['tenant_admin', 'manager']);

        // Check subscription limit
        $productModel = $this->model('Product');
        $currentCount = $productModel->count();
        $limitCheck = checkSubscriptionLimit(getTenantId(), 'products', $currentCount);

        if (!$limitCheck['allowed']) {
            $this->setFlash('error', $limitCheck['message']);
            $this->redirect('products');
        }

        $categoryModel = $this->model('Category');

        $data = [
            'title' => 'Create Product',
            'categories' => $categoryModel->getActive(),
            'csrf_token' => $this->generateCSRF()
        ];

        $this->view('products/create', $data);
    }

    /**
     * Store new product
     */
    public function store() {
        $this->requireRole(['tenant_admin', 'manager']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('products/create');
        }

        $this->validateCSRF();

        $data = [
            'category_id' => $this->sanitize($_POST['category_id'] ?? ''),
            'name' => $this->sanitize($_POST['name'] ?? ''),
            'sku' => $this->sanitize($_POST['sku'] ?? ''),
            'barcode' => $this->sanitize($_POST['barcode'] ?? ''),
            'description' => $this->sanitize($_POST['description'] ?? ''),
            'unit' => $this->sanitize($_POST['unit'] ?? 'piece'),
            'cost_price' => $this->sanitize($_POST['cost_price'] ?? 0),
            'selling_price' => $this->sanitize($_POST['selling_price'] ?? ''),
            'tax_rate' => $this->sanitize($_POST['tax_rate'] ?? ''),
            'reorder_level' => $this->sanitize($_POST['reorder_level'] ?? 10),
            'status' => 'active'
        ];

        // Validate
        $errors = $this->validate($data, [
            'name' => 'required',
            'sku' => 'required',
            'selling_price' => 'required|numeric'
        ]);

        if (!empty($errors)) {
            $this->setFlash('error', implode(', ', $errors));
            $this->redirect('products/create');
        }

        $productModel = $this->model('Product');

        // Check if SKU exists
        if ($productModel->skuExists($data['sku'])) {
            $this->setFlash('error', 'SKU already exists');
            $this->redirect('products/create');
        }

        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['image'], ALLOWED_IMAGE_TYPES, UPLOAD_MAX_SIZE, 'products');
            if ($upload['success']) {
                $data['image'] = $upload['path'];
            }
        }

        $id = $productModel->create($data);

        if ($id) {
            logActivity('product_create', "Created product: {$data['name']} (SKU: {$data['sku']})");
            $this->setFlash('success', 'Product created successfully');
            $this->redirect('products');
        } else {
            $this->setFlash('error', 'Failed to create product');
            $this->redirect('products/create');
        }
    }

    /**
     * Show edit form
     */
    public function edit($id) {
        $this->requireRole(['tenant_admin', 'manager']);

        $productModel = $this->model('Product');
        $product = $productModel->find($id);

        if (!$product) {
            $this->setFlash('error', 'Product not found');
            $this->redirect('products');
        }

        $categoryModel = $this->model('Category');

        $data = [
            'title' => 'Edit Product',
            'product' => $product,
            'categories' => $categoryModel->getActive(),
            'csrf_token' => $this->generateCSRF()
        ];

        $this->view('products/edit', $data);
    }

    /**
     * Update product
     */
    public function update($id) {
        $this->requireRole(['tenant_admin', 'manager']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('products');
        }

        $this->validateCSRF();

        $productModel = $this->model('Product');
        $product = $productModel->find($id);

        if (!$product) {
            $this->setFlash('error', 'Product not found');
            $this->redirect('products');
        }

        $data = [
            'category_id' => $this->sanitize($_POST['category_id'] ?? ''),
            'name' => $this->sanitize($_POST['name'] ?? ''),
            'sku' => $this->sanitize($_POST['sku'] ?? ''),
            'barcode' => $this->sanitize($_POST['barcode'] ?? ''),
            'description' => $this->sanitize($_POST['description'] ?? ''),
            'unit' => $this->sanitize($_POST['unit'] ?? 'piece'),
            'cost_price' => $this->sanitize($_POST['cost_price'] ?? 0),
            'selling_price' => $this->sanitize($_POST['selling_price'] ?? ''),
            'tax_rate' => $this->sanitize($_POST['tax_rate'] ?? ''),
            'reorder_level' => $this->sanitize($_POST['reorder_level'] ?? 10),
            'status' => $this->sanitize($_POST['status'] ?? 'active')
        ];

        // Validate
        $errors = $this->validate($data, [
            'name' => 'required',
            'sku' => 'required',
            'selling_price' => 'required|numeric'
        ]);

        if (!empty($errors)) {
            $this->setFlash('error', implode(', ', $errors));
            $this->redirect('products/edit/' . $id);
        }

        // Check if SKU exists (excluding current product)
        if ($productModel->skuExists($data['sku'], $id)) {
            $this->setFlash('error', 'SKU already exists');
            $this->redirect('products/edit/' . $id);
        }

        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['image'], ALLOWED_IMAGE_TYPES, UPLOAD_MAX_SIZE, 'products');
            if ($upload['success']) {
                // Delete old image
                if (!empty($product['image'])) {
                    deleteFile($product['image']);
                }
                $data['image'] = $upload['path'];
            }
        }

        if ($productModel->update($id, $data)) {
            logActivity('product_update', "Updated product: {$data['name']} (SKU: {$data['sku']})");
            $this->setFlash('success', 'Product updated successfully');
            $this->redirect('products');
        } else {
            $this->setFlash('error', 'Failed to update product');
            $this->redirect('products/edit/' . $id);
        }
    }

    /**
     * Delete product
     */
    public function delete($id) {
        $this->requireRole(['tenant_admin']);

        $productModel = $this->model('Product');
        $product = $productModel->find($id);

        if (!$product) {
            $this->setFlash('error', 'Product not found');
            $this->redirect('products');
        }

        // Delete image
        if (!empty($product['image'])) {
            deleteFile($product['image']);
        }

        if ($productModel->delete($id)) {
            logActivity('product_delete', "Deleted product: {$product['name']} (SKU: {$product['sku']})");
            $this->setFlash('success', 'Product deleted successfully');
        } else {
            $this->setFlash('error', 'Failed to delete product');
        }

        $this->redirect('products');
    }

    /**
     * View product details
     */
    public function view($id) {
        $this->requireAuth();

        $productModel = $this->model('Product');
        $product = $productModel->find($id);

        if (!$product) {
            $this->setFlash('error', 'Product not found');
            $this->redirect('products');
        }

        // Get stock levels across branches
        $branchModel = $this->model('Branch');
        $stockModel = $this->model('Stock');
        $branches = $branchModel->getActive();

        $stockLevels = [];
        foreach ($branches as $branch) {
            $stock = $stockModel->getProductStock($id, $branch['id']);
            $stockLevels[] = [
                'branch' => $branch,
                'quantity' => $stock['current_quantity'] ?? 0
            ];
        }

        $data = [
            'title' => 'Product Details',
            'product' => $product,
            'stock_levels' => $stockLevels
        ];

        $this->view('products/view', $data);
    }
}
