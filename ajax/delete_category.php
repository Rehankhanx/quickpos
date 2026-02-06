<?php
/**
 * Delete Category AJAX Handler
 */

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid category ID']);
}

// Check if category has products
$checkStmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = ?");
$checkStmt->bind_param("i", $id);
$checkStmt->execute();
$result = $checkStmt->get_result()->fetch_assoc();

if ($result['count'] > 0) {
    // Set to inactive instead of delete
    $stmt = $conn->prepare("UPDATE categories SET status = 'inactive' WHERE id = ?");
    $message = 'Category deactivated (has products)';
} else {
    $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
    $message = 'Category deleted successfully';
}

$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    jsonResponse(['success' => true, 'message' => $message]);
} else {
    jsonResponse(['success' => false, 'message' => 'Database error']);
}
?>
