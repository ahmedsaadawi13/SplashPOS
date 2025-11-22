<?php
// FILE: /app/core/Controller.php

/**
 * Base Controller Class
 * Provides common functionality for all controllers
 */
class Controller {

    /**
     * Load model
     */
    protected function model($model) {
        $modelPath = APP_PATH . '/models/' . $model . '.php';

        if (file_exists($modelPath)) {
            require_once $modelPath;
            return new $model();
        }

        die("Model {$model} not found");
    }

    /**
     * Load view
     */
    protected function view($view, $data = []) {
        $viewPath = APP_PATH . '/views/' . $view . '.php';

        if (file_exists($viewPath)) {
            // Extract data array to variables
            extract($data);

            // Include view file
            require_once $viewPath;
        } else {
            die("View {$view} not found");
        }
    }

    /**
     * Redirect to URL
     */
    protected function redirect($path) {
        header('Location: ' . APP_URL . '/' . ltrim($path, '/'));
        exit;
    }

    /**
     * Return JSON response
     */
    protected function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Check if user is authenticated
     */
    protected function requireAuth() {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('auth/login');
        }
    }

    /**
     * Check if user has required role
     */
    protected function requireRole($roles) {
        $this->requireAuth();

        if (!is_array($roles)) {
            $roles = [$roles];
        }

        if (!in_array($_SESSION['role'], $roles)) {
            $_SESSION['error'] = 'Access denied. Insufficient permissions.';
            $this->redirect('dashboard');
        }
    }

    /**
     * Get current user
     */
    protected function getCurrentUser() {
        if (isset($_SESSION['user_id'])) {
            $userModel = $this->model('User');
            return $userModel->find($_SESSION['user_id']);
        }
        return null;
    }

    /**
     * Validate CSRF token
     */
    protected function validateCSRF() {
        $token = $_POST[CSRF_TOKEN_NAME] ?? '';

        if (!isset($_SESSION[CSRF_TOKEN_NAME]) || $token !== $_SESSION[CSRF_TOKEN_NAME]) {
            die('CSRF token validation failed');
        }
    }

    /**
     * Generate CSRF token
     */
    protected function generateCSRF() {
        if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
            $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
        }
        return $_SESSION[CSRF_TOKEN_NAME];
    }

    /**
     * Sanitize input
     */
    protected function sanitize($data) {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->sanitize($value);
            }
        } else {
            $data = htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
        }
        return $data;
    }

    /**
     * Validate input
     */
    protected function validate($data, $rules) {
        $errors = [];

        foreach ($rules as $field => $rule) {
            $rulesList = explode('|', $rule);

            foreach ($rulesList as $r) {
                // Required validation
                if ($r === 'required' && empty($data[$field])) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
                    break;
                }

                // Email validation
                if ($r === 'email' && !empty($data[$field]) && !filter_var($data[$field], FILTER_VALIDATE_EMAIL)) {
                    $errors[$field] = 'Invalid email format';
                    break;
                }

                // Numeric validation
                if ($r === 'numeric' && !empty($data[$field]) && !is_numeric($data[$field])) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' must be numeric';
                    break;
                }

                // Min length validation
                if (strpos($r, 'min:') === 0) {
                    $min = (int)substr($r, 4);
                    if (!empty($data[$field]) && strlen($data[$field]) < $min) {
                        $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . " must be at least {$min} characters";
                        break;
                    }
                }

                // Max length validation
                if (strpos($r, 'max:') === 0) {
                    $max = (int)substr($r, 4);
                    if (!empty($data[$field]) && strlen($data[$field]) > $max) {
                        $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . " must not exceed {$max} characters";
                        break;
                    }
                }
            }
        }

        return $errors;
    }

    /**
     * Set flash message
     */
    protected function setFlash($key, $message) {
        $_SESSION[$key] = $message;
    }

    /**
     * Get and clear flash message
     */
    protected function getFlash($key) {
        if (isset($_SESSION[$key])) {
            $message = $_SESSION[$key];
            unset($_SESSION[$key]);
            return $message;
        }
        return null;
    }
}
