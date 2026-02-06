<?php
/**
 * Save Category AJAX Handler
 */

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request'], 405);
}

$id = intval($_POST['id'] ?? 0);
$name = trim($_POST['name'] ?? '');
$description = trim($_POST['description'] ?? '');

if (empty($name)) {
    jsonResponse(['success' => false, 'message' => 'Category name is required']);
}

if ($id > 0) {
    $stmt = $conn->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
    $stmt->bind_param("ssi", $name, $description, $id);
    $message = 'Category updated successfully';
} else {
    $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $description);
    $message = 'Category added successfully';
}

if ($stmt->execute()) {
    jsonResponse(['success' => true, 'message' => $message]);
} else {
    jsonResponse(['success' => false, 'message' => 'Database error']);
}
?>
