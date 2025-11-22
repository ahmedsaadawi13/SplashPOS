<?php
// FILE: /app/models/Category.php

/**
 * Category Model
 * Handles product categories
 */
class Category extends Model {

    protected $table = 'categories';

    /**
     * Get categories with parent info
     */
    public function getAllWithParent($limit = null, $offset = null) {
        $sql = "SELECT c.*, p.name as parent_name
                FROM {$this->table} c
                LEFT JOIN {$this->table} p ON c.parent_id = p.id";

        if ($this->tenant_id) {
            $sql .= " WHERE c.tenant_id = :tenant_id";
        }

        $sql .= " ORDER BY c.name";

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

        if ($limit) {
            $this->db->bind(':limit', $limit, PDO::PARAM_INT);
            if ($offset) {
                $this->db->bind(':offset', $offset, PDO::PARAM_INT);
            }
        }

        return $this->db->fetchAll();
    }

    /**
     * Get active categories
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
     * Get root categories (no parent)
     */
    public function getRootCategories() {
        $sql = "SELECT * FROM {$this->table} WHERE parent_id IS NULL AND status = 'active'";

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
     * Get subcategories
     */
    public function getSubcategories($parentId) {
        $sql = "SELECT * FROM {$this->table} WHERE parent_id = :parent_id AND status = 'active'";

        if ($this->tenant_id) {
            $sql .= " AND tenant_id = :tenant_id";
        }

        $sql .= " ORDER BY name";

        $this->db->query($sql);
        $this->db->bind(':parent_id', $parentId);

        if ($this->tenant_id) {
            $this->db->bind(':tenant_id', $this->tenant_id);
        }

        return $this->db->fetchAll();
    }
}
