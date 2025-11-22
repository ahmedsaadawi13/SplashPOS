<?php
// FILE: /app/models/Tenant.php

/**
 * Tenant Model
 * Handles tenant/business data
 */
class Tenant extends Model {

    protected $table = 'tenants';

    /**
     * Override isMultiTenant - tenants table doesn't have tenant_id
     */
    protected function isMultiTenant() {
        return false;
    }

    /**
     * Get all tenants with pagination
     */
    public function getAll($limit = null, $offset = null, $search = null) {
        $sql = "SELECT * FROM {$this->table}";

        if ($search) {
            $sql .= " WHERE business_name LIKE :search OR email LIKE :search";
        }

        $sql .= " ORDER BY created_at DESC";

        if ($limit) {
            $sql .= " LIMIT :limit";
            if ($offset) {
                $sql .= " OFFSET :offset";
            }
        }

        $this->db->query($sql);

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
     * Get tenant by ID (override parent to remove tenant filter)
     */
    public function find($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id";
        $this->db->query($sql);
        $this->db->bind(':id', $id);
        return $this->db->fetch();
    }

    /**
     * Count all tenants
     */
    public function countAll($search = null) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";

        if ($search) {
            $sql .= " WHERE business_name LIKE :search OR email LIKE :search";
        }

        $this->db->query($sql);

        if ($search) {
            $this->db->bind(':search', "%{$search}%");
        }

        $result = $this->db->fetch();
        return $result['total'];
    }

    /**
     * Get active subscription for tenant
     */
    public function getActiveSubscription($tenantId) {
        $sql = "SELECT ts.*, sp.name as plan_name, sp.max_branches, sp.max_products,
                sp.max_users, sp.max_monthly_invoices, sp.max_storage_size
                FROM tenant_subscriptions ts
                INNER JOIN subscription_plans sp ON ts.plan_id = sp.id
                WHERE ts.tenant_id = :tenant_id AND ts.status = 'active'
                ORDER BY ts.id DESC LIMIT 1";

        $this->db->query($sql);
        $this->db->bind(':tenant_id', $tenantId);
        return $this->db->fetch();
    }
}
