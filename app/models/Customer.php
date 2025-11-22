<?php
// FILE: /app/models/Customer.php

/**
 * Customer Model
 * Handles customer data
 */
class Customer extends Model {

    protected $table = 'customers';

    /**
     * Get customers with pagination and search
     */
    public function getAll($limit = null, $offset = null, $search = null) {
        $sql = "SELECT * FROM {$this->table}";

        $conditions = [];

        if ($this->tenant_id) {
            $conditions[] = "tenant_id = :tenant_id";
        }

        if ($search) {
            $conditions[] = "(name LIKE :search OR phone LIKE :search OR email LIKE :search)";
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $sql .= " ORDER BY name";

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
     * Find customer by phone
     */
    public function findByPhone($phone) {
        $sql = "SELECT * FROM {$this->table} WHERE phone = :phone";

        if ($this->tenant_id) {
            $sql .= " AND tenant_id = :tenant_id";
        }

        $sql .= " LIMIT 1";

        $this->db->query($sql);
        $this->db->bind(':phone', $phone);

        if ($this->tenant_id) {
            $this->db->bind(':tenant_id', $this->tenant_id);
        }

        return $this->db->fetch();
    }

    /**
     * Update customer stats after sale
     */
    public function updateStats($customerId, $saleAmount) {
        $sql = "UPDATE {$this->table}
                SET total_sales = total_sales + :amount,
                    total_purchases = total_purchases + 1,
                    last_purchase_date = NOW()
                WHERE id = :id";

        $this->db->query($sql);
        $this->db->bind(':id', $customerId);
        $this->db->bind(':amount', $saleAmount);

        return $this->db->execute();
    }

    /**
     * Get top customers
     */
    public function getTopCustomers($limit = 10) {
        $sql = "SELECT * FROM {$this->table}";

        if ($this->tenant_id) {
            $sql .= " WHERE tenant_id = :tenant_id";
        }

        $sql .= " ORDER BY total_sales DESC LIMIT :limit";

        $this->db->query($sql);

        if ($this->tenant_id) {
            $this->db->bind(':tenant_id', $this->tenant_id);
        }

        $this->db->bind(':limit', $limit, PDO::PARAM_INT);

        return $this->db->fetchAll();
    }

    /**
     * Count customers
     */
    public function countAll($search = null) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";

        $conditions = [];

        if ($this->tenant_id) {
            $conditions[] = "tenant_id = :tenant_id";
        }

        if ($search) {
            $conditions[] = "(name LIKE :search OR phone LIKE :search OR email LIKE :search)";
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $this->db->query($sql);

        if ($this->tenant_id) {
            $this->db->bind(':tenant_id', $this->tenant_id);
        }

        if ($search) {
            $this->db->bind(':search', "%{$search}%");
        }

        $result = $this->db->fetch();
        return $result['total'];
    }
}
