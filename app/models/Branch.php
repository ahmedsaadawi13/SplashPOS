<?php
// FILE: /app/models/Branch.php

/**
 * Branch Model
 * Handles branch/store data
 */
class Branch extends Model {

    protected $table = 'branches';

    /**
     * Get branches with manager info
     */
    public function getAllWithManager($limit = null, $offset = null) {
        $sql = "SELECT b.*, u.full_name as manager_name
                FROM {$this->table} b
                LEFT JOIN users u ON b.manager_id = u.id";

        if ($this->tenant_id) {
            $sql .= " WHERE b.tenant_id = :tenant_id";
        }

        $sql .= " ORDER BY b.created_at DESC";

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
     * Get active branches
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
     * Count branches by tenant
     */
    public function countByTenant($tenantId) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE tenant_id = :tenant_id";
        $this->db->query($sql);
        $this->db->bind(':tenant_id', $tenantId);
        $result = $this->db->fetch();
        return $result['total'];
    }

    /**
     * Check if code exists for tenant
     */
    public function codeExists($code, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}
                WHERE code = :code AND tenant_id = :tenant_id";

        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
        }

        $this->db->query($sql);
        $this->db->bind(':code', $code);
        $this->db->bind(':tenant_id', $this->tenant_id);

        if ($excludeId) {
            $this->db->bind(':exclude_id', $excludeId);
        }

        $result = $this->db->fetch();
        return $result['count'] > 0;
    }
}
