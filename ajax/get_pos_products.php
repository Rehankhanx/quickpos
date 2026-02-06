<?php
/**
 * Get POS Products AJAX Handler - FIXED VERSION
 * QuickPOS - Point of Sale System
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');

session_start();

// Direct database connection
$conn = new mysqli('localhost', 'root', '', 'quickpos_db');

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit;
}

$conn->set_charset("utf8mb4");

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

// Get filters
$categoryId = isset($_GET['category']) ? intval($_GET['category']) : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Check if products table exists
$tableCheck = $conn->query("SHOW TABLES LIKE 'products'");
if ($tableCheck->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'Products table not found. Please run setup.php']);
    exit;
}

// Build query
$sql = "SELECT p.id, p.barcode, p.name, p.cost_price, p.sale_price, p.stock, p.min_stock,
        COALESCE(c.name, 'Uncategorized') as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.status = 'active'";

$params = [];
$types = '';

if ($categoryId > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $categoryId;
    $types .= 'i';
}

if (!empty($search)) {
    $sql .= " AND (p.name LIKE ? OR p.barcode LIKE ?)";
    $searchTerm = '%' . $search . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'ss';
}

$sql .= " ORDER BY p.name ASC";

try {
    if (!empty($params)) {
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($sql);
        if ($result === false) {
            throw new Exception('Query failed: ' . $conn->error);
        }
    }

    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = [
            'id' => (int)$row['id'],
            'barcode' => $row['barcode'],
            'name' => $row['name'],
            'category' => $row['category_name'],
            'cost_price' => (float)$row['cost_price'],
            'sale_price' => (float)$row['sale_price'],
            'stock' => (int)$row['stock'],
            'min_stock' => (int)$row['min_stock']
        ];
    }

    echo json_encode([
        'success' => true,
        'products' => $products,
        'count' => count($products)
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
