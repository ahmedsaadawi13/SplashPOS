<?php
// FILE: /app/models/ApiKey.php

/**
 * ApiKey Model
 * Handles API key authentication
 */
class ApiKey extends Model {

    protected $table = 'api_keys';

    /**
     * Override isMultiTenant
     */
    protected function isMultiTenant() {
        return false;
    }

    /**
     * Find API key and verify
     */
    public function findByKey($key) {
        $sql = "SELECT * FROM {$this->table} WHERE api_key = :api_key AND status = 'active' LIMIT 1";
        $this->db->query($sql);
        $this->db->bind(':api_key', $key);
        return $this->db->fetch();
    }

    /**
     * Update last used timestamp
     */
    public function updateLastUsed($id) {
        $sql = "UPDATE {$this->table} SET last_used = NOW() WHERE id = :id";
        $this->db->query($sql);
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    /**
     * Generate new API key
     */
    public function generate($tenantId, $name) {
        $key = bin2hex(random_bytes(32));

        $data = [
            'tenant_id' => $tenantId,
            'api_key' => $key,
            'name' => $name,
            'status' => 'active'
        ];

        $this->tenant_id = null; // Override to allow creation
        $id = $this->create($data);

        return $id ? $key : false;
    }

    /**
     * Get keys by tenant
     */
    public function getByTenant($tenantId) {
        $sql = "SELECT * FROM {$this->table} WHERE tenant_id = :tenant_id ORDER BY created_at DESC";
        $this->db->query($sql);
        $this->db->bind(':tenant_id', $tenantId);
        return $this->db->fetchAll();
    }
}
