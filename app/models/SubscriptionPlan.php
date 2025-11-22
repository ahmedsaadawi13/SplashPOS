<?php
// FILE: /app/models/SubscriptionPlan.php

/**
 * SubscriptionPlan Model
 * Handles subscription plans
 */
class SubscriptionPlan extends Model {

    protected $table = 'subscription_plans';

    /**
     * Override isMultiTenant
     */
    protected function isMultiTenant() {
        return false;
    }

    /**
     * Get all active plans
     */
    public function getActive() {
        $sql = "SELECT * FROM {$this->table} WHERE status = 'active' ORDER BY price ASC";
        $this->db->query($sql);
        return $this->db->fetchAll();
    }

    /**
     * Get all plans
     */
    public function getAll() {
        $sql = "SELECT * FROM {$this->table} ORDER BY price ASC";
        $this->db->query($sql);
        return $this->db->fetchAll();
    }
}
