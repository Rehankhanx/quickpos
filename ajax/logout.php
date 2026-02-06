<?php
/**
 * Logout AJAX Handler
 * QuickPOS - Point of Sale System
 */

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Log activity before logout
if (isLoggedIn()) {
    logActivity($conn, 'logout', 'User logged out: ' . $_SESSION['username']);
}

$result = logoutUser();
jsonResponse($result);
?>
