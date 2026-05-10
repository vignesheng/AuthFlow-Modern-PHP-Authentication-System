<?php
// ── Database Configuration ──
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // change if different
define('DB_PASS', '');           // your MySQL password
define('DB_NAME', 'auth_system');

function getDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Database connection failed: " . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
    return $conn;
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
