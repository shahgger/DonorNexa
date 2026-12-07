<?php
/**
 * DonorNexa - Application Configuration
 * Complies with OWASP security practices, strict session parameters,
 * and standard Pakistani timezone.
 */

// Strict error reporting for development and structured logging
error_reporting(E_ALL);
ini_set('display_errors', '0'); // Errors handled gracefully via custom error templates
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Set standardized timezone
date_default_timezone_set('Asia/Karachi');

// Secure Session Configuration
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_samesite', 'Lax');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        ini_set('session.cookie_secure', '1');
    }
    session_start();
}

// NOTE: the base URL (e.g. /DonorNexa) is detected in includes/bootstrap.php

return [
    'app_name' => 'DonorNexa',
    'tagline' => 'Connecting Donors. Bridging Lives. Saving Hope.',
    'timezone' => 'Asia/Karachi',
    'upload_max_size_photo' => 2 * 1024 * 1024, // 2MB
    'upload_max_size_pdf' => 5 * 1024 * 1024,   // 5MB
    'allowed_photo_mimes' => ['image/jpeg', 'image/png'],
    'allowed_pdf_mimes' => ['application/pdf'],
    'default_cooldown_days' => 90,
    'max_critical_requests' => 3,
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'dbname' => 'donornexa',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4'
    ]
];
