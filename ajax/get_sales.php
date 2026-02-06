<?php
/**
 * Get Sales AJAX Handler
 * QuickPOS - Point of Sale System
 */

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

$dateFrom = isset($_GET['from']) ? $_GET['from'] : date('Y-m-01');
$dateTo = isset($_GET['to']) ? $_GET['to'] : date('Y-m-d');

$sql = "SELECT s.*, u.full_name as cashier_name,
        (SELECT COUNT(*) FROM sale_items WHERE sale_id = s.id) as item_count
        FROM sales s
        LEFT JOIN users u ON s.user_id = u.id
        WHERE DATE(s.created_at) BETWEEN ? AND ?
        ORDER BY s.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $dateFrom, $dateTo);
$stmt->execute();
$result = $stmt->get_result();

$sales = [];
while ($row = $result->fetch_assoc()) {
    $row['created_at'] = formatDateTime($row['created_at']);
    $sales[] = $row;
}

jsonResponse(['success' => true, 'sales' => $sales]);
?>
