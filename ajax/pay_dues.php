<?php
/**
 * Pay Customer Dues AJAX Handler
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

$customerId = intval($_POST['customer_id'] ?? 0);
$amount = floatval($_POST['amount'] ?? 0);
$paymentMethod = $_POST['payment_method'] ?? 'cash';
$notes = trim($_POST['notes'] ?? '');

if ($customerId <= 0 || $amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid customer or amount']);
    exit;
}

// Get customer current dues
$stmt = $conn->prepare("SELECT name, dues FROM customers WHERE id = ?");
$stmt->bind_param("i", $customerId);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();

if (!$customer) {
    echo json_encode(['success' => false, 'message' => 'Customer not found']);
    exit;
}

if ($amount > $customer['dues']) {
    echo json_encode(['success' => false, 'message' => 'Amount exceeds current dues']);
    exit;
}

// Update dues
$newDues = $customer['dues'] - $amount;
$updateStmt = $conn->prepare("UPDATE customers SET dues = ? WHERE id = ?");
$updateStmt->bind_param("di", $newDues, $customerId);

if ($updateStmt->execute()) {
    // Log the payment
    $userId = $_SESSION['user_id'];
    $logStmt = $conn->prepare("INSERT INTO payment_logs (customer_id, amount, payment_method, notes, user_id) VALUES (?, ?, ?, ?, ?)");
    if ($logStmt) {
        $logStmt->bind_param("idssi", $customerId, $amount, $paymentMethod, $notes, $userId);
        $logStmt->execute();
    }
    
    echo json_encode([
        'success' => true, 
        'message' => 'Payment of Rs. ' . number_format($amount) . ' received successfully',
        'new_dues' => $newDues
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}

$conn->close();
?>
