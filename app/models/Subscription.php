<?php
// FILE: /app/models/Subscription.php

/**
 * Subscription Model
 * Handles tenant subscriptions and billing
 */
class Subscription extends Model {

    protected $table = 'tenant_subscriptions';

    /**
     * Override isMultiTenant
     */
    protected function isMultiTenant() {
        return false;
    }

    /**
     * Get active subscription for tenant
     */
    public function getActivebByTenant($tenantId) {
        $sql = "SELECT ts.*, sp.name as plan_name, sp.price, sp.billing_period,
                sp.max_branches, sp.max_products, sp.max_users,
                sp.max_monthly_invoices, sp.max_storage_size
                FROM {$this->table} ts
                INNER JOIN subscription_plans sp ON ts.plan_id = sp.id
                WHERE ts.tenant_id = :tenant_id
                AND ts.status = 'active'
                ORDER BY ts.id DESC
                LIMIT 1";

        $this->db->query($sql);
        $this->db->bind(':tenant_id', $tenantId);
        return $this->db->fetch();
    }

    /**
     * Get all subscriptions for tenant
     */
    public function getByTenant($tenantId) {
        $sql = "SELECT ts.*, sp.name as plan_name, sp.price
                FROM {$this->table} ts
                INNER JOIN subscription_plans sp ON ts.plan_id = sp.id
                WHERE ts.tenant_id = :tenant_id
                ORDER BY ts.created_at DESC";

        $this->db->query($sql);
        $this->db->bind(':tenant_id', $tenantId);
        return $this->db->fetchAll();
    }

    /**
     * Check subscription limit
     */
    public function checkLimit($tenantId, $limitType, $currentValue) {
        $subscription = $this->getActiveByTenant($tenantId);

        if (!$subscription) {
            return ['allowed' => false, 'message' => 'No active subscription'];
        }

        $limitField = '';
        $limitName = '';

        switch ($limitType) {
            case 'branches':
                $limitField = 'max_branches';
                $limitName = 'branches';
                break;
            case 'products':
                $limitField = 'max_products';
                $limitName = 'products';
                break;
            case 'users':
                $limitField = 'max_users';
                $limitName = 'users';
                break;
            case 'invoices':
                $limitField = 'max_monthly_invoices';
                $limitName = 'monthly invoices';
                break;
            default:
                return ['allowed' => true];
        }

        $limit = $subscription[$limitField];

        // -1 means unlimited
        if ($limit === -1 || $limit === '-1') {
            return ['allowed' => true];
        }

        if ($currentValue >= $limit) {
            return [
                'allowed' => false,
                'message' => "You have reached the maximum number of {$limitName} ({$limit}) allowed in your {$subscription['plan_name']} plan"
            ];
        }

        return ['allowed' => true];
    }
}
