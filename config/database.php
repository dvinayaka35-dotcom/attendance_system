<?php
// config/database.php

$host = 'localhost';
$db   = 'smart_attendance';
$user = 'root'; // Change as needed for production
$pass = '';     // Change as needed for production
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // Log error securely in production, don't echo directly
    error_log("Database Connection Failed: " . $e->getMessage());
    die(json_encode(["status" => "error", "message" => "Database connection failed. Please contact admin."]));
}
?>
