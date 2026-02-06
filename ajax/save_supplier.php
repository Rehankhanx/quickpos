<?php
/**
 * Save Supplier AJAX Handler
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
$companyName = trim($_POST['company_name'] ?? '');
$contactPerson = trim($_POST['contact_person'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$address = trim($_POST['address'] ?? '');

if (empty($companyName)) {
    jsonResponse(['success' => false, 'message' => 'Company name is required']);
}

if ($id > 0) {
    $stmt = $conn->prepare("UPDATE suppliers SET company_name = ?, contact_person = ?, phone = ?, email = ?, address = ? WHERE id = ?");
    $stmt->bind_param("sssssi", $companyName, $contactPerson, $phone, $email, $address, $id);
    $message = 'Supplier updated successfully';
} else {
    $stmt = $conn->prepare("INSERT INTO suppliers (company_name, contact_person, phone, email, address) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $companyName, $contactPerson, $phone, $email, $address);
    $message = 'Supplier added successfully';
}

if ($stmt->execute()) {
    jsonResponse(['success' => true, 'message' => $message]);
} else {
    jsonResponse(['success' => false, 'message' => 'Database error']);
}
?>
