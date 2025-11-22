<?php
// FILE: /app/models/Supplier.php

/**
 * Supplier Model
 * Handles supplier data
 */
class Supplier extends Model {

    protected $table = 'suppliers';

    /**
     * Get suppliers with pagination and search
     */
    public function getAll($limit = null, $offset = null, $search = null) {
        $sql = "SELECT * FROM {$this->table}";

        $conditions = [];

        if ($this->tenant_id) {
            $conditions[] = "tenant_id = :tenant_id";
        }

        if ($search) {
            $conditions[] = "(name LIKE :search OR contact_person LIKE :search OR phone LIKE :search)";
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
     * Get active suppliers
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
     * Count suppliers
     */
    public function countAll($search = null) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";

        $conditions = [];

        if ($this->tenant_id) {
            $conditions[] = "tenant_id = :tenant_id";
        }

        if ($search) {
            $conditions[] = "(name LIKE :search OR contact_person LIKE :search OR phone LIKE :search)";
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
