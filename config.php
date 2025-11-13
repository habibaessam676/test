<?php
/*
 * 🌸 DATABASE CONFIGURATION — ELÉGANCIA PERFUME STORE
 * This file connects our website to the MySQL database.
 * It handles:
 * - Customer sign-ups and information
 * - Perfume orders and total prices
 * - Any future products or features
 */

// 🗄️ Database connection details
define('DB_HOST', 'localhost');         // Local server (XAMPP / WAMP)
define('DB_USERNAME', 'root');          // Default username
define('DB_PASSWORD', '');              // Default password (empty for local)
define('DB_NAME', 'elegancia');         // Your database name (change if different)

// 💫 Function to connect to the database
function getDatabaseConnection() {
    $connection = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);

    // Check for connection error
    if ($connection->connect_error) {
        die("❌ Database connection failed: " . $connection->connect_error);
    }

    // Set UTF-8 encoding for proper text handling
    $connection->set_charset("utf8");

    return $connection;
}

// 🔒 Function to close connection safely
function closeDatabaseConnection($connection) {
    if ($connection) {
        $connection->close();
    }
}

// 🧩 Development settings (for debugging during testing)
error_reporting(E_ALL);       // Show all errors
ini_set('display_errors', 1); // Display them on the webpage
date_default_timezone_set('Africa/Cairo'); // Egypt timezone
?>
