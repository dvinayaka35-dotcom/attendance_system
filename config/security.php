<?php
// config/security.php

// Start session securely
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400, // 1 day
        'path' => '/',
        'domain' => '',
        'secure' => isset($_SERVER['HTTPS']), // true if HTTPS
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
    session_start();
}

// Generate CSRF Token
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Validate CSRF Token
function validate_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die(json_encode(["status" => "error", "message" => "CSRF validation failed."]));
    }
}

// Ensure user is logged in
function require_login($role = null) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: /smart_attendance/index.php");
        exit;
    }
    
    if ($role && $_SESSION['role'] !== $role) {
        http_response_code(403);
        die("Unauthorized access.");
    }
}
?>
