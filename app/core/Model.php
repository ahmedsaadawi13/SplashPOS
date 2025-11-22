<?php
// FILE: /app/core/Model.php

/**
 * Base Model Class
 * Provides common database operations for all models
 */
class Model {

    protected $db;
    protected $table;
    protected $tenant_id;

    /**
     * Constructor - Initialize database
     */
    public function __construct() {
        $this->db = new Database();

        // Set tenant_id from session if user is logged in
        if (isset($_SESSION['user_id']) && isset($_SESSION['tenant_id'])) {
            $this->tenant_id = $_SESSION['tenant_id'];
        }
    }

    /**
     * Find record by ID
     */
    public function find($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id";

        // Add tenant filter if table supports multi-tenancy
        if ($this->tenant_id && $this->isMultiTenant()) {
            $sql .= " AND tenant_id = :tenant_id";
        }

        $this->db->query($sql);
        $this->db->bind(':id', $id);

        if ($this->tenant_id && $this->isMultiTenant()) {
            $this->db->bind(':tenant_id', $this->tenant_id);
        }

        return $this->db->fetch();
    }

    /**
     * Find all records
     */
    public function findAll($orderBy = 'id', $order = 'DESC', $limit = null, $offset = null) {
        $sql = "SELECT * FROM {$this->table}";

        // Add tenant filter
        if ($this->tenant_id && $this->isMultiTenant()) {
            $sql .= " WHERE tenant_id = :tenant_id";
        }

        $sql .= " ORDER BY {$orderBy} {$order}";

        if ($limit) {
            $sql .= " LIMIT :limit";
            if ($offset) {
                $sql .= " OFFSET :offset";
            }
        }

        $this->db->query($sql);

        if ($this->tenant_id && $this->isMultiTenant()) {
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
     * Create new record
     */
    public function create($data) {
        // Add tenant_id if multi-tenant
        if ($this->tenant_id && $this->isMultiTenant()) {
            $data['tenant_id'] = $this->tenant_id;
        }

        $fields = array_keys($data);
        $values = ':' . implode(', :', $fields);
        $fields = implode(', ', $fields);

        $sql = "INSERT INTO {$this->table} ({$fields}) VALUES ({$values})";

        $this->db->query($sql);

        foreach ($data as $key => $value) {
            $this->db->bind(':' . $key, $value);
        }

        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }

        return false;
    }

    /**
     * Update record
     */
    public function update($id, $data) {
        $fields = '';
        foreach ($data as $key => $value) {
            $fields .= $key . ' = :' . $key . ', ';
        }
        $fields = rtrim($fields, ', ');

        $sql = "UPDATE {$this->table} SET {$fields} WHERE id = :id";

        // Add tenant filter
        if ($this->tenant_id && $this->isMultiTenant()) {
            $sql .= " AND tenant_id = :tenant_id";
        }

        $this->db->query($sql);
        $this->db->bind(':id', $id);

        foreach ($data as $key => $value) {
            $this->db->bind(':' . $key, $value);
        }

        if ($this->tenant_id && $this->isMultiTenant()) {
            $this->db->bind(':tenant_id', $this->tenant_id);
        }

        return $this->db->execute();
    }

    /**
     * Delete record
     */
    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE id = :id";

        // Add tenant filter
        if ($this->tenant_id && $this->isMultiTenant()) {
            $sql .= " AND tenant_id = :tenant_id";
        }

        $this->db->query($sql);
        $this->db->bind(':id', $id);

        if ($this->tenant_id && $this->isMultiTenant()) {
            $this->db->bind(':tenant_id', $this->tenant_id);
        }

        return $this->db->execute();
    }

    /**
     * Count records
     */
    public function count($where = []) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";

        $conditions = [];

        // Add tenant filter
        if ($this->tenant_id && $this->isMultiTenant()) {
            $conditions[] = "tenant_id = :tenant_id";
        }

        // Add custom conditions
        foreach ($where as $key => $value) {
            $conditions[] = "{$key} = :{$key}";
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $this->db->query($sql);

        if ($this->tenant_id && $this->isMultiTenant()) {
            $this->db->bind(':tenant_id', $this->tenant_id);
        }

        foreach ($where as $key => $value) {
            $this->db->bind(':' . $key, $value);
        }

        $result = $this->db->fetch();
        return $result['total'];
    }

    /**
     * Check if table supports multi-tenancy
     * Override this in child models if table doesn't have tenant_id
     */
    protected function isMultiTenant() {
        return true;
    }

    /**
     * Set tenant ID manually (used for platform admin operations)
     */
    public function setTenantId($tenant_id) {
        $this->tenant_id = $tenant_id;
    }
}
