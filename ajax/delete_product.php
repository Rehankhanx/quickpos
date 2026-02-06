<?php
/**
 * Delete Product AJAX Handler
 * QuickPOS - Point of Sale System
 */

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

// Allow GET for simplicity (with ID parameter)
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid product ID']);
}

// Get product info for logging
$product = getProductById($conn, $id);
if (!$product) {
    jsonResponse(['success' => false, 'message' => 'Product not found']);
}

// Check if product has been used in sales
$checkSql = "SELECT COUNT(*) as count FROM sale_items WHERE product_id = ?";
$checkStmt = $conn->prepare($checkSql);
$checkStmt->bind_param("i", $id);
$checkStmt->execute();
$result = $checkStmt->get_result()->fetch_assoc();

if ($result['count'] > 0) {
    // Soft delete - set status to inactive
    $sql = "UPDATE products SET status = 'inactive' WHERE id = ?";
    $message = 'Product deactivated (has sales history)';
} else {
    // Hard delete
    $sql = "DELETE FROM products WHERE id = ?";
    $message = 'Product deleted successfully';
}

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    logActivity($conn, 'delete_product', $product['name'] . ' (Barcode: ' . $product['barcode'] . ')');
    jsonResponse(['success' => true, 'message' => $message]);
} else {
    jsonResponse(['success' => false, 'message' => 'Error deleting product']);
}
?>
