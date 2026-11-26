<?php
/**
 * Database Configuration & MySQLi Connection
 *
 * Include this file in any PHP page that needs database access:
 *   require_once __DIR__ . '/../config/db.php';
 *
 * Exposes the MySQLi connection object as: $conn
 */

// Database credentials (default XAMPP settings)
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'restaurant_cms';

// Connect to MySQL using MySQLi (try/catch handles PHP 8.1+ strict mode cleanly)
try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

    // Fallback check in case mysqli_report() strict exceptions are disabled
    if ($conn->connect_error) {
        die('Database connection failed: ' . htmlspecialchars($conn->connect_error));
    }

    // Use UTF-8 (utf8mb4) so special characters and symbols are stored properly
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    // Stop execution and display a clear error message if connection fails
    die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
}
