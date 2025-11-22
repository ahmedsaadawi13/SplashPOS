<?php
// FILE: /app/models/PurchaseOrder.php

/**
 * PurchaseOrder Model
 * Handles purchase orders from suppliers
 */
class PurchaseOrder extends Model {

    protected $table = 'purchase_orders';

    /**
     * Create PO with items
     */
    public function createWithItems($poData, $items) {
        try {
            $this->db->beginTransaction();

            // Create purchase order
            $poId = $this->create($poData);

            if (!$poId) {
                throw new Exception('Failed to create purchase order');
            }

            // Create PO items
            $poItemModel = new PurchaseOrderItem();

            foreach ($items as $item) {
                $item['po_id'] = $poId;
                $itemId = $poItemModel->create($item);

                if (!$itemId) {
                    throw new Exception('Failed to create PO item');
                }
            }

            $this->db->commit();
            return $poId;

        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }

    /**
     * Get all purchase orders with filters
     */
    public function getAll($limit = null, $offset = null, $filters = []) {
        $sql = "SELECT po.*, b.name as branch_name, s.name as supplier_name,
                u.full_name as created_by_name
                FROM {$this->table} po
                INNER JOIN branches b ON po.branch_id = b.id
                INNER JOIN suppliers s ON po.supplier_id = s.id
                INNER JOIN users u ON po.created_by = u.id";

        $conditions = [];

        if ($this->tenant_id) {
            $conditions[] = "po.tenant_id = :tenant_id";
        }

        if (!empty($filters['branch_id'])) {
            $conditions[] = "po.branch_id = :branch_id";
        }

        if (!empty($filters['supplier_id'])) {
            $conditions[] = "po.supplier_id = :supplier_id";
        }

        if (!empty($filters['status'])) {
            $conditions[] = "po.status = :status";
        }

        if (!empty($filters['date_from'])) {
            $conditions[] = "DATE(po.order_date) >= :date_from";
        }

        if (!empty($filters['date_to'])) {
            $conditions[] = "DATE(po.order_date) <= :date_to";
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $sql .= " ORDER BY po.created_at DESC";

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

        if (!empty($filters['supplier_id'])) {
            $this->db->bind(':supplier_id', $filters['supplier_id']);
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

        if ($limit) {
            $this->db->bind(':limit', $limit, PDO::PARAM_INT);
            if ($offset) {
                $this->db->bind(':offset', $offset, PDO::PARAM_INT);
            }
        }

        return $this->db->fetchAll();
    }

    /**
     * Get PO with items
     */
    public function getWithItems($poId) {
        $po = $this->find($poId);

        if ($po) {
            $poItemModel = new PurchaseOrderItem();
            $po['items'] = $poItemModel->getByPO($poId);
        }

        return $po;
    }

    /**
     * Receive purchase order (update stock)
     */
    public function receive($poId, $receivedItems) {
        try {
            $this->db->beginTransaction();

            $po = $this->find($poId);
            if (!$po) {
                throw new Exception('Purchase order not found');
            }

            $poItemModel = new PurchaseOrderItem();
            $stockMovement = new StockMovement();

            $allReceived = true;

            foreach ($receivedItems as $itemId => $receivedQty) {
                // Update received quantity in PO item
                $poItemModel->updateReceivedQuantity($itemId, $receivedQty);

                // Get item details
                $item = $poItemModel->find($itemId);

                // Record stock movement
                if ($receivedQty > 0) {
                    $stockMovement->record([
                        'tenant_id' => $po['tenant_id'],
                        'branch_id' => $po['branch_id'],
                        'product_id' => $item['product_id'],
                        'type' => 'purchase',
                        'quantity' => $receivedQty,
                        'cost' => $item['cost'],
                        'reference' => $po['po_number'],
                        'created_by' => getUserId()
                    ]);
                }

                // Check if fully received
                if ($receivedQty < $item['quantity']) {
                    $allReceived = false;
                }
            }

            // Update PO status
            $status = $allReceived ? 'received' : 'partial';
            $this->update($poId, ['status' => $status]);

            $this->db->commit();
            return true;

        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }

    /**
     * Count purchase orders
     */
    public function countAll($filters = []) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";

        $conditions = [];

        if ($this->tenant_id) {
            $conditions[] = "tenant_id = :tenant_id";
        }

        if (!empty($filters['branch_id'])) {
            $conditions[] = "branch_id = :branch_id";
        }

        if (!empty($filters['supplier_id'])) {
            $conditions[] = "supplier_id = :supplier_id";
        }

        if (!empty($filters['status'])) {
            $conditions[] = "status = :status";
        }

        if (!empty($filters['date_from'])) {
            $conditions[] = "DATE(order_date) >= :date_from";
        }

        if (!empty($filters['date_to'])) {
            $conditions[] = "DATE(order_date) <= :date_to";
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

        if (!empty($filters['supplier_id'])) {
            $this->db->bind(':supplier_id', $filters['supplier_id']);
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

        $result = $this->db->fetch();
        return $result['total'];
    }
}
