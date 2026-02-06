<?php
/**
 * Get Product by Barcode AJAX Handler
 * QuickPOS - Point of Sale System
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');

session_start();

// Database connection
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'quickpos_db';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$conn->set_charset("utf8mb4");

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

// Get barcode
$barcode = isset($_GET['barcode']) ? trim($_GET['barcode']) : '';

if (empty($barcode)) {
    echo json_encode(['success' => false, 'message' => 'Barcode is required']);
    exit;
}

// Find product
$stmt = $conn->prepare("SELECT p.id, p.barcode, p.name, p.cost_price, p.sale_price, p.stock, p.min_stock, p.status,
                        COALESCE(c.name, 'Uncategorized') as category_name 
                        FROM products p 
                        LEFT JOIN categories c ON p.category_id = c.id 
                        WHERE p.barcode = ?");
$stmt->bind_param("s", $barcode);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

if (!$product) {
    echo json_encode(['success' => false, 'message' => 'Product not found with barcode: ' . $barcode]);
    exit;
}

if ($product['status'] !== 'active') {
    echo json_encode(['success' => false, 'message' => 'Product is inactive']);
    exit;
}

if ($product['stock'] <= 0) {
    echo json_encode(['success' => false, 'message' => 'Product is out of stock']);
    exit;
}

echo json_encode([
    'success' => true,
    'product' => [
        'id' => (int)$product['id'],
        'barcode' => $product['barcode'],
        'name' => $product['name'],
        'category' => $product['category_name'],
        'cost_price' => (float)$product['cost_price'],
        'sale_price' => (float)$product['sale_price'],
        'stock' => (int)$product['stock'],
        'min_stock' => (int)$product['min_stock']
    ]
]);

$conn->close();
?>
