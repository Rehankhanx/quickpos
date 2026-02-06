<?php
/**
 * Adjust Stock AJAX Handler - FIXED VERSION
 * QuickPOS - Point of Sale System
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');

session_start();

// Direct database connection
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
$productId = intval($_POST['product_id'] ?? 0);
$type = $_POST['type'] ?? 'add';
$quantity = intval($_POST['quantity'] ?? 0);
$reason = trim($_POST['reason'] ?? 'Manual adjustment');

// Validate
if ($productId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Please select a product']);
    exit;
}

if ($quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Quantity must be greater than 0']);
    exit;
}

// Get current product info
$stmt = $conn->prepare("SELECT id, name, stock FROM products WHERE id = ?");
$stmt->bind_param("i", $productId);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    echo json_encode(['success' => false, 'message' => 'Product not found']);
    exit;
}

// Calculate new stock
if ($type === 'add') {
    $newStock = $product['stock'] + $quantity;
    $movementType = 'in';
    $adjustmentQty = $quantity;
} else {
    // Check if we have enough stock
    if ($product['stock'] < $quantity) {
        echo json_encode([
            'success' => false, 
            'message' => 'Cannot remove ' . $quantity . ' units. Current stock is only ' . $product['stock']
        ]);
        exit;
    }
    $newStock = $product['stock'] - $quantity;
    $movementType = 'out';
    $adjustmentQty = $quantity;
}

// Start transaction
$conn->begin_transaction();

try {
    // Update product stock
    $updateStmt = $conn->prepare("UPDATE products SET stock = ? WHERE id = ?");
    $updateStmt->bind_param("ii", $newStock, $productId);
    
    if (!$updateStmt->execute()) {
        throw new Exception('Failed to update stock');
    }
    $updateStmt->close();
    
    // Log stock movement
    $userId = $_SESSION['user_id'];
    $logStmt = $conn->prepare("INSERT INTO stock_movements (product_id, type, quantity, reference_type, notes, user_id) 
                               VALUES (?, ?, ?, 'adjustment', ?, ?)");
    $logStmt->bind_param("isisi", $productId, $movementType, $adjustmentQty, $reason, $userId);
    
    if (!$logStmt->execute()) {
        throw new Exception('Failed to log stock movement');
    }
    $logStmt->close();
    
    // Commit
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Stock adjusted successfully! ' . ucfirst($type) . 'ed ' . $quantity . ' units.',
        'new_stock' => $newStock,
        'product_name' => $product['name']
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>
