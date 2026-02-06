<?php
/**
 * Delete Supplier AJAX Handler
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
    jsonResponse(['success' => false, 'message' => 'Invalid supplier ID']);
}

// Check if supplier has products or purchases
$checkStmt = $conn->prepare("SELECT 
    (SELECT COUNT(*) FROM products WHERE supplier_id = ?) + 
    (SELECT COUNT(*) FROM purchases WHERE supplier_id = ?) as count");
$checkStmt->bind_param("ii", $id, $id);
$checkStmt->execute();
$result = $checkStmt->get_result()->fetch_assoc();

if ($result['count'] > 0) {
    $stmt = $conn->prepare("UPDATE suppliers SET status = 'inactive' WHERE id = ?");
    $message = 'Supplier deactivated (has related records)';
} else {
    $stmt = $conn->prepare("DELETE FROM suppliers WHERE id = ?");
    $message = 'Supplier deleted successfully';
}

$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    jsonResponse(['success' => true, 'message' => $message]);
} else {
    jsonResponse(['success' => false, 'message' => 'Database error']);
}
?>
