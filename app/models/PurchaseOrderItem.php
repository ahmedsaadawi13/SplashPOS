<?php
// FILE: /app/models/PurchaseOrderItem.php

/**
 * PurchaseOrderItem Model
 * Handles individual items in purchase orders
 */
class PurchaseOrderItem extends Model {

    protected $table = 'purchase_order_items';

    /**
     * Override isMultiTenant
     */
    protected function isMultiTenant() {
        return false;
    }

    /**
     * Get items for a purchase order
     */
    public function getByPO($poId) {
        $sql = "SELECT poi.*, p.name as product_name, p.sku
                FROM {$this->table} poi
                INNER JOIN products p ON poi.product_id = p.id
                WHERE poi.po_id = :po_id
                ORDER BY poi.id";

        $this->db->query($sql);
        $this->db->bind(':po_id', $poId);
        return $this->db->fetchAll();
    }

    /**
     * Update received quantity
     */
    public function updateReceivedQuantity($itemId, $quantity) {
        $sql = "UPDATE {$this->table}
                SET received_quantity = received_quantity + :quantity
                WHERE id = :id";

        $this->db->query($sql);
        $this->db->bind(':id', $itemId);
        $this->db->bind(':quantity', $quantity);

        return $this->db->execute();
    }
}
