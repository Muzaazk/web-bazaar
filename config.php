<?php
// Database configuration
define('DB_HOST', 'sql205.infinityfree.com');
define('DB_USER', 'if0_40840274');
define('DB_PASS', 'XyEJEUrDcNiIZ');
define('DB_NAME', 'if0_40840274_bazar_kelas');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

// Set charset to UTF-8
$conn->set_charset("utf8mb4");

// Admin credentials (hardcoded)
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD', 'admin666');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
