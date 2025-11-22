<?php
// FILE: /app/core/View.php

/**
 * View Helper Class
 * Provides helper functions for views
 */
class View {

    /**
     * Escape output for HTML
     */
    public static function escape($string) {
        return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Format date
     */
    public static function formatDate($date, $format = 'Y-m-d H:i:s') {
        if (empty($date)) {
            return '';
        }
        return date($format, strtotime($date));
    }

    /**
     * Format currency
     */
    public static function formatCurrency($amount, $currency = '$') {
        return $currency . number_format($amount, 2);
    }

    /**
     * Format number
     */
    public static function formatNumber($number, $decimals = 2) {
        return number_format($number, $decimals);
    }

    /**
     * Generate CSRF input field
     */
    public static function csrfField() {
        $token = $_SESSION[CSRF_TOKEN_NAME] ?? '';
        return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . $token . '">';
    }

    /**
     * Check if current page matches route
     */
    public static function isActive($route) {
        $currentRoute = $_GET['url'] ?? '';
        return strpos($currentRoute, $route) === 0 ? 'active' : '';
    }

    /**
     * Get asset URL
     */
    public static function asset($path) {
        return APP_URL . '/public/' . ltrim($path, '/');
    }

    /**
     * Truncate text
     */
    public static function truncate($text, $length = 100, $suffix = '...') {
        if (strlen($text) > $length) {
            return substr($text, 0, $length) . $suffix;
        }
        return $text;
    }

    /**
     * Generate pagination links
     */
    public static function pagination($total, $perPage, $currentPage, $baseUrl) {
        $totalPages = ceil($total / $perPage);

        if ($totalPages <= 1) {
            return '';
        }

        $html = '<nav><ul class="pagination">';

        // Previous button
        if ($currentPage > 1) {
            $html .= '<li><a href="' . $baseUrl . '?page=' . ($currentPage - 1) . '">&laquo; Previous</a></li>';
        }

        // Page numbers
        for ($i = 1; $i <= $totalPages; $i++) {
            if ($i == $currentPage) {
                $html .= '<li class="active"><span>' . $i . '</span></li>';
            } else {
                $html .= '<li><a href="' . $baseUrl . '?page=' . $i . '">' . $i . '</a></li>';
            }
        }

        // Next button
        if ($currentPage < $totalPages) {
            $html .= '<li><a href="' . $baseUrl . '?page=' . ($currentPage + 1) . '">Next &raquo;</a></li>';
        }

        $html .= '</ul></nav>';

        return $html;
    }

    /**
     * Display flash message
     */
    public static function flash($key) {
        if (isset($_SESSION[$key])) {
            $message = $_SESSION[$key];
            unset($_SESSION[$key]);

            $class = $key === 'error' ? 'alert-danger' : 'alert-success';

            return '<div class="alert ' . $class . ' alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        ' . self::escape($message) . '
                    </div>';
        }
        return '';
    }
}
