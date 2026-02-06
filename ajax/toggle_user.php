<?php
/**
 * Toggle User Status AJAX Handler
 */

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !isAdmin()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid user ID']);
}

// Cannot deactivate yourself
if ($id == getCurrentUserId()) {
    jsonResponse(['success' => false, 'message' => 'Cannot deactivate your own account']);
}

// Get current status
$stmt = $conn->prepare("SELECT username, status FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    jsonResponse(['success' => false, 'message' => 'User not found']);
}

$newStatus = $user['status'] === 'active' ? 'inactive' : 'active';

$updateStmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
$updateStmt->bind_param("si", $newStatus, $id);

if ($updateStmt->execute()) {
    logActivity($conn, 'toggle_user', $user['username'] . ' - ' . $newStatus);
    jsonResponse(['success' => true, 'message' => 'User ' . ($newStatus === 'active' ? 'activated' : 'deactivated')]);
} else {
    jsonResponse(['success' => false, 'message' => 'Database error']);
}
?>
