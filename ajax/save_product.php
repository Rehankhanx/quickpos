<?php
/**
 * Save Product AJAX Handler
 * QuickPOS - Point of Sale System
 */

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

// Get form data
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$barcode = trim($_POST['barcode'] ?? '');
$name = trim($_POST['name'] ?? '');
$categoryId = intval($_POST['category_id'] ?? 0);
$costPrice = floatval($_POST['cost_price'] ?? 0);
$salePrice = floatval($_POST['sale_price'] ?? 0);
$stock = intval($_POST['stock'] ?? 0);
$minStock = intval($_POST['min_stock'] ?? 10);
$description = trim($_POST['description'] ?? '');

// Validate required fields
$errors = validateRequired($_POST, ['barcode', 'name', 'category_id', 'cost_price', 'sale_price', 'stock']);
if (!empty($errors)) {
    jsonResponse(['success' => false, 'message' => implode(', ', $errors)]);
}

// Validate prices
if ($costPrice < 0 || $salePrice < 0) {
    jsonResponse(['success' => false, 'message' => 'Prices cannot be negative']);
}

if ($salePrice < $costPrice) {
    // Warning but allow (could be for loss leader products)
}

// Check for duplicate barcode
$checkSql = "SELECT id FROM products WHERE barcode = ? AND id != ?";
$checkStmt = $conn->prepare($checkSql);
$checkStmt->bind_param("si", $barcode, $id);
$checkStmt->execute();
if ($checkStmt->get_result()->num_rows > 0) {
    jsonResponse(['success' => false, 'message' => 'Barcode already exists for another product']);
}

if ($id > 0) {
    // Update existing product
    $sql = "UPDATE products SET barcode = ?, name = ?, category_id = ?, cost_price = ?, 
            sale_price = ?, stock = ?, min_stock = ?, description = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssiddissi", $barcode, $name, $categoryId, $costPrice, $salePrice, 
                      $stock, $minStock, $description, $id);
    
    $message = 'Product updated successfully';
    $action = 'update_product';
} else {
    // Insert new product
    $sql = "INSERT INTO products (barcode, name, category_id, cost_price, sale_price, stock, min_stock, description) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssiddiss", $barcode, $name, $categoryId, $costPrice, $salePrice, 
                      $stock, $minStock, $description);
    
    $message = 'Product added successfully';
    $action = 'add_product';
}

if ($stmt->execute()) {
    $productId = $id > 0 ? $id : $conn->insert_id;
    logActivity($conn, $action, $name . ' (Barcode: ' . $barcode . ')');
    jsonResponse(['success' => true, 'message' => $message, 'product_id' => $productId]);
} else {
    jsonResponse(['success' => false, 'message' => 'Database error: ' . $conn->error]);
}
?>
