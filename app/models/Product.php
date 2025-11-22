<?php
// FILE: /app/models/Product.php

/**
 * Product Model
 * Handles product catalog
 */
class Product extends Model {

    protected $table = 'products';

    /**
     * Get products with category info
     */
    public function getAllWithCategory($limit = null, $offset = null, $filters = []) {
        $sql = "SELECT p.*, c.name as category_name
                FROM {$this->table} p
                LEFT JOIN categories c ON p.category_id = c.id";

        $conditions = [];

        if ($this->tenant_id) {
            $conditions[] = "p.tenant_id = :tenant_id";
        }

        // Apply filters
        if (!empty($filters['category_id'])) {
            $conditions[] = "p.category_id = :category_id";
        }

        if (!empty($filters['search'])) {
            $conditions[] = "(p.name LIKE :search OR p.sku LIKE :search OR p.barcode LIKE :search)";
        }

        if (!empty($filters['status'])) {
            $conditions[] = "p.status = :status";
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $sql .= " ORDER BY p.created_at DESC";

        if ($limit) {
            $sql .= " LIMIT :limit";
            if ($offset) {
                $sql .= " OFFSET :offset";
            }
        }

        $this->db->query($sql);

        if ($this->tenant_id) {
            $this->db->bind(':tenant_id', $this->tenant_id);
        }

        if (!empty($filters['category_id'])) {
            $this->db->bind(':category_id', $filters['category_id']);
        }

        if (!empty($filters['search'])) {
            $this->db->bind(':search', "%{$filters['search']}%");
        }

        if (!empty($filters['status'])) {
            $this->db->bind(':status', $filters['status']);
        }

        if ($limit) {
            $this->db->bind(':limit', $limit, PDO::PARAM_INT);
            if ($offset) {
                $this->db->bind(':offset', $offset, PDO::PARAM_INT);
            }
        }

        return $this->db->fetchAll();
    }

    /**
     * Count products with filters
     */
    public function countWithFilters($filters = []) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";

        $conditions = [];

        if ($this->tenant_id) {
            $conditions[] = "tenant_id = :tenant_id";
        }

        if (!empty($filters['category_id'])) {
            $conditions[] = "category_id = :category_id";
        }

        if (!empty($filters['search'])) {
            $conditions[] = "(name LIKE :search OR sku LIKE :search OR barcode LIKE :search)";
        }

        if (!empty($filters['status'])) {
            $conditions[] = "status = :status";
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $this->db->query($sql);

        if ($this->tenant_id) {
            $this->db->bind(':tenant_id', $this->tenant_id);
        }

        if (!empty($filters['category_id'])) {
            $this->db->bind(':category_id', $filters['category_id']);
        }

        if (!empty($filters['search'])) {
            $this->db->bind(':search', "%{$filters['search']}%");
        }

        if (!empty($filters['status'])) {
            $this->db->bind(':status', $filters['status']);
        }

        $result = $this->db->fetch();
        return $result['total'];
    }

    /**
     * Find product by SKU
     */
    public function findBySKU($sku) {
        $sql = "SELECT * FROM {$this->table} WHERE sku = :sku";

        if ($this->tenant_id) {
            $sql .= " AND tenant_id = :tenant_id";
        }

        $sql .= " LIMIT 1";

        $this->db->query($sql);
        $this->db->bind(':sku', $sku);

        if ($this->tenant_id) {
            $this->db->bind(':tenant_id', $this->tenant_id);
        }

        return $this->db->fetch();
    }

    /**
     * Find product by barcode
     */
    public function findByBarcode($barcode) {
        $sql = "SELECT * FROM {$this->table} WHERE barcode = :barcode";

        if ($this->tenant_id) {
            $sql .= " AND tenant_id = :tenant_id";
        }

        $sql .= " LIMIT 1";

        $this->db->query($sql);
        $this->db->bind(':barcode', $barcode);

        if ($this->tenant_id) {
            $this->db->bind(':tenant_id', $this->tenant_id);
        }

        return $this->db->fetch();
    }

    /**
     * Get active products
     */
    public function getActive() {
        $sql = "SELECT * FROM {$this->table} WHERE status = 'active'";

        if ($this->tenant_id) {
            $sql .= " AND tenant_id = :tenant_id";
        }

        $sql .= " ORDER BY name";

        $this->db->query($sql);

        if ($this->tenant_id) {
            $this->db->bind(':tenant_id', $this->tenant_id);
        }

        return $this->db->fetchAll();
    }

    /**
     * Check if SKU exists
     */
    public function skuExists($sku, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}
                WHERE sku = :sku AND tenant_id = :tenant_id";

        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
        }

        $this->db->query($sql);
        $this->db->bind(':sku', $sku);
        $this->db->bind(':tenant_id', $this->tenant_id);

        if ($excludeId) {
            $this->db->bind(':exclude_id', $excludeId);
        }

        $result = $this->db->fetch();
        return $result['count'] > 0;
    }

    /**
     * Count products by tenant
     */
    public function countByTenant($tenantId) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE tenant_id = :tenant_id";
        $this->db->query($sql);
        $this->db->bind(':tenant_id', $tenantId);
        $result = $this->db->fetch();
        return $result['total'];
    }

    /**
     * Get product with stock info for a specific branch
     */
    public function getWithStock($productId, $branchId) {
        $sql = "SELECT p.*, c.name as category_name, bs.current_quantity
                FROM {$this->table} p
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN branch_stock bs ON p.id = bs.product_id AND bs.branch_id = :branch_id
                WHERE p.id = :product_id";

        if ($this->tenant_id) {
            $sql .= " AND p.tenant_id = :tenant_id";
        }

        $this->db->query($sql);
        $this->db->bind(':product_id', $productId);
        $this->db->bind(':branch_id', $branchId);

        if ($this->tenant_id) {
            $this->db->bind(':tenant_id', $this->tenant_id);
        }

        return $this->db->fetch();
    }
}
