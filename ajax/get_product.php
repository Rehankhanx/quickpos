<?php
/**
 * Get Single Product AJAX Handler
 * QuickPOS - Point of Sale System
 */

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid product ID']);
}

$product = getProductById($conn, $id);

if (!$product) {
    jsonResponse(['success' => false, 'message' => 'Product not found']);
}

jsonResponse(['success' => true, 'product' => $product]);
?>
