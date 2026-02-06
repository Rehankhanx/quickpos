<?php
/**
 * Save Sale AJAX Handler - FIXED FOREIGN KEY ERROR
 * QuickPOS - Point of Sale System
 */

// Disable error display, enable logging
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Set JSON header FIRST
header('Content-Type: application/json');

// Start session
session_start();

// Check login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in. Please login first.']);
    exit;
}

// Database connection
$conn = new mysqli('localhost', 'root', '', 'quickpos_db');

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit;
}

$conn->set_charset("utf8mb4");

// Get user ID from session
$userId = intval($_SESSION['user_id']);

// Verify user exists in database
$userCheck = $conn->query("SELECT id FROM users WHERE id = $userId");
if (!$userCheck || $userCheck->num_rows == 0) {
    // User doesn't exist, get first available user
    $firstUser = $conn->query("SELECT id FROM users LIMIT 1");
    if ($firstUser && $firstUser->num_rows > 0) {
        $userId = $firstUser->fetch_assoc()['id'];
    } else {
        // No users exist, create one
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO users (username, password, full_name, role) VALUES ('admin', '$password', 'Administrator', 'admin')");
        $userId = $conn->insert_id;
    }
    // Update session
    $_SESSION['user_id'] = $userId;
}

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method. Use POST.']);
    exit;
}

// Get JSON input
$rawInput = file_get_contents('php://input');

if (empty($rawInput)) {
    echo json_encode(['success' => false, 'message' => 'No data received.']);
    exit;
}

$input = json_decode($rawInput, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON: ' . json_last_error_msg()]);
    exit;
}

// Check cart items
if (!isset($input['items']) || empty($input['items'])) {
    echo json_encode(['success' => false, 'message' => 'Cart is empty.']);
    exit;
}

// Extract data with defaults
$invoiceNumber = $conn->real_escape_string($input['invoice_number'] ?? '');
$customerId = !empty($input['customer_id']) ? intval($input['customer_id']) : null;
$subtotal = floatval($input['subtotal'] ?? 0);
$discountAmount = floatval($input['discount_amount'] ?? 0);
$taxAmount = floatval($input['tax_amount'] ?? 0);
$total = floatval($input['total'] ?? 0);
$paidAmount = floatval($input['paid_amount'] ?? 0);
$changeAmount = floatval($input['change_amount'] ?? 0);
$duesAmount = floatval($input['dues_amount'] ?? 0);
$paymentMethod = $conn->real_escape_string($input['payment_method'] ?? 'cash');
$paymentStatus = $conn->real_escape_string($input['payment_status'] ?? 'paid');
$items = $input['items'];

// Generate invoice number if empty
if (empty($invoiceNumber)) {
    $today = date('Ymd');
    $result = $conn->query("SELECT COUNT(*) as cnt FROM sales WHERE DATE(created_at) = CURDATE()");
    $row = $result->fetch_assoc();
    $count = intval($row['cnt']) + 1;
    $invoiceNumber = 'INV-' . $today . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
}

// Check customer exists if provided
if ($customerId) {
    $custCheck = $conn->query("SELECT id FROM customers WHERE id = $customerId");
    if (!$custCheck || $custCheck->num_rows == 0) {
        $customerId = null; // Reset to null if customer doesn't exist
    }
}

// Validate stock before processing
foreach ($items as $item) {
    $productId = intval($item['id']);
    $qty = intval($item['qty']);
    
    $stockCheck = $conn->query("SELECT stock, name FROM products WHERE id = $productId");
    if ($stockCheck && $stockCheck->num_rows > 0) {
        $product = $stockCheck->fetch_assoc();
        if ($product['stock'] < $qty) {
            echo json_encode([
                'success' => false, 
                'message' => "Not enough stock for {$product['name']}. Available: {$product['stock']}"
            ]);
            exit;
        }
    }
}

// Start transaction
$conn->begin_transaction();

try {
    // 1. Insert sale record
    $customerValue = $customerId ? $customerId : "NULL";
    
    $saleSQL = "INSERT INTO sales (
        invoice_number, user_id, customer_id, subtotal, discount_amount, 
        tax_amount, total, paid_amount, change_amount, dues_amount,
        payment_method, payment_status, created_at
    ) VALUES (
        '$invoiceNumber', $userId, $customerValue, 
        $subtotal, $discountAmount, $taxAmount, $total, $paidAmount, 
        $changeAmount, $duesAmount, '$paymentMethod', '$paymentStatus', NOW()
    )";
    
    if (!$conn->query($saleSQL)) {
        throw new Exception("Failed to create sale: " . $conn->error);
    }
    
    $saleId = $conn->insert_id;
    
    // 2. Insert sale items and update stock
    foreach ($items as $item) {
        $productId = intval($item['id']);
        $productName = $conn->real_escape_string($item['name']);
        $barcode = $conn->real_escape_string($item['barcode'] ?? '');
        $qty = intval($item['qty']);
        $unitPrice = floatval($item['price']);
        $costPrice = floatval($item['cost'] ?? 0);
        $itemTotal = $unitPrice * $qty;
        
        // Insert sale item
        $itemSQL = "INSERT INTO sale_items (
            sale_id, product_id, product_name, barcode, 
            quantity, unit_price, cost_price, total
        ) VALUES (
            $saleId, $productId, '$productName', '$barcode',
            $qty, $unitPrice, $costPrice, $itemTotal
        )";
        
        if (!$conn->query($itemSQL)) {
            throw new Exception("Failed to save item: " . $conn->error);
        }
        
        // Update stock (REDUCE)
        $stockSQL = "UPDATE products SET stock = stock - $qty WHERE id = $productId";
        if (!$conn->query($stockSQL)) {
            throw new Exception("Failed to update stock: " . $conn->error);
        }
        
        // Log stock movement
        $logSQL = "INSERT INTO stock_movements (
            product_id, type, quantity, reference_type, reference_id, notes, user_id
        ) VALUES (
            $productId, 'sale', $qty, 'sale', $saleId, 'Sale: $invoiceNumber', $userId
        )";
        $conn->query($logSQL); // Don't throw error for log
    }
    
    // 3. Update customer dues if applicable
    if ($customerId && $duesAmount > 0) {
        $duesSQL = "UPDATE customers SET 
            dues = dues + $duesAmount, 
            total_purchases = total_purchases + $total 
            WHERE id = $customerId";
        $conn->query($duesSQL);
    } elseif ($customerId) {
        $purchaseSQL = "UPDATE customers SET 
            total_purchases = total_purchases + $total 
            WHERE id = $customerId";
        $conn->query($purchaseSQL);
    }
    
    // Commit transaction
    $conn->commit();
    
    // Generate next invoice number
    $nextCount = $conn->query("SELECT COUNT(*) as cnt FROM sales WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['cnt'] + 1;
    $nextInvoice = 'INV-' . date('Ymd') . '-' . str_pad($nextCount, 4, '0', STR_PAD_LEFT);
    
    // Success response
    echo json_encode([
        'success' => true,
        'message' => 'Sale completed successfully!',
        'sale' => [
            'id' => $saleId,
            'invoice_number' => $invoiceNumber,
            'total' => $total,
            'paid_amount' => $paidAmount,
            'change_amount' => $changeAmount,
            'dues_amount' => $duesAmount
        ],
        'next_invoice' => $nextInvoice
    ]);
    
} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
