<?php
/**
 * Get Customers AJAX Handler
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

// Single customer
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $customer = $result->fetch_assoc();
    
    if ($customer) {
        echo json_encode(['success' => true, 'customer' => $customer]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Customer not found']);
    }
    exit;
}

// Get all customers
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$sql = "SELECT c.*, 
        COALESCE((SELECT SUM(total) FROM sales WHERE customer_id = c.id), 0) as total_purchases
        FROM customers c WHERE c.status = 'active'";

$params = [];
$types = '';

if (!empty($search)) {
    $sql .= " AND (c.name LIKE ? OR c.phone LIKE ?)";
    $searchTerm = '%' . $search . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'ss';
}

$sql .= " ORDER BY c.name ASC";

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql);
}

$customers = [];
while ($row = $result->fetch_assoc()) {
    $customers[] = $row;
}

echo json_encode(['success' => true, 'customers' => $customers]);

$conn->close();
?>
