<?php
/**
 * Login AJAX Handler
 * QuickPOS - Point of Sale System
 */

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

// Get form data
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Validate input
if (empty($username) || empty($password)) {
    jsonResponse(['success' => false, 'message' => 'Please enter username and password']);
}

// Check if users table exists and has data
$tableCheck = $conn->query("SHOW TABLES LIKE 'users'");
if ($tableCheck->num_rows == 0) {
    jsonResponse(['success' => false, 'message' => 'Database not setup. Please run setup.php first']);
}

$userCheck = $conn->query("SELECT COUNT(*) as cnt FROM users");
$row = $userCheck->fetch_assoc();
if ($row['cnt'] == 0) {
    jsonResponse(['success' => false, 'message' => 'No users found. Please run setup.php first']);
}

// Attempt login
$result = loginUser($conn, $username, $password);

// Log the activity
if ($result['success']) {
    logActivity($conn, 'login', 'User logged in: ' . $username, $result['user']['id']);
}

jsonResponse($result);
?>
