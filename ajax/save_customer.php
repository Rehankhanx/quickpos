<?php
/**
 * Save Customer AJAX Handler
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get form data
$id = intval($_POST['id'] ?? 0);
$name = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$address = trim($_POST['address'] ?? '');
$dues = floatval($_POST['dues'] ?? 0);

// Validate
if (empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Customer name is required']);
    exit;
}

if (empty($phone)) {
    echo json_encode(['success' => false, 'message' => 'Phone number is required']);
    exit;
}

// Check duplicate phone
$checkSql = "SELECT id FROM customers WHERE phone = ? AND id != ?";
$checkStmt = $conn->prepare($checkSql);
$checkStmt->bind_param("si", $phone, $id);
$checkStmt->execute();
if ($checkStmt->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Phone number already exists']);
    exit;
}

if ($id > 0) {
    // Update
    $sql = "UPDATE customers SET name = ?, phone = ?, email = ?, address = ?, dues = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssdi", $name, $phone, $email, $address, $dues, $id);
    $message = 'Customer updated successfully';
} else {
    // Insert
    $sql = "INSERT INTO customers (name, phone, email, address, dues) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssd", $name, $phone, $email, $address, $dues);
    $message = 'Customer added successfully';
}

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => $message, 'id' => $id > 0 ? $id : $conn->insert_id]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
}

$conn->close();
?>
