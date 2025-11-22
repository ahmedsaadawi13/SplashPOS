<?php
// FILE: /tests/BasicTest.php

/**
 * Basic Functional Tests for SplashPOS
 * Run from command line: php tests/BasicTest.php
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';
require_once APP_PATH . '/core/Database.php';

class BasicTest {

    private $db;
    private $passed = 0;
    private $failed = 0;

    public function __construct() {
        $this->db = new Database();
    }

    public function run() {
        echo "SplashPOS Basic Functional Tests\n";
        echo "=================================\n\n";

        $this->testDatabaseConnection();
        $this->testTenantIsolation();
        $this->testProductModel();
        $this->testStockCalculation();
        $this->testSubscriptionLimits();

        echo "\n=================================\n";
        echo "Test Results: {$this->passed} passed, {$this->failed} failed\n";

        if ($this->failed > 0) {
            echo "\nSome tests failed. Please check the errors above.\n";
            exit(1);
        } else {
            echo "\nAll tests passed!\n";
            exit(0);
        }
    }

    private function testDatabaseConnection() {
        echo "Test: Database Connection... ";

        try {
            $sql = "SELECT 1";
            $this->db->query($sql);
            $result = $this->db->fetch();

            if ($result) {
                $this->pass();
            } else {
                $this->fail("Failed to execute query");
            }
        } catch (Exception $e) {
            $this->fail($e->getMessage());
        }
    }

    private function testTenantIsolation() {
        echo "Test: Tenant Isolation... ";

        try {
            // Check that tenants exist
            $sql = "SELECT COUNT(*) as count FROM tenants";
            $this->db->query($sql);
            $result = $this->db->fetch();

            if ($result['count'] >= 2) {
                // Check that products are isolated by tenant
                $sql = "SELECT DISTINCT tenant_id FROM products ORDER BY tenant_id";
                $this->db->query($sql);
                $tenants = $this->db->fetchAll();

                if (count($tenants) >= 2) {
                    $this->pass();
                } else {
                    $this->fail("Products not properly isolated by tenant");
                }
            } else {
                $this->fail("Not enough tenants in database");
            }
        } catch (Exception $e) {
            $this->fail($e->getMessage());
        }
    }

    private function testProductModel() {
        echo "Test: Product Model... ";

        try {
            require_once APP_PATH . '/core/Model.php';
            require_once APP_PATH . '/models/Product.php';

            $productModel = new Product();

            // Test finding a product
            $product = $productModel->find(1);

            if ($product && isset($product['id']) && isset($product['name']) && isset($product['sku'])) {
                $this->pass();
            } else {
                $this->fail("Product model not returning expected data");
            }
        } catch (Exception $e) {
            $this->fail($e->getMessage());
        }
    }

    private function testStockCalculation() {
        echo "Test: Stock Calculation... ";

        try {
            // Get a product's stock from branch_stock
            $sql = "SELECT bs.current_quantity, p.name
                    FROM branch_stock bs
                    INNER JOIN products p ON bs.product_id = p.id
                    LIMIT 1";

            $this->db->query($sql);
            $stock = $this->db->fetch();

            if ($stock && isset($stock['current_quantity'])) {
                // Check that stock is a valid number
                if (is_numeric($stock['current_quantity'])) {
                    $this->pass();
                } else {
                    $this->fail("Stock quantity is not numeric");
                }
            } else {
                $this->fail("No stock records found");
            }
        } catch (Exception $e) {
            $this->fail($e->getMessage());
        }
    }

    private function testSubscriptionLimits() {
        echo "Test: Subscription Limits... ";

        try {
            $sql = "SELECT ts.*, sp.max_branches, sp.max_products, sp.max_users
                    FROM tenant_subscriptions ts
                    INNER JOIN subscription_plans sp ON ts.plan_id = sp.id
                    WHERE ts.status = 'active'
                    LIMIT 1";

            $this->db->query($sql);
            $subscription = $this->db->fetch();

            if ($subscription && isset($subscription['max_branches']) && isset($subscription['max_products'])) {
                // Verify limits are numeric
                if (is_numeric($subscription['max_branches']) && is_numeric($subscription['max_products'])) {
                    $this->pass();
                } else {
                    $this->fail("Subscription limits are not numeric");
                }
            } else {
                $this->fail("No active subscriptions found");
            }
        } catch (Exception $e) {
            $this->fail($e->getMessage());
        }
    }

    private function pass() {
        echo "✓ PASSED\n";
        $this->passed++;
    }

    private function fail($message = '') {
        echo "✗ FAILED";
        if ($message) {
            echo " - " . $message;
        }
        echo "\n";
        $this->failed++;
    }
}

// Run tests
$test = new BasicTest();
$test->run();
