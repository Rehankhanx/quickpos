<?php
/**
 * Backup Database AJAX Handler
 * QuickPOS - Point of Sale System
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);

session_start();

// Check login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

// Database connection
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'quickpos_db';

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}
$conn->set_charset("utf8mb4");

// Create backups folder if not exists
$backupFolder = '../backups';
if (!file_exists($backupFolder)) {
    mkdir($backupFolder, 0755, true);
}

// Generate filename
$filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
$filepath = $backupFolder . '/' . $filename;

// Get all tables
$tables = [];
$result = $conn->query("SHOW TABLES");
while ($row = $result->fetch_row()) {
    $tables[] = $row[0];
}

// Build SQL content
$sql = "-- QuickPOS Database Backup\n";
$sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
$sql .= "-- Database: $dbname\n\n";
$sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

foreach ($tables as $table) {
    // Table structure
    $result = $conn->query("SHOW CREATE TABLE `$table`");
    $row = $result->fetch_row();
    $sql .= "-- Table: $table\n";
    $sql .= "DROP TABLE IF EXISTS `$table`;\n";
    $sql .= $row[1] . ";\n\n";
    
    // Table data
    $result = $conn->query("SELECT * FROM `$table`");
    if ($result->num_rows > 0) {
        $sql .= "-- Data for $table\n";
        while ($row = $result->fetch_assoc()) {
            $values = [];
            foreach ($row as $value) {
                if ($value === null) {
                    $values[] = 'NULL';
                } else {
                    $values[] = "'" . $conn->real_escape_string($value) . "'";
                }
            }
            $sql .= "INSERT INTO `$table` VALUES (" . implode(', ', $values) . ");\n";
        }
        $sql .= "\n";
    }
}

$sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

// Save to file
if (file_put_contents($filepath, $sql)) {
    // Also output for download
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($sql));
    echo $sql;
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Failed to create backup file']);
}

$conn->close();
?>
