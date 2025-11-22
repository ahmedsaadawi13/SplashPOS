<?php
// FILE: /config/config.php

/**
 * SplashPOS Configuration File
 * Loads environment variables and defines application constants
 */

// Load environment variables from .env file
if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        list($key, $value) = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (!array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
        }
    }
}

/**
 * Get environment variable with fallback
 */
function env($key, $default = null) {
    return isset($_ENV[$key]) ? $_ENV[$key] : $default;
}

// Application settings
define('APP_NAME', env('APP_NAME', 'SplashPOS'));
define('APP_ENV', env('APP_ENV', 'production'));
define('APP_DEBUG', env('APP_DEBUG', 'false') === 'true');
define('APP_URL', env('APP_URL', 'http://localhost'));
define('APP_TIMEZONE', env('APP_TIMEZONE', 'UTC'));

// Set timezone
date_default_timezone_set(APP_TIMEZONE);

// Path settings
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('UPLOAD_PATH', STORAGE_PATH . '/uploads');
define('CACHE_PATH', STORAGE_PATH . '/cache');

// Database settings
define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_PORT', env('DB_PORT', '3306'));
define('DB_NAME', env('DB_NAME', 'splashpos'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));

// Session settings
define('SESSION_LIFETIME', (int)env('SESSION_LIFETIME', 7200));

// Security settings
define('CSRF_TOKEN_NAME', env('CSRF_TOKEN_NAME', 'csrf_token'));

// File upload settings
define('UPLOAD_MAX_SIZE', (int)env('UPLOAD_MAX_SIZE', 5242880)); // 5MB
define('ALLOWED_IMAGE_TYPES', explode(',', env('ALLOWED_IMAGE_TYPES', 'jpg,jpeg,png,gif')));
define('ALLOWED_IMPORT_TYPES', explode(',', env('ALLOWED_IMPORT_TYPES', 'csv,xlsx')));

// Pagination
define('ITEMS_PER_PAGE', (int)env('ITEMS_PER_PAGE', 20));

// API settings
define('API_RATE_LIMIT', (int)env('API_RATE_LIMIT', 100));

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
    session_set_cookie_params(SESSION_LIFETIME);
    session_start();
}
