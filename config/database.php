<?php
/**
 * Database Configuration
 * QuickPOS - Point of Sale System
 * 
 * Configure your MySQL connection settings here
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');  // Default XAMPP has no password
define('DB_NAME', 'quickpos_db');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

// Check connection
if ($conn->connect_error) {
    die(json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]));
}

// Create database if not exists
$sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME;
if ($conn->query($sql) === FALSE) {
    die(json_encode([
        'success' => false,
        'message' => 'Error creating database: ' . $conn->error
    ]));
}

// Select the database
$conn->select_db(DB_NAME);

// Set charset to utf8mb4
$conn->set_charset("utf8mb4");

// Set timezone
date_default_timezone_set('Asia/Kolkata'); // Change to your timezone

// Auto-create users table if it doesn't exist
$tableCheck = $conn->query("SHOW TABLES LIKE 'users'");
if ($tableCheck->num_rows == 0) {
    // Redirect to setup
    if (basename($_SERVER['PHP_SELF']) !== 'setup.php') {
        header('Location: ' . (strpos($_SERVER['PHP_SELF'], '/ajax/') !== false ? '../' : '') . 'setup.php');
        exit;
    }
}

/**
 * Helper function for prepared statements
 * @param string $sql SQL query with placeholders
 * @param string $types Types string (s=string, i=integer, d=double, b=blob)
 * @param array $params Parameters to bind
 * @return mysqli_stmt|false
 */
function prepareAndExecute($conn, $sql, $types = '', $params = []) {
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        return false;
    }
    
    if (!empty($types) && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    return $stmt;
}

/**
 * Sanitize input data
 * @param mixed $data
 * @return mixed
 */
function sanitize($data) {
    global $conn;
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(strip_tags(trim($conn->real_escape_string($data))));
}

/**
 * Generate unique invoice number
 * @return string
 */
function generateInvoiceNumber($conn) {
    $prefix = 'INV-';
    $date = date('Ymd');
    
    // Get the last invoice number for today
    $sql = "SELECT invoice_number FROM sales WHERE DATE(created_at) = CURDATE() ORDER BY id DESC LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $lastNum = intval(substr($row['invoice_number'], -4));
        $newNum = $lastNum + 1;
    } else {
        $newNum = 1;
    }
    
    return $prefix . $date . '-' . str_pad($newNum, 4, '0', STR_PAD_LEFT);
}

/**
 * Format currency
 * @param float $amount
 * @return string
 */
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}
?>
