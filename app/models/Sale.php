<?php
// FILE: /app/models/Sale.php

/**
 * Sale Model
 * Handles sales and invoices
 */
class Sale extends Model {

    protected $table = 'sales';

    /**
     * Create sale with items (transaction)
     */
    public function createWithItems($saleData, $items) {
        try {
            $this->db->beginTransaction();

            // Create sale
            $saleId = $this->create($saleData);

            if (!$saleId) {
                throw new Exception('Failed to create sale');
            }

            // Create sale items and update stock
            $saleItemModel = new SaleItem();
            $stockMovement = new StockMovement();

            foreach ($items as $item) {
                $item['sale_id'] = $saleId;
                $itemId = $saleItemModel->create($item);

                if (!$itemId) {
                    throw new Exception('Failed to create sale item');
                }

                // Record stock movement
                $stockMovement->record([
                    'tenant_id' => $saleData['tenant_id'],
                    'branch_id' => $saleData['branch_id'],
                    'product_id' => $item['product_id'],
                    'type' => 'sale',
                    'quantity' => -abs($item['quantity']),
                    'cost' => 0,
                    'reference' => $saleData['invoice_number'],
                    'created_by' => $saleData['cashier_id']
                ]);
            }

            // Update customer stats if customer is set
            if (!empty($saleData['customer_id'])) {
                $customerModel = new Customer();
                $customerModel->updateStats($saleData['customer_id'], $saleData['total']);
            }

            $this->db->commit();
            return $saleId;

        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }

    /**
     * Get sales with pagination and filters
     */
    public function getAll($limit = null, $offset = null, $filters = []) {
        $sql = "SELECT s.*, b.name as branch_name, c.name as customer_name,
                u.full_name as cashier_name
                FROM {$this->table} s
                INNER JOIN branches b ON s.branch_id = b.id
                LEFT JOIN customers c ON s.customer_id = c.id
                INNER JOIN users u ON s.cashier_id = u.id";

        $conditions = [];

        if ($this->tenant_id) {
            $conditions[] = "s.tenant_id = :tenant_id";
        }

        if (!empty($filters['branch_id'])) {
            $conditions[] = "s.branch_id = :branch_id";
        }

        if (!empty($filters['customer_id'])) {
            $conditions[] = "s.customer_id = :customer_id";
        }

        if (!empty($filters['status'])) {
            $conditions[] = "s.status = :status";
        }

        if (!empty($filters['date_from'])) {
            $conditions[] = "DATE(s.sale_date) >= :date_from";
        }

        if (!empty($filters['date_to'])) {
            $conditions[] = "DATE(s.sale_date) <= :date_to";
        }

        if (!empty($filters['search'])) {
            $conditions[] = "(s.invoice_number LIKE :search OR c.name LIKE :search)";
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $sql .= " ORDER BY s.sale_date DESC";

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

        if (!empty($filters['branch_id'])) {
            $this->db->bind(':branch_id', $filters['branch_id']);
        }

        if (!empty($filters['customer_id'])) {
            $this->db->bind(':customer_id', $filters['customer_id']);
        }

        if (!empty($filters['status'])) {
            $this->db->bind(':status', $filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $this->db->bind(':date_from', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $this->db->bind(':date_to', $filters['date_to']);
        }

        if (!empty($filters['search'])) {
            $this->db->bind(':search', "%{$filters['search']}%");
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
     * Get sale with items
     */
    public function getWithItems($saleId) {
        $sale = $this->find($saleId);

        if ($sale) {
            $saleItemModel = new SaleItem();
            $sale['items'] = $saleItemModel->getBySale($saleId);
        }

        return $sale;
    }

    /**
     * Count sales
     */
    public function countAll($filters = []) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} s";

        $conditions = [];

        if ($this->tenant_id) {
            $conditions[] = "s.tenant_id = :tenant_id";
        }

        if (!empty($filters['branch_id'])) {
            $conditions[] = "s.branch_id = :branch_id";
        }

        if (!empty($filters['customer_id'])) {
            $conditions[] = "s.customer_id = :customer_id";
        }

        if (!empty($filters['status'])) {
            $conditions[] = "s.status = :status";
        }

        if (!empty($filters['date_from'])) {
            $conditions[] = "DATE(s.sale_date) >= :date_from";
        }

        if (!empty($filters['date_to'])) {
            $conditions[] = "DATE(s.sale_date) <= :date_to";
        }

        if (!empty($filters['search'])) {
            $sql .= " LEFT JOIN customers c ON s.customer_id = c.id";
            $conditions[] = "(s.invoice_number LIKE :search OR c.name LIKE :search)";
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $this->db->query($sql);

        if ($this->tenant_id) {
            $this->db->bind(':tenant_id', $this->tenant_id);
        }

        if (!empty($filters['branch_id'])) {
            $this->db->bind(':branch_id', $filters['branch_id']);
        }

        if (!empty($filters['customer_id'])) {
            $this->db->bind(':customer_id', $filters['customer_id']);
        }

        if (!empty($filters['status'])) {
            $this->db->bind(':status', $filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $this->db->bind(':date_from', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $this->db->bind(':date_to', $filters['date_to']);
        }

        if (!empty($filters['search'])) {
            $this->db->bind(':search', "%{$filters['search']}%");
        }

        $result = $this->db->fetch();
        return $result['total'];
    }

    /**
     * Get sales statistics
     */
    public function getStats($branchId = null, $dateFrom = null, $dateTo = null) {
        $sql = "SELECT
                COUNT(*) as total_sales,
                SUM(total) as total_revenue,
                AVG(total) as average_sale,
                SUM(CASE WHEN status = 'completed' THEN total ELSE 0 END) as completed_revenue
                FROM {$this->table}";

        $conditions = [];

        if ($this->tenant_id) {
            $conditions[] = "tenant_id = :tenant_id";
        }

        if ($branchId) {
            $conditions[] = "branch_id = :branch_id";
        }

        if ($dateFrom) {
            $conditions[] = "DATE(sale_date) >= :date_from";
        }

        if ($dateTo) {
            $conditions[] = "DATE(sale_date) <= :date_to";
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $this->db->query($sql);

        if ($this->tenant_id) {
            $this->db->bind(':tenant_id', $this->tenant_id);
        }

        if ($branchId) {
            $this->db->bind(':branch_id', $branchId);
        }

        if ($dateFrom) {
            $this->db->bind(':date_from', $dateFrom);
        }

        if ($dateTo) {
            $this->db->bind(':date_to', $dateTo);
        }

        return $this->db->fetch();
    }

    /**
     * Count monthly invoices for tenant (for quota)
     */
    public function countMonthlyInvoices($tenantId) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}
                WHERE tenant_id = :tenant_id
                AND MONTH(sale_date) = MONTH(CURRENT_DATE())
                AND YEAR(sale_date) = YEAR(CURRENT_DATE())";

        $this->db->query($sql);
        $this->db->bind(':tenant_id', $tenantId);

        $result = $this->db->fetch();
        return $result['total'];
    }
}
