<?php
/**
 * Save User AJAX Handler
 */

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !isAdmin()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request'], 405);
}

$id = intval($_POST['id'] ?? 0);
$username = trim($_POST['username'] ?? '');
$fullName = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? 'cashier';

if (empty($username) || empty($fullName)) {
    jsonResponse(['success' => false, 'message' => 'Username and full name are required']);
}

// Check duplicate username
$checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
$checkStmt->bind_param("si", $username, $id);
$checkStmt->execute();
if ($checkStmt->get_result()->num_rows > 0) {
    jsonResponse(['success' => false, 'message' => 'Username already exists']);
}

if ($id > 0) {
    // Update
    if (!empty($password)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET username = ?, full_name = ?, email = ?, password = ?, role = ? WHERE id = ?");
        $stmt->bind_param("sssssi", $username, $fullName, $email, $hashedPassword, $role, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET username = ?, full_name = ?, email = ?, role = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $username, $fullName, $email, $role, $id);
    }
    $message = 'User updated successfully';
} else {
    // Insert
    if (empty($password)) {
        jsonResponse(['success' => false, 'message' => 'Password is required for new users']);
    }
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (username, full_name, email, password, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $username, $fullName, $email, $hashedPassword, $role);
    $message = 'User added successfully';
}

if ($stmt->execute()) {
    logActivity($conn, $id > 0 ? 'update_user' : 'add_user', $username);
    jsonResponse(['success' => true, 'message' => $message]);
} else {
    jsonResponse(['success' => false, 'message' => 'Database error']);
}
?>
