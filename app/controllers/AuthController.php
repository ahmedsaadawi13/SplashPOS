<?php
// FILE: /app/controllers/AuthController.php

/**
 * AuthController
 * Handles user authentication
 */
class AuthController extends Controller {

    /**
     * Show login form
     */
    public function login() {
        // Redirect if already logged in
        if (isLoggedIn()) {
            $this->redirect('dashboard');
        }

        $data = [
            'title' => 'Login',
            'csrf_token' => $this->generateCSRF(),
            'error' => $this->getFlash('error')
        ];

        $this->view('auth/login', $data);
    }

    /**
     * Process login
     */
    public function authenticate() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('auth/login');
        }

        $this->validateCSRF();

        $username = $this->sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        // Validate input
        $errors = $this->validate([
            'username' => $username,
            'password' => $password
        ], [
            'username' => 'required',
            'password' => 'required'
        ]);

        if (!empty($errors)) {
            $this->setFlash('error', 'Username and password are required');
            $this->redirect('auth/login');
        }

        // Authenticate
        $userModel = $this->model('User');
        $result = $userModel->authenticate($username, $password);

        if ($result['success']) {
            $user = $result['user'];

            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['tenant_id'] = $user['tenant_id'];

            // Log activity
            logActivity('login', 'User logged in', $user['id'], $user['tenant_id']);

            $this->redirect('dashboard');
        } else {
            $this->setFlash('error', $result['message']);
            $this->redirect('auth/login');
        }
    }

    /**
     * Logout
     */
    public function logout() {
        // Log activity before destroying session
        if (isLoggedIn()) {
            logActivity('logout', 'User logged out');
        }

        // Destroy session
        session_destroy();

        // Redirect to login
        $this->redirect('auth/login');
    }
}
