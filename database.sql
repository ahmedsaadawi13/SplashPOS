-- FILE: /database.sql
-- SplashPOS Database Schema
-- Multi-tenant POS & Inventory Management System

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS splashpos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE splashpos;

-- =============================================
-- TENANTS & USERS
-- =============================================

-- Tenants table
CREATE TABLE tenants (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_name VARCHAR(255) NOT NULL,
    logo VARCHAR(255) DEFAULT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(50) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    city VARCHAR(100) DEFAULT NULL,
    country VARCHAR(100) DEFAULT NULL,
    default_currency VARCHAR(10) DEFAULT 'USD',
    default_tax_rate DECIMAL(5,2) DEFAULT 0.00,
    timezone VARCHAR(50) DEFAULT 'UTC',
    status ENUM('active', 'suspended', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Users table
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED DEFAULT NULL,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    phone VARCHAR(50) DEFAULT NULL,
    role ENUM('platform_admin', 'tenant_admin', 'manager', 'cashier', 'stock_keeper') NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    last_login TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    INDEX idx_tenant_role (tenant_id, role),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- API keys table
CREATE TABLE api_keys (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL,
    api_key VARCHAR(64) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    last_used TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    INDEX idx_api_key (api_key),
    INDEX idx_tenant_status (tenant_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- BRANCHES
-- =============================================

CREATE TABLE branches (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(50) NOT NULL,
    address TEXT DEFAULT NULL,
    city VARCHAR(100) DEFAULT NULL,
    phone VARCHAR(50) DEFAULT NULL,
    email VARCHAR(255) DEFAULT NULL,
    manager_id INT UNSIGNED DEFAULT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_tenant_code (tenant_id, code),
    INDEX idx_tenant_status (tenant_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User branch assignments
CREATE TABLE user_branches (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    branch_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_branch (user_id, branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- PRODUCTS & CATEGORIES
-- =============================================

CREATE TABLE categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL,
    parent_id INT UNSIGNED DEFAULT NULL,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(50) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_tenant_status (tenant_id, status),
    INDEX idx_parent (parent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED DEFAULT NULL,
    name VARCHAR(255) NOT NULL,
    sku VARCHAR(100) NOT NULL,
    barcode VARCHAR(100) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    unit VARCHAR(50) DEFAULT 'piece',
    cost_price DECIMAL(15,2) DEFAULT 0.00,
    selling_price DECIMAL(15,2) NOT NULL,
    tax_rate DECIMAL(5,2) DEFAULT NULL,
    reorder_level INT DEFAULT 10,
    image VARCHAR(255) DEFAULT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    UNIQUE KEY unique_tenant_sku (tenant_id, sku),
    INDEX idx_tenant_status (tenant_id, status),
    INDEX idx_barcode (barcode),
    INDEX idx_category (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- INVENTORY & STOCK
-- =============================================

CREATE TABLE branch_stock (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    branch_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    current_quantity INT DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_branch_product (branch_id, product_id),
    INDEX idx_low_stock (product_id, current_quantity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE stock_movements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL,
    branch_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    type ENUM('purchase', 'sale', 'adjustment_in', 'adjustment_out', 'transfer_in', 'transfer_out') NOT NULL,
    quantity INT NOT NULL,
    cost DECIMAL(15,2) DEFAULT 0.00,
    reference VARCHAR(100) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_tenant_branch (tenant_id, branch_id),
    INDEX idx_product (product_id),
    INDEX idx_type (type),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE stock_transfers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL,
    from_branch_id INT UNSIGNED NOT NULL,
    to_branch_id INT UNSIGNED NOT NULL,
    transfer_number VARCHAR(100) NOT NULL,
    status ENUM('pending', 'in_transit', 'completed', 'cancelled') DEFAULT 'pending',
    notes TEXT DEFAULT NULL,
    created_by INT UNSIGNED NOT NULL,
    approved_by INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (from_branch_id) REFERENCES branches(id) ON DELETE RESTRICT,
    FOREIGN KEY (to_branch_id) REFERENCES branches(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_tenant_transfer_number (tenant_id, transfer_number),
    INDEX idx_tenant_status (tenant_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE stock_transfer_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transfer_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT NOT NULL,
    FOREIGN KEY (transfer_id) REFERENCES stock_transfers(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- SUPPLIERS
-- =============================================

CREATE TABLE suppliers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    contact_person VARCHAR(255) DEFAULT NULL,
    phone VARCHAR(50) DEFAULT NULL,
    email VARCHAR(255) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    city VARCHAR(100) DEFAULT NULL,
    tax_number VARCHAR(100) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    INDEX idx_tenant_status (tenant_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase_orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL,
    branch_id INT UNSIGNED NOT NULL,
    supplier_id INT UNSIGNED NOT NULL,
    po_number VARCHAR(100) NOT NULL,
    order_date DATE NOT NULL,
    expected_date DATE DEFAULT NULL,
    status ENUM('draft', 'ordered', 'partial', 'received', 'cancelled') DEFAULT 'draft',
    subtotal DECIMAL(15,2) DEFAULT 0.00,
    tax_amount DECIMAL(15,2) DEFAULT 0.00,
    total DECIMAL(15,2) DEFAULT 0.00,
    notes TEXT DEFAULT NULL,
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_tenant_po_number (tenant_id, po_number),
    INDEX idx_tenant_status (tenant_id, status),
    INDEX idx_supplier (supplier_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase_order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    po_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT NOT NULL,
    cost DECIMAL(15,2) NOT NULL,
    received_quantity INT DEFAULT 0,
    FOREIGN KEY (po_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- CUSTOMERS
-- =============================================

CREATE TABLE customers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    phone VARCHAR(50) DEFAULT NULL,
    email VARCHAR(255) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    customer_group VARCHAR(100) DEFAULT NULL,
    total_sales DECIMAL(15,2) DEFAULT 0.00,
    total_purchases INT DEFAULT 0,
    last_purchase_date TIMESTAMP NULL DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    INDEX idx_tenant (tenant_id),
    INDEX idx_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- SALES & INVOICES
-- =============================================

CREATE TABLE sales (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL,
    branch_id INT UNSIGNED NOT NULL,
    customer_id INT UNSIGNED DEFAULT NULL,
    invoice_number VARCHAR(100) NOT NULL,
    sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    subtotal DECIMAL(15,2) NOT NULL,
    tax_amount DECIMAL(15,2) DEFAULT 0.00,
    discount_amount DECIMAL(15,2) DEFAULT 0.00,
    total DECIMAL(15,2) NOT NULL,
    payment_method ENUM('cash', 'card', 'other') DEFAULT 'cash',
    amount_paid DECIMAL(15,2) DEFAULT 0.00,
    change_amount DECIMAL(15,2) DEFAULT 0.00,
    status ENUM('completed', 'refunded', 'void') DEFAULT 'completed',
    external_reference VARCHAR(255) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    cashier_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (cashier_id) REFERENCES users(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_tenant_invoice (tenant_id, invoice_number),
    INDEX idx_tenant_branch (tenant_id, branch_id),
    INDEX idx_sale_date (sale_date),
    INDEX idx_status (status),
    INDEX idx_customer (customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sale_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sale_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(15,2) NOT NULL,
    tax_rate DECIMAL(5,2) DEFAULT 0.00,
    tax_amount DECIMAL(15,2) DEFAULT 0.00,
    discount_amount DECIMAL(15,2) DEFAULT 0.00,
    line_total DECIMAL(15,2) NOT NULL,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
    INDEX idx_sale (sale_id),
    INDEX idx_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- SUBSCRIPTION & BILLING
-- =============================================

CREATE TABLE subscription_plans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT DEFAULT NULL,
    price DECIMAL(15,2) NOT NULL,
    billing_period ENUM('monthly', 'yearly') DEFAULT 'monthly',
    max_branches INT DEFAULT 1,
    max_products INT DEFAULT 100,
    max_users INT DEFAULT 3,
    max_monthly_invoices INT DEFAULT 500,
    max_storage_size BIGINT DEFAULT 104857600,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tenant_subscriptions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL,
    plan_id INT UNSIGNED NOT NULL,
    status ENUM('trialing', 'active', 'past_due', 'cancelled', 'expired') DEFAULT 'active',
    trial_ends_at TIMESTAMP NULL DEFAULT NULL,
    current_period_start TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    current_period_end TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES subscription_plans(id) ON DELETE RESTRICT,
    INDEX idx_tenant_status (tenant_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE invoices (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL,
    subscription_id INT UNSIGNED NOT NULL,
    invoice_number VARCHAR(100) NOT NULL UNIQUE,
    invoice_date DATE NOT NULL,
    due_date DATE NOT NULL,
    subtotal DECIMAL(15,2) NOT NULL,
    tax_amount DECIMAL(15,2) DEFAULT 0.00,
    total DECIMAL(15,2) NOT NULL,
    status ENUM('pending', 'paid', 'overdue', 'cancelled') DEFAULT 'pending',
    paid_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (subscription_id) REFERENCES tenant_subscriptions(id) ON DELETE RESTRICT,
    INDEX idx_tenant_status (tenant_id, status),
    INDEX idx_due_date (due_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL,
    invoice_id INT UNSIGNED NOT NULL,
    payment_method VARCHAR(50) DEFAULT 'dummy',
    amount DECIMAL(15,2) NOT NULL,
    transaction_id VARCHAR(255) DEFAULT NULL,
    status ENUM('pending', 'completed', 'failed') DEFAULT 'completed',
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE RESTRICT,
    INDEX idx_tenant (tenant_id),
    INDEX idx_invoice (invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usage_tracking (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL,
    metric_type ENUM('branches', 'products', 'users', 'invoices', 'storage') NOT NULL,
    metric_value INT NOT NULL,
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    INDEX idx_tenant_metric (tenant_id, metric_type, recorded_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- LOGS & NOTIFICATIONS
-- =============================================

CREATE TABLE activity_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED DEFAULT NULL,
    tenant_id INT UNSIGNED DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    INDEX idx_tenant_created (tenant_id, created_at),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE email_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED DEFAULT NULL,
    recipient VARCHAR(255) NOT NULL,
    subject VARCHAR(500) NOT NULL,
    body TEXT NOT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    INDEX idx_tenant_sent (tenant_id, sent_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- SEED DATA
-- =============================================

-- Insert subscription plans
INSERT INTO subscription_plans (name, description, price, billing_period, max_branches, max_products, max_users, max_monthly_invoices, max_storage_size, status) VALUES
('Starter', 'Perfect for small businesses', 29.99, 'monthly', 1, 100, 3, 500, 104857600, 'active'),
('Professional', 'For growing businesses', 79.99, 'monthly', 5, 1000, 10, 5000, 524288000, 'active'),
('Enterprise', 'Unlimited everything', 199.99, 'monthly', -1, -1, -1, -1, -1, 'active');

-- Insert platform admin
INSERT INTO users (tenant_id, username, email, password, full_name, role, status) VALUES
(NULL, 'admin', 'admin@splashpos.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Platform Administrator', 'platform_admin', 'active');
-- Password: password

-- Insert demo tenants
INSERT INTO tenants (business_name, email, phone, address, city, country, default_currency, default_tax_rate, status) VALUES
('ElectroMart', 'info@electromart.com', '+1-555-0101', '123 Tech Street', 'New York', 'USA', 'USD', 10.00, 'active'),
('FreshMarket', 'contact@freshmarket.com', '+1-555-0202', '456 Market Avenue', 'Los Angeles', 'USA', 'USD', 8.50, 'active');

-- Insert API keys for tenants
INSERT INTO api_keys (tenant_id, api_key, name, status) VALUES
(1, 'EM_' + CONCAT(MD5(RAND()), MD5(RAND())), 'ElectroMart API Key', 'active'),
(2, 'FM_' + CONCAT(MD5(RAND()), MD5(RAND())), 'FreshMarket API Key', 'active');

-- Insert tenant admins and users for ElectroMart (tenant_id = 1)
INSERT INTO users (tenant_id, username, email, password, full_name, phone, role, status) VALUES
(1, 'electromart_admin', 'admin@electromart.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Smith', '+1-555-1001', 'tenant_admin', 'active'),
(1, 'em_manager1', 'manager1@electromart.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sarah Johnson', '+1-555-1002', 'manager', 'active'),
(1, 'em_cashier1', 'cashier1@electromart.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mike Davis', '+1-555-1003', 'cashier', 'active'),
(1, 'em_cashier2', 'cashier2@electromart.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Emily Brown', '+1-555-1004', 'cashier', 'active'),
(1, 'em_stock1', 'stock1@electromart.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'David Wilson', '+1-555-1005', 'stock_keeper', 'active');

-- Insert tenant admins and users for FreshMarket (tenant_id = 2)
INSERT INTO users (tenant_id, username, email, password, full_name, phone, role, status) VALUES
(2, 'freshmarket_admin', 'admin@freshmarket.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Maria Garcia', '+1-555-2001', 'tenant_admin', 'active'),
(2, 'fm_manager1', 'manager1@freshmarket.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'James Martinez', '+1-555-2002', 'manager', 'active'),
(2, 'fm_cashier1', 'cashier1@freshmarket.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Lisa Anderson', '+1-555-2003', 'cashier', 'active'),
(2, 'fm_stock1', 'stock1@freshmarket.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Robert Taylor', '+1-555-2004', 'stock_keeper', 'active');

-- Insert branches for ElectroMart
INSERT INTO branches (tenant_id, name, code, address, city, phone, manager_id, status) VALUES
(1, 'ElectroMart Downtown', 'EM-DT', '123 Tech Street', 'New York', '+1-555-1100', 3, 'active'),
(1, 'ElectroMart Uptown', 'EM-UT', '789 Innovation Blvd', 'New York', '+1-555-1200', 3, 'active'),
(1, 'ElectroMart Brooklyn', 'EM-BK', '321 Digital Ave', 'Brooklyn', '+1-555-1300', 3, 'active');

-- Insert branches for FreshMarket
INSERT INTO branches (tenant_id, name, code, address, city, phone, manager_id, status) VALUES
(2, 'FreshMarket Central', 'FM-CT', '456 Market Avenue', 'Los Angeles', '+1-555-2100', 7, 'active'),
(2, 'FreshMarket West', 'FM-WS', '654 Fresh Street', 'Los Angeles', '+1-555-2200', 7, 'active');

-- Assign users to branches for ElectroMart
INSERT INTO user_branches (user_id, branch_id) VALUES
(2, 1), (2, 2), (2, 3),  -- Admin to all branches
(3, 1), (3, 2), (3, 3),  -- Manager to all branches
(4, 1),  -- Cashier 1 to Downtown
(5, 2),  -- Cashier 2 to Uptown
(6, 1), (6, 2), (6, 3);  -- Stock keeper to all branches

-- Assign users to branches for FreshMarket
INSERT INTO user_branches (user_id, branch_id) VALUES
(7, 4), (7, 5),  -- Admin to all branches
(8, 4), (8, 5),  -- Manager to all branches
(9, 4),  -- Cashier to Central
(10, 4), (10, 5);  -- Stock keeper to all branches

-- Insert categories for ElectroMart
INSERT INTO categories (tenant_id, parent_id, name, code, description, status) VALUES
(1, NULL, 'Electronics', 'ELEC', 'Electronic devices and gadgets', 'active'),
(1, 1, 'Smartphones', 'SMART', 'Mobile phones and smartphones', 'active'),
(1, 1, 'Laptops', 'LAPTOP', 'Laptop computers', 'active'),
(1, 1, 'Accessories', 'ACC', 'Electronic accessories', 'active'),
(1, NULL, 'Home Appliances', 'HOME', 'Home and kitchen appliances', 'active');

-- Insert categories for FreshMarket
INSERT INTO categories (tenant_id, parent_id, name, code, description, status) VALUES
(2, NULL, 'Fruits', 'FRUIT', 'Fresh fruits', 'active'),
(2, NULL, 'Vegetables', 'VEG', 'Fresh vegetables', 'active'),
(2, NULL, 'Dairy', 'DAIRY', 'Dairy products', 'active'),
(2, NULL, 'Bakery', 'BAKERY', 'Bakery items', 'active'),
(2, NULL, 'Beverages', 'BEV', 'Drinks and beverages', 'active');

-- Insert products for ElectroMart
INSERT INTO products (tenant_id, category_id, name, sku, barcode, unit, cost_price, selling_price, tax_rate, reorder_level, status) VALUES
(1, 2, 'iPhone 14 Pro', 'IPHONE14PRO', '1234567890123', 'piece', 899.00, 1099.00, 10.00, 5, 'active'),
(1, 2, 'Samsung Galaxy S23', 'GALAXYS23', '1234567890124', 'piece', 749.00, 949.00, 10.00, 5, 'active'),
(1, 3, 'MacBook Pro 14"', 'MBPRO14', '1234567890125', 'piece', 1799.00, 2199.00, 10.00, 3, 'active'),
(1, 3, 'Dell XPS 15', 'DELLXPS15', '1234567890126', 'piece', 1299.00, 1599.00, 10.00, 3, 'active'),
(1, 4, 'USB-C Cable', 'USBCCABLE', '1234567890127', 'piece', 5.00, 12.99, 10.00, 50, 'active'),
(1, 4, 'Wireless Mouse', 'WMOUSE', '1234567890128', 'piece', 15.00, 29.99, 10.00, 20, 'active'),
(1, 4, 'Bluetooth Headphones', 'BTHEADPHONE', '1234567890129', 'piece', 45.00, 89.99, 10.00, 15, 'active'),
(1, 5, 'Smart TV 55"', 'SMARTTV55', '1234567890130', 'piece', 399.00, 599.00, 10.00, 5, 'active'),
(1, 5, 'Air Fryer', 'AIRFRYER', '1234567890131', 'piece', 59.00, 99.99, 10.00, 10, 'active'),
(1, 5, 'Robot Vacuum', 'ROBOTVAC', '1234567890132', 'piece', 199.00, 349.99, 10.00, 5, 'active');

-- Insert products for FreshMarket
INSERT INTO products (tenant_id, category_id, name, sku, barcode, unit, cost_price, selling_price, tax_rate, reorder_level, status) VALUES
(2, 6, 'Organic Apples', 'APPLES-ORG', '2234567890123', 'kg', 1.50, 2.99, 8.50, 50, 'active'),
(2, 6, 'Bananas', 'BANANAS', '2234567890124', 'kg', 0.80, 1.49, 8.50, 100, 'active'),
(2, 6, 'Oranges', 'ORANGES', '2234567890125', 'kg', 1.20, 2.49, 8.50, 60, 'active'),
(2, 7, 'Tomatoes', 'TOMATOES', '2234567890126', 'kg', 1.00, 1.99, 8.50, 80, 'active'),
(2, 7, 'Lettuce', 'LETTUCE', '2234567890127', 'piece', 0.50, 1.29, 8.50, 40, 'active'),
(2, 7, 'Carrots', 'CARROTS', '2234567890128', 'kg', 0.70, 1.49, 8.50, 60, 'active'),
(2, 8, 'Whole Milk 1L', 'MILK-WHOLE', '2234567890129', 'piece', 1.00, 1.99, 8.50, 100, 'active'),
(2, 8, 'Cheddar Cheese', 'CHEESE-CHED', '2234567890130', 'kg', 5.00, 8.99, 8.50, 30, 'active'),
(2, 9, 'Whole Wheat Bread', 'BREAD-WW', '2234567890131', 'piece', 1.20, 2.49, 8.50, 50, 'active'),
(2, 10, 'Orange Juice 1L', 'OJ-1L', '2234567890132', 'piece', 2.00, 3.99, 8.50, 40, 'active');

-- Insert initial stock for ElectroMart branches
INSERT INTO branch_stock (branch_id, product_id, current_quantity) VALUES
-- Branch 1 (Downtown)
(1, 1, 10), (1, 2, 8), (1, 3, 5), (1, 4, 6), (1, 5, 100), (1, 6, 50), (1, 7, 30), (1, 8, 8), (1, 9, 15), (1, 10, 7),
-- Branch 2 (Uptown)
(2, 1, 12), (2, 2, 10), (2, 3, 4), (2, 4, 5), (2, 5, 80), (2, 6, 40), (2, 7, 25), (2, 8, 6), (2, 9, 12), (2, 10, 5),
-- Branch 3 (Brooklyn)
(3, 1, 8), (3, 2, 7), (3, 3, 3), (3, 4, 4), (3, 5, 90), (3, 6, 45), (3, 7, 28), (3, 8, 7), (3, 9, 14), (3, 10, 6);

-- Insert initial stock for FreshMarket branches
INSERT INTO branch_stock (branch_id, product_id, current_quantity) VALUES
-- Branch 4 (Central)
(4, 11, 150), (4, 12, 200), (4, 13, 120), (4, 14, 180), (4, 15, 80), (4, 16, 140), (4, 17, 200), (4, 18, 60), (4, 19, 100), (4, 20, 80),
-- Branch 5 (West)
(5, 11, 130), (5, 12, 180), (5, 13, 100), (5, 14, 160), (5, 15, 70), (5, 16, 120), (5, 17, 180), (5, 18, 50), (5, 19, 90), (5, 20, 70);

-- Insert suppliers for ElectroMart
INSERT INTO suppliers (tenant_id, name, contact_person, phone, email, address, city, status) VALUES
(1, 'TechDistributors Inc', 'Robert Chen', '+1-555-3001', 'sales@techdist.com', '100 Supply Chain Dr', 'New York', 'active'),
(1, 'Global Electronics', 'Susan Lee', '+1-555-3002', 'info@globalelec.com', '200 Wholesale Ave', 'New Jersey', 'active');

-- Insert suppliers for FreshMarket
INSERT INTO suppliers (tenant_id, name, contact_person, phone, email, address, city, status) VALUES
(2, 'Fresh Farms Co', 'Tom Anderson', '+1-555-4001', 'orders@freshfarms.com', '300 Farm Road', 'California', 'active'),
(2, 'Organic Produce Ltd', 'Jennifer White', '+1-555-4002', 'contact@organicproduce.com', '400 Green Street', 'California', 'active');

-- Insert customers for ElectroMart
INSERT INTO customers (tenant_id, name, phone, email, total_sales, total_purchases, last_purchase_date) VALUES
(1, 'Michael Thompson', '+1-555-5001', 'michael.t@email.com', 0, 0, NULL),
(1, 'Jennifer Williams', '+1-555-5002', 'jennifer.w@email.com', 0, 0, NULL),
(1, 'Corporate Client ABC', '+1-555-5003', 'procurement@abc.com', 0, 0, NULL);

-- Insert customers for FreshMarket
INSERT INTO customers (tenant_id, name, phone, email, total_sales, total_purchases, last_purchase_date) VALUES
(2, 'Alice Johnson', '+1-555-6001', 'alice.j@email.com', 0, 0, NULL),
(2, 'Bob Miller', '+1-555-6002', 'bob.m@email.com', 0, 0, NULL),
(2, 'Restaurant XYZ', '+1-555-6003', 'orders@restaurantxyz.com', 0, 0, NULL);

-- Insert sample sales for ElectroMart
INSERT INTO sales (tenant_id, branch_id, customer_id, invoice_number, sale_date, subtotal, tax_amount, discount_amount, total, payment_method, amount_paid, change_amount, status, cashier_id) VALUES
(1, 1, 1, 'INV-20250101-001', '2025-01-15 10:30:00', 1098.99, 109.90, 0.00, 1208.89, 'card', 1208.89, 0.00, 'completed', 4),
(1, 1, 2, 'INV-20250102-002', '2025-01-16 14:20:00', 142.98, 14.30, 5.00, 152.28, 'cash', 160.00, 7.72, 'completed', 4),
(1, 2, NULL, 'INV-20250103-003', '2025-01-17 11:15:00', 2199.00, 219.90, 0.00, 2418.90, 'card', 2418.90, 0.00, 'completed', 5),
(1, 1, 3, 'INV-20250104-004', '2025-01-18 16:45:00', 1549.00, 154.90, 50.00, 1653.90, 'card', 1653.90, 0.00, 'completed', 4),
(1, 3, NULL, 'INV-20250105-005', '2025-01-19 09:30:00', 89.99, 9.00, 0.00, 98.99, 'cash', 100.00, 1.01, 'completed', 4);

-- Insert sale items for ElectroMart
INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, tax_rate, tax_amount, discount_amount, line_total) VALUES
-- Sale 1
(1, 1, 1, 1099.00, 10.00, 109.90, 0.00, 1208.90),
-- Sale 2
(2, 5, 5, 12.99, 10.00, 6.50, 2.50, 71.45),
(2, 6, 2, 29.99, 10.00, 6.00, 2.50, 65.98),
-- Sale 3
(3, 3, 1, 2199.00, 10.00, 219.90, 0.00, 2418.90),
-- Sale 4
(4, 4, 1, 1599.00, 10.00, 159.90, 50.00, 1708.90),
-- Sale 5
(5, 7, 1, 89.99, 10.00, 9.00, 0.00, 98.99);

-- Insert sample sales for FreshMarket
INSERT INTO sales (tenant_id, branch_id, customer_id, invoice_number, sale_date, subtotal, tax_amount, discount_amount, total, payment_method, amount_paid, change_amount, status, cashier_id) VALUES
(2, 4, 4, 'INV-20250101-FM001', '2025-01-15 08:30:00', 12.46, 1.06, 0.00, 13.52, 'cash', 15.00, 1.48, 'completed', 9),
(2, 4, 5, 'INV-20250102-FM002', '2025-01-16 10:15:00', 8.96, 0.76, 0.00, 9.72, 'cash', 10.00, 0.28, 'completed', 9),
(2, 5, 6, 'INV-20250103-FM003', '2025-01-17 12:30:00', 45.83, 3.90, 0.00, 49.73, 'card', 49.73, 0.00, 'completed', 9),
(2, 4, NULL, 'INV-20250104-FM004', '2025-01-18 15:20:00', 7.47, 0.64, 0.00, 8.11, 'cash', 10.00, 1.89, 'completed', 9);

-- Insert sale items for FreshMarket
INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, tax_rate, tax_amount, discount_amount, line_total) VALUES
-- Sale 6
(6, 11, 3, 2.99, 8.50, 0.76, 0.00, 9.73),
(6, 14, 2, 1.99, 8.50, 0.34, 0.00, 4.32),
-- Sale 7
(7, 12, 5, 1.49, 8.50, 0.63, 0.00, 8.08),
(7, 15, 1, 1.29, 8.50, 0.11, 0.00, 1.40),
-- Sale 8
(8, 17, 10, 1.99, 8.50, 1.69, 0.00, 21.59),
(8, 18, 3, 8.99, 8.50, 2.30, 0.00, 29.27),
-- Sale 9
(9, 13, 3, 2.49, 8.50, 0.64, 0.00, 8.11);

-- Insert stock movements for sales
INSERT INTO stock_movements (tenant_id, branch_id, product_id, type, quantity, cost, reference, created_by, created_at) VALUES
-- ElectroMart sales
(1, 1, 1, 'sale', -1, 899.00, 'INV-20250101-001', 4, '2025-01-15 10:30:00'),
(1, 1, 5, 'sale', -5, 5.00, 'INV-20250102-002', 4, '2025-01-16 14:20:00'),
(1, 1, 6, 'sale', -2, 15.00, 'INV-20250102-002', 4, '2025-01-16 14:20:00'),
(1, 2, 3, 'sale', -1, 1799.00, 'INV-20250103-003', 5, '2025-01-17 11:15:00'),
(1, 1, 4, 'sale', -1, 1299.00, 'INV-20250104-004', 4, '2025-01-18 16:45:00'),
(1, 3, 7, 'sale', -1, 45.00, 'INV-20250105-005', 4, '2025-01-19 09:30:00'),
-- FreshMarket sales
(2, 4, 11, 'sale', -3, 1.50, 'INV-20250101-FM001', 9, '2025-01-15 08:30:00'),
(2, 4, 14, 'sale', -2, 1.00, 'INV-20250101-FM001', 9, '2025-01-15 08:30:00'),
(2, 4, 12, 'sale', -5, 0.80, 'INV-20250102-FM002', 9, '2025-01-16 10:15:00'),
(2, 4, 15, 'sale', -1, 0.50, 'INV-20250102-FM002', 9, '2025-01-16 10:15:00'),
(2, 5, 17, 'sale', -10, 1.00, 'INV-20250103-FM003', 9, '2025-01-17 12:30:00'),
(2, 5, 18, 'sale', -3, 5.00, 'INV-20250103-FM003', 9, '2025-01-17 12:30:00'),
(2, 4, 13, 'sale', -3, 1.20, 'INV-20250104-FM004', 9, '2025-01-18 15:20:00');

-- Insert subscriptions for tenants
INSERT INTO tenant_subscriptions (tenant_id, plan_id, status, current_period_start, current_period_end) VALUES
(1, 2, 'active', '2025-01-01 00:00:00', '2025-02-01 00:00:00'),
(2, 1, 'active', '2025-01-01 00:00:00', '2025-02-01 00:00:00');

-- Insert subscription invoices
INSERT INTO invoices (tenant_id, subscription_id, invoice_number, invoice_date, due_date, subtotal, tax_amount, total, status, paid_at) VALUES
(1, 1, 'SUB-INV-20250101-001', '2025-01-01', '2025-01-15', 79.99, 8.00, 87.99, 'paid', '2025-01-02 10:00:00'),
(2, 2, 'SUB-INV-20250101-002', '2025-01-01', '2025-01-15', 29.99, 3.00, 32.99, 'paid', '2025-01-03 14:30:00');

-- Insert payments for subscriptions
INSERT INTO payments (tenant_id, invoice_id, payment_method, amount, transaction_id, status, payment_date) VALUES
(1, 1, 'dummy', 87.99, 'TXN-' . CONCAT(MD5(RAND())), 'completed', '2025-01-02 10:00:00'),
(2, 2, 'dummy', 32.99, 'TXN-' . CONCAT(MD5(RAND())), 'completed', '2025-01-03 14:30:00');

-- Insert usage tracking
INSERT INTO usage_tracking (tenant_id, metric_type, metric_value, recorded_at) VALUES
(1, 'branches', 3, '2025-01-20 00:00:00'),
(1, 'products', 10, '2025-01-20 00:00:00'),
(1, 'users', 5, '2025-01-20 00:00:00'),
(1, 'invoices', 5, '2025-01-20 00:00:00'),
(2, 'branches', 2, '2025-01-20 00:00:00'),
(2, 'products', 10, '2025-01-20 00:00:00'),
(2, 'users', 4, '2025-01-20 00:00:00'),
(2, 'invoices', 4, '2025-01-20 00:00:00');

-- Insert sample purchase orders
INSERT INTO purchase_orders (tenant_id, branch_id, supplier_id, po_number, order_date, expected_date, status, subtotal, tax_amount, total, created_by) VALUES
(1, 1, 1, 'PO-20250110-001', '2025-01-10', '2025-01-20', 'received', 5000.00, 500.00, 5500.00, 3),
(2, 4, 3, 'PO-20250112-001', '2025-01-12', '2025-01-15', 'received', 800.00, 68.00, 868.00, 8);

-- Insert purchase order items
INSERT INTO purchase_order_items (po_id, product_id, quantity, cost, received_quantity) VALUES
(1, 1, 5, 899.00, 5),
(1, 2, 5, 749.00, 5),
(2, 11, 100, 1.50, 100),
(2, 12, 100, 0.80, 100);

-- Update customer stats after sales
UPDATE customers SET total_sales = 1208.89, total_purchases = 1, last_purchase_date = '2025-01-15 10:30:00' WHERE id = 1;
UPDATE customers SET total_sales = 152.28, total_purchases = 1, last_purchase_date = '2025-01-16 14:20:00' WHERE id = 2;
UPDATE customers SET total_sales = 1653.90, total_purchases = 1, last_purchase_date = '2025-01-18 16:45:00' WHERE id = 3;
UPDATE customers SET total_sales = 13.52, total_purchases = 1, last_purchase_date = '2025-01-15 08:30:00' WHERE id = 4;
UPDATE customers SET total_sales = 9.72, total_purchases = 1, last_purchase_date = '2025-01-16 10:15:00' WHERE id = 5;
UPDATE customers SET total_sales = 49.73, total_purchases = 1, last_purchase_date = '2025-01-17 12:30:00' WHERE id = 6;

-- Update branch stock based on sales
UPDATE branch_stock SET current_quantity = current_quantity - 1 WHERE branch_id = 1 AND product_id = 1;
UPDATE branch_stock SET current_quantity = current_quantity - 5 WHERE branch_id = 1 AND product_id = 5;
UPDATE branch_stock SET current_quantity = current_quantity - 2 WHERE branch_id = 1 AND product_id = 6;
UPDATE branch_stock SET current_quantity = current_quantity - 1 WHERE branch_id = 2 AND product_id = 3;
UPDATE branch_stock SET current_quantity = current_quantity - 1 WHERE branch_id = 1 AND product_id = 4;
UPDATE branch_stock SET current_quantity = current_quantity - 1 WHERE branch_id = 3 AND product_id = 7;
UPDATE branch_stock SET current_quantity = current_quantity - 3 WHERE branch_id = 4 AND product_id = 11;
UPDATE branch_stock SET current_quantity = current_quantity - 2 WHERE branch_id = 4 AND product_id = 14;
UPDATE branch_stock SET current_quantity = current_quantity - 5 WHERE branch_id = 4 AND product_id = 12;
UPDATE branch_stock SET current_quantity = current_quantity - 1 WHERE branch_id = 4 AND product_id = 15;
UPDATE branch_stock SET current_quantity = current_quantity - 10 WHERE branch_id = 5 AND product_id = 17;
UPDATE branch_stock SET current_quantity = current_quantity - 3 WHERE branch_id = 5 AND product_id = 18;
UPDATE branch_stock SET current_quantity = current_quantity - 3 WHERE branch_id = 4 AND product_id = 13;
