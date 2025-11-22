<?php
// FILE: /app/models/SaleItem.php

/**
 * SaleItem Model
 * Handles individual items in sales
 */
class SaleItem extends Model {

    protected $table = 'sale_items';

    /**
     * Override isMultiTenant - sale_items doesn't have tenant_id
     */
    protected function isMultiTenant() {
        return false;
    }

    /**
     * Get items for a sale
     */
    public function getBySale($saleId) {
        $sql = "SELECT si.*, p.name as product_name, p.sku
                FROM {$this->table} si
                INNER JOIN products p ON si.product_id = p.id
                WHERE si.sale_id = :sale_id
                ORDER BY si.id";

        $this->db->query($sql);
        $this->db->bind(':sale_id', $saleId);
        return $this->db->fetchAll();
    }

    /**
     * Get top selling products
     */
    public function getTopProducts($tenantId, $limit = 10, $dateFrom = null, $dateTo = null) {
        $sql = "SELECT p.id, p.name, p.sku, SUM(si.quantity) as total_quantity,
                SUM(si.line_total) as total_revenue, COUNT(DISTINCT si.sale_id) as times_sold
                FROM {$this->table} si
                INNER JOIN products p ON si.product_id = p.id
                INNER JOIN sales s ON si.sale_id = s.id
                WHERE s.tenant_id = :tenant_id AND s.status = 'completed'";

        if ($dateFrom) {
            $sql .= " AND DATE(s.sale_date) >= :date_from";
        }

        if ($dateTo) {
            $sql .= " AND DATE(s.sale_date) <= :date_to";
        }

        $sql .= " GROUP BY p.id, p.name, p.sku
                  ORDER BY total_quantity DESC
                  LIMIT :limit";

        $this->db->query($sql);
        $this->db->bind(':tenant_id', $tenantId);

        if ($dateFrom) {
            $this->db->bind(':date_from', $dateFrom);
        }

        if ($dateTo) {
            $this->db->bind(':date_to', $dateTo);
        }

        $this->db->bind(':limit', $limit, PDO::PARAM_INT);

        return $this->db->fetchAll();
    }
}
