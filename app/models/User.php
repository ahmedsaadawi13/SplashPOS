<?php
// FILE: /app/models/User.php

/**
 * User Model
 * Handles user data and authentication
 */
class User extends Model {

    protected $table = 'users';

    /**
     * Override isMultiTenant - users can be platform_admin without tenant
     */
    protected function isMultiTenant() {
        return false; // Users table has nullable tenant_id
    }

    /**
     * Find user by username
     */
    public function findByUsername($username) {
        $sql = "SELECT * FROM {$this->table} WHERE username = :username LIMIT 1";
        $this->db->query($sql);
        $this->db->bind(':username', $username);
        return $this->db->fetch();
    }

    /**
     * Find user by email
     */
    public function findByEmail($email) {
        $sql = "SELECT * FROM {$this->table} WHERE email = :email LIMIT 1";
        $this->db->query($sql);
        $this->db->bind(':email', $email);
        return $this->db->fetch();
    }

    /**
     * Authenticate user
     */
    public function authenticate($username, $password) {
        $user = $this->findByUsername($username);

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] !== 'active') {
                return ['success' => false, 'message' => 'Account is not active'];
            }

            // Update last login
            $this->updateLastLogin($user['id']);

            return ['success' => true, 'user' => $user];
        }

        return ['success' => false, 'message' => 'Invalid credentials'];
    }

    /**
     * Update last login
     */
    public function updateLastLogin($userId) {
        $sql = "UPDATE {$this->table} SET last_login = NOW() WHERE id = :id";
        $this->db->query($sql);
        $this->db->bind(':id', $userId);
        return $this->db->execute();
    }

    /**
     * Get users by tenant
     */
    public function getByTenant($tenantId, $limit = null, $offset = null) {
        $sql = "SELECT * FROM {$this->table} WHERE tenant_id = :tenant_id ORDER BY created_at DESC";

        if ($limit) {
            $sql .= " LIMIT :limit";
            if ($offset) {
                $sql .= " OFFSET :offset";
            }
        }

        $this->db->query($sql);
        $this->db->bind(':tenant_id', $tenantId);

        if ($limit) {
            $this->db->bind(':limit', $limit, PDO::PARAM_INT);
            if ($offset) {
                $this->db->bind(':offset', $offset, PDO::PARAM_INT);
            }
        }

        return $this->db->fetchAll();
    }

    /**
     * Get user branches
     */
    public function getUserBranches($userId) {
        $sql = "SELECT b.* FROM branches b
                INNER JOIN user_branches ub ON b.id = ub.branch_id
                WHERE ub.user_id = :user_id AND b.status = 'active'
                ORDER BY b.name";

        $this->db->query($sql);
        $this->db->bind(':user_id', $userId);
        return $this->db->fetchAll();
    }

    /**
     * Assign user to branch
     */
    public function assignToBranch($userId, $branchId) {
        $sql = "INSERT INTO user_branches (user_id, branch_id) VALUES (:user_id, :branch_id)";
        $this->db->query($sql);
        $this->db->bind(':user_id', $userId);
        $this->db->bind(':branch_id', $branchId);
        return $this->db->execute();
    }

    /**
     * Remove user from branch
     */
    public function removeFromBranch($userId, $branchId) {
        $sql = "DELETE FROM user_branches WHERE user_id = :user_id AND branch_id = :branch_id";
        $this->db->query($sql);
        $this->db->bind(':user_id', $userId);
        $this->db->bind(':branch_id', $branchId);
        return $this->db->execute();
    }

    /**
     * Count users by tenant
     */
    public function countByTenant($tenantId) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE tenant_id = :tenant_id";
        $this->db->query($sql);
        $this->db->bind(':tenant_id', $tenantId);
        $result = $this->db->fetch();
        return $result['total'];
    }
}
