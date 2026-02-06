<?php
/**
 * Delete Customer AJAX Handler
 * QuickPOS - Point of Sale System
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');

session_start();

// Database connection
$conn = new mysqli('localhost', 'root', '', 'quickpos_db');
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}
$conn->set_charset("utf8mb4");

// Check login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid customer ID']);
    exit;
}

// Check if customer has sales
$checkStmt = $conn->prepare("SELECT COUNT(*) as count FROM sales WHERE customer_id = ?");
$checkStmt->bind_param("i", $id);
$checkStmt->execute();
$result = $checkStmt->get_result()->fetch_assoc();

if ($result['count'] > 0) {
    // Soft delete
    $stmt = $conn->prepare("UPDATE customers SET status = 'inactive' WHERE id = ?");
    $message = 'Customer deactivated (has sales history)';
} else {
    // Hard delete
    $stmt = $conn->prepare("DELETE FROM customers WHERE id = ?");
    $message = 'Customer deleted successfully';
}

$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => $message]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}

$conn->close();
?>
