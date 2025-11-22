<?php
// FILE: /app/models/StockMovement.php

/**
 * StockMovement Model
 * Handles stock movement tracking
 */
class StockMovement extends Model {

    protected $table = 'stock_movements';

    /**
     * Record stock movement
     */
    public function record($data) {
        // Ensure tenant_id is set
        if (!isset($data['tenant_id'])) {
            $data['tenant_id'] = $this->tenant_id;
        }

        // Set created_by if not provided
        if (!isset($data['created_by'])) {
            $data['created_by'] = getUserId();
        }

        // Create movement record
        $movementId = $this->create($data);

        if ($movementId) {
            // Update branch stock
            $stockModel = new Stock();
            $quantity = $data['quantity'];

            // Subtract for outgoing movements
            if (in_array($data['type'], ['sale', 'adjustment_out', 'transfer_out'])) {
                $quantity = -abs($quantity);
            } else {
                $quantity = abs($quantity);
            }

            $stockModel->updateQuantity($data['product_id'], $data['branch_id'], $quantity);
        }

        return $movementId;
    }

    /**
     * Get movements for branch
     */
    public function getByBranch($branchId, $limit = null, $offset = null, $filters = []) {
        $sql = "SELECT sm.*, p.name as product_name, p.sku, u.full_name as created_by_name
                FROM {$this->table} sm
                INNER JOIN products p ON sm.product_id = p.id
                INNER JOIN users u ON sm.created_by = u.id
                WHERE sm.branch_id = :branch_id";

        if (!empty($filters['type'])) {
            $sql .= " AND sm.type = :type";
        }

        if (!empty($filters['product_id'])) {
            $sql .= " AND sm.product_id = :product_id";
        }

        if (!empty($filters['date_from'])) {
            $sql .= " AND DATE(sm.created_at) >= :date_from";
        }

        if (!empty($filters['date_to'])) {
            $sql .= " AND DATE(sm.created_at) <= :date_to";
        }

        $sql .= " ORDER BY sm.created_at DESC";

        if ($limit) {
            $sql .= " LIMIT :limit";
            if ($offset) {
                $sql .= " OFFSET :offset";
            }
        }

        $this->db->query($sql);
        $this->db->bind(':branch_id', $branchId);

        if (!empty($filters['type'])) {
            $this->db->bind(':type', $filters['type']);
        }

        if (!empty($filters['product_id'])) {
            $this->db->bind(':product_id', $filters['product_id']);
        }

        if (!empty($filters['date_from'])) {
            $this->db->bind(':date_from', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $this->db->bind(':date_to', $filters['date_to']);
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
     * Count movements
     */
    public function countByBranch($branchId, $filters = []) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}
                WHERE branch_id = :branch_id";

        if (!empty($filters['type'])) {
            $sql .= " AND type = :type";
        }

        if (!empty($filters['product_id'])) {
            $sql .= " AND product_id = :product_id";
        }

        if (!empty($filters['date_from'])) {
            $sql .= " AND DATE(created_at) >= :date_from";
        }

        if (!empty($filters['date_to'])) {
            $sql .= " AND DATE(created_at) <= :date_to";
        }

        $this->db->query($sql);
        $this->db->bind(':branch_id', $branchId);

        if (!empty($filters['type'])) {
            $this->db->bind(':type', $filters['type']);
        }

        if (!empty($filters['product_id'])) {
            $this->db->bind(':product_id', $filters['product_id']);
        }

        if (!empty($filters['date_from'])) {
            $this->db->bind(':date_from', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $this->db->bind(':date_to', $filters['date_to']);
        }

        $result = $this->db->fetch();
        return $result['total'];
    }
}
