<?php
// FILE: /app/models/Stock.php

/**
 * Stock Model
 * Handles inventory and stock management
 */
class Stock extends Model {

    protected $table = 'branch_stock';

    /**
     * Override isMultiTenant - branch_stock doesn't have tenant_id directly
     */
    protected function isMultiTenant() {
        return false;
    }

    /**
     * Get stock for branch
     */
    public function getByBranch($branchId, $limit = null, $offset = null, $search = null) {
        $sql = "SELECT bs.*, p.name as product_name, p.sku, p.reorder_level,
                c.name as category_name
                FROM {$this->table} bs
                INNER JOIN products p ON bs.product_id = p.id
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE bs.branch_id = :branch_id";

        if ($search) {
            $sql .= " AND (p.name LIKE :search OR p.sku LIKE :search)";
        }

        $sql .= " ORDER BY p.name";

        if ($limit) {
            $sql .= " LIMIT :limit";
            if ($offset) {
                $sql .= " OFFSET :offset";
            }
        }

        $this->db->query($sql);
        $this->db->bind(':branch_id', $branchId);

        if ($search) {
            $this->db->bind(':search', "%{$search}%");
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
     * Get low stock items
     */
    public function getLowStock($branchId) {
        $sql = "SELECT bs.*, p.name as product_name, p.sku, p.reorder_level
                FROM {$this->table} bs
                INNER JOIN products p ON bs.product_id = p.id
                WHERE bs.branch_id = :branch_id
                AND bs.current_quantity <= p.reorder_level
                ORDER BY bs.current_quantity ASC";

        $this->db->query($sql);
        $this->db->bind(':branch_id', $branchId);
        return $this->db->fetchAll();
    }

    /**
     * Get stock for product in branch
     */
    public function getProductStock($productId, $branchId) {
        $sql = "SELECT * FROM {$this->table}
                WHERE product_id = :product_id AND branch_id = :branch_id";

        $this->db->query($sql);
        $this->db->bind(':product_id', $productId);
        $this->db->bind(':branch_id', $branchId);
        return $this->db->fetch();
    }

    /**
     * Update stock quantity
     */
    public function updateQuantity($productId, $branchId, $quantity) {
        // Check if stock record exists
        $stock = $this->getProductStock($productId, $branchId);

        if ($stock) {
            $sql = "UPDATE {$this->table}
                    SET current_quantity = current_quantity + :quantity
                    WHERE product_id = :product_id AND branch_id = :branch_id";
        } else {
            $sql = "INSERT INTO {$this->table} (product_id, branch_id, current_quantity)
                    VALUES (:product_id, :branch_id, :quantity)";
        }

        $this->db->query($sql);
        $this->db->bind(':product_id', $productId);
        $this->db->bind(':branch_id', $branchId);
        $this->db->bind(':quantity', $quantity);

        return $this->db->execute();
    }

    /**
     * Set stock quantity (absolute value)
     */
    public function setQuantity($productId, $branchId, $quantity) {
        $stock = $this->getProductStock($productId, $branchId);

        if ($stock) {
            $sql = "UPDATE {$this->table}
                    SET current_quantity = :quantity
                    WHERE product_id = :product_id AND branch_id = :branch_id";
        } else {
            $sql = "INSERT INTO {$this->table} (product_id, branch_id, current_quantity)
                    VALUES (:product_id, :branch_id, :quantity)";
        }

        $this->db->query($sql);
        $this->db->bind(':product_id', $productId);
        $this->db->bind(':branch_id', $branchId);
        $this->db->bind(':quantity', $quantity);

        return $this->db->execute();
    }

    /**
     * Count stock items by branch
     */
    public function countByBranch($branchId, $search = null) {
        $sql = "SELECT COUNT(*) as total
                FROM {$this->table} bs
                INNER JOIN products p ON bs.product_id = p.id
                WHERE bs.branch_id = :branch_id";

        if ($search) {
            $sql .= " AND (p.name LIKE :search OR p.sku LIKE :search)";
        }

        $this->db->query($sql);
        $this->db->bind(':branch_id', $branchId);

        if ($search) {
            $this->db->bind(':search', "%{$search}%");
        }

        $result = $this->db->fetch();
        return $result['total'];
    }
}
