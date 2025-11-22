<?php
// FILE: /app/helpers/functions.php

/**
 * Helper Functions
 * Global utility functions used throughout the application
 */

/**
 * Redirect to a URL
 */
function redirect($path) {
    header('Location: ' . APP_URL . '/' . ltrim($path, '/'));
    exit;
}

/**
 * Sanitize input
 */
function sanitize($data) {
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $data[$key] = sanitize($value);
        }
    } else {
        $data = htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
    }
    return $data;
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Get current user ID
 */
function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current tenant ID
 */
function getTenantId() {
    return $_SESSION['tenant_id'] ?? null;
}

/**
 * Get current user role
 */
function getUserRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Check if user has role
 */
function hasRole($roles) {
    if (!is_array($roles)) {
        $roles = [$roles];
    }
    return in_array(getUserRole(), $roles);
}

/**
 * Check if user is platform admin
 */
function isPlatformAdmin() {
    return getUserRole() === 'platform_admin';
}

/**
 * Check if user is tenant admin
 */
function isTenantAdmin() {
    return getUserRole() === 'tenant_admin';
}

/**
 * Generate random string
 */
function generateRandomString($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Upload file
 */
function uploadFile($file, $allowedTypes, $maxSize, $directory = 'general') {
    // Check if file was uploaded
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload failed'];
    }

    // Check file size
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'File size exceeds maximum allowed'];
    }

    // Get file extension
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    // Check file type
    if (!in_array($extension, $allowedTypes)) {
        return ['success' => false, 'message' => 'File type not allowed'];
    }

    // Generate unique filename
    $filename = uniqid() . '_' . time() . '.' . $extension;

    // Create directory if not exists
    $uploadPath = UPLOAD_PATH . '/' . $directory;
    if (!is_dir($uploadPath)) {
        mkdir($uploadPath, 0755, true);
    }

    // Move uploaded file
    $destination = $uploadPath . '/' . $filename;
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return [
            'success' => true,
            'filename' => $filename,
            'path' => $directory . '/' . $filename
        ];
    }

    return ['success' => false, 'message' => 'Failed to move uploaded file'];
}

/**
 * Delete file
 */
function deleteFile($path) {
    $fullPath = UPLOAD_PATH . '/' . $path;
    if (file_exists($fullPath)) {
        return unlink($fullPath);
    }
    return false;
}

/**
 * Format currency
 */
function formatCurrency($amount, $currency = '$') {
    return $currency . number_format($amount, 2);
}

/**
 * Format date
 */
function formatDate($date, $format = 'Y-m-d H:i:s') {
    if (empty($date)) {
        return '';
    }
    return date($format, strtotime($date));
}

/**
 * Generate invoice number
 */
function generateInvoiceNumber($prefix = 'INV') {
    return $prefix . '-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

/**
 * Calculate tax
 */
function calculateTax($amount, $taxRate) {
    return $amount * ($taxRate / 100);
}

/**
 * Generate SKU
 */
function generateSKU($prefix = 'PRD') {
    return $prefix . '-' . strtoupper(substr(uniqid(), -8));
}

/**
 * Check subscription limit
 */
function checkSubscriptionLimit($tenantId, $limitType, $currentCount) {
    // This function would check against subscription limits
    // For now, return a simple implementation
    $db = new Database();

    $sql = "SELECT sp.* FROM subscription_plans sp
            INNER JOIN tenant_subscriptions ts ON sp.id = ts.plan_id
            WHERE ts.tenant_id = :tenant_id AND ts.status = 'active'
            ORDER BY ts.id DESC LIMIT 1";

    $db->query($sql);
    $db->bind(':tenant_id', $tenantId);
    $plan = $db->fetch();

    if (!$plan) {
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

    $limit = $plan[$limitField];

    if ($limit === -1) {
        return ['allowed' => true]; // Unlimited
    }

    if ($currentCount >= $limit) {
        return [
            'allowed' => false,
            'message' => "You have reached the maximum number of {$limitName} ({$limit}) allowed in your plan"
        ];
    }

    return ['allowed' => true];
}

/**
 * Log activity
 */
function logActivity($action, $description, $userId = null, $tenantId = null) {
    $db = new Database();

    $userId = $userId ?? getUserId();
    $tenantId = $tenantId ?? getTenantId();

    $sql = "INSERT INTO activity_logs (user_id, tenant_id, action, description, ip_address, created_at)
            VALUES (:user_id, :tenant_id, :action, :description, :ip_address, NOW())";

    $db->query($sql);
    $db->bind(':user_id', $userId);
    $db->bind(':tenant_id', $tenantId);
    $db->bind(':action', $action);
    $db->bind(':description', $description);
    $db->bind(':ip_address', $_SERVER['REMOTE_ADDR']);
    $db->execute();
}

/**
 * Send email (simulated - logs to database)
 */
function sendEmail($to, $subject, $body, $tenantId = null) {
    $db = new Database();

    $tenantId = $tenantId ?? getTenantId();

    $sql = "INSERT INTO email_logs (tenant_id, recipient, subject, body, sent_at)
            VALUES (:tenant_id, :recipient, :subject, :body, NOW())";

    $db->query($sql);
    $db->bind(':tenant_id', $tenantId);
    $db->bind(':recipient', $to);
    $db->bind(':subject', $subject);
    $db->bind(':body', $body);

    return $db->execute();
}

/**
 * Parse CSV file
 */
function parseCSV($filePath) {
    $data = [];
    if (($handle = fopen($filePath, 'r')) !== false) {
        $header = fgetcsv($handle);
        while (($row = fgetcsv($handle)) !== false) {
            $data[] = array_combine($header, $row);
        }
        fclose($handle);
    }
    return $data;
}

/**
 * Check stock availability
 */
function checkStockAvailability($productId, $branchId, $quantity) {
    $db = new Database();

    $sql = "SELECT current_quantity FROM branch_stock
            WHERE product_id = :product_id AND branch_id = :branch_id";

    $db->query($sql);
    $db->bind(':product_id', $productId);
    $db->bind(':branch_id', $branchId);

    $stock = $db->fetch();

    if (!$stock) {
        return ['available' => false, 'message' => 'Product not found in branch inventory'];
    }

    if ($stock['current_quantity'] < $quantity) {
        return [
            'available' => false,
            'message' => 'Insufficient stock. Available: ' . $stock['current_quantity']
        ];
    }

    return ['available' => true];
}
