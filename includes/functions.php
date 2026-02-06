<?php
/**
 * Helper Functions
 * QuickPOS - Point of Sale System
 */

/**
 * Send JSON response
 * @param array $data
 * @param int $statusCode
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Get setting value from database
 * @param mysqli $conn
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function getSetting($conn, $key, $default = null) {
    $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['setting_value'];
    }
    return $default;
}

/**
 * Update setting value
 * @param mysqli $conn
 * @param string $key
 * @param mixed $value
 * @return bool
 */
function updateSetting($conn, $key, $value) {
    $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                           ON DUPLICATE KEY UPDATE setting_value = ?");
    $stmt->bind_param("sss", $key, $value, $value);
    return $stmt->execute();
}

/**
 * Get all settings
 * @param mysqli $conn
 * @return array
 */
function getAllSettings($conn) {
    $result = $conn->query("SELECT setting_key, setting_value FROM settings");
    $settings = [];
    while ($row = $result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    return $settings;
}

/**
 * Generate unique barcode
 * @return string
 */
function generateBarcode() {
    return '89' . str_pad(mt_rand(0, 9999999999), 10, '0', STR_PAD_LEFT);
}

/**
 * Generate reference number
 * @param string $prefix
 * @return string
 */
function generateReferenceNumber($prefix = 'REF') {
    return $prefix . '-' . date('Ymd') . '-' . str_pad(mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);
}

/**
 * Format date
 * @param string $date
 * @param string $format
 * @return string
 */
function formatDate($date, $format = 'd M Y') {
    return date($format, strtotime($date));
}

/**
 * Format datetime
 * @param string $datetime
 * @param string $format
 * @return string
 */
function formatDateTime($datetime, $format = 'd M Y h:i A') {
    return date($format, strtotime($datetime));
}

/**
 * Calculate percentage
 * @param float $amount
 * @param float $percent
 * @return float
 */
function calculatePercentage($amount, $percent) {
    return ($amount * $percent) / 100;
}

/**
 * Get product by ID
 * @param mysqli $conn
 * @param int $id
 * @return array|null
 */
function getProductById($conn, $id) {
    $stmt = $conn->prepare("SELECT p.*, c.name as category_name 
                           FROM products p 
                           LEFT JOIN categories c ON p.category_id = c.id 
                           WHERE p.id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Get product by barcode
 * @param mysqli $conn
 * @param string $barcode
 * @return array|null
 */
function getProductByBarcode($conn, $barcode) {
    $stmt = $conn->prepare("SELECT p.*, c.name as category_name 
                           FROM products p 
                           LEFT JOIN categories c ON p.category_id = c.id 
                           WHERE p.barcode = ? AND p.status = 'active'");
    $stmt->bind_param("s", $barcode);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Update product stock
 * @param mysqli $conn
 * @param int $productId
 * @param int $quantity (positive to add, negative to subtract)
 * @param string $type
 * @param int $referenceId
 * @param string $notes
 * @param int $userId
 * @return bool
 */
function updateStock($conn, $productId, $quantity, $type = 'adjustment', $referenceId = null, $notes = '', $userId = null) {
    // Update product stock
    $stmt = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
    $stmt->bind_param("ii", $quantity, $productId);
    $result = $stmt->execute();
    
    if (!$result) {
        return false;
    }
    
    // Log stock movement
    $movementType = $quantity >= 0 ? 'in' : 'out';
    if ($type === 'sale') {
        $movementType = 'sale';
    } elseif ($type === 'purchase') {
        $movementType = 'purchase';
    } elseif ($type === 'adjustment') {
        $movementType = 'adjustment';
    }
    
    $absQuantity = abs($quantity);
    $refType = $type;
    
    $stmt = $conn->prepare("INSERT INTO stock_movements (product_id, type, quantity, reference_type, reference_id, notes, user_id) 
                           VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isisisi", $productId, $movementType, $absQuantity, $refType, $referenceId, $notes, $userId);
    
    return $stmt->execute();
}

/**
 * Check if stock is available
 * @param mysqli $conn
 * @param int $productId
 * @param int $requiredQty
 * @return bool
 */
function checkStockAvailability($conn, $productId, $requiredQty) {
    $stmt = $conn->prepare("SELECT stock FROM products WHERE id = ?");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    
    return $product && $product['stock'] >= $requiredQty;
}

/**
 * Get low stock products
 * @param mysqli $conn
 * @return array
 */
function getLowStockProducts($conn) {
    $result = $conn->query("SELECT * FROM low_stock_products");
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    return $products;
}

/**
 * Get daily sales statistics
 * @param mysqli $conn
 * @param string $date
 * @return array
 */
function getDailySalesStats($conn, $date = null) {
    if ($date === null) {
        $date = date('Y-m-d');
    }
    
    $stmt = $conn->prepare("SELECT 
                            COUNT(*) as total_transactions,
                            COALESCE(SUM(subtotal), 0) as gross_sales,
                            COALESCE(SUM(discount_amount), 0) as total_discounts,
                            COALESCE(SUM(tax_amount), 0) as total_tax,
                            COALESCE(SUM(total), 0) as net_sales
                            FROM sales WHERE DATE(created_at) = ?");
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Get monthly sales statistics
 * @param mysqli $conn
 * @param int $month
 * @param int $year
 * @return array
 */
function getMonthlySalesStats($conn, $month = null, $year = null) {
    if ($month === null) {
        $month = date('m');
    }
    if ($year === null) {
        $year = date('Y');
    }
    
    $stmt = $conn->prepare("SELECT 
                            COUNT(*) as total_transactions,
                            COALESCE(SUM(subtotal), 0) as gross_sales,
                            COALESCE(SUM(discount_amount), 0) as total_discounts,
                            COALESCE(SUM(tax_amount), 0) as total_tax,
                            COALESCE(SUM(total), 0) as net_sales
                            FROM sales WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?");
    $stmt->bind_param("ii", $month, $year);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Get profit statistics
 * @param mysqli $conn
 * @param string $startDate
 * @param string $endDate
 * @return array
 */
function getProfitStats($conn, $startDate = null, $endDate = null) {
    if ($startDate === null) {
        $startDate = date('Y-m-01');
    }
    if ($endDate === null) {
        $endDate = date('Y-m-t');
    }
    
    $stmt = $conn->prepare("SELECT 
                            COALESCE(SUM(si.total), 0) as total_revenue,
                            COALESCE(SUM(si.cost_price * si.quantity), 0) as total_cost,
                            COALESCE(SUM(si.total) - SUM(si.cost_price * si.quantity), 0) as gross_profit
                            FROM sale_items si
                            INNER JOIN sales s ON si.sale_id = s.id
                            WHERE DATE(s.created_at) BETWEEN ? AND ?");
    $stmt->bind_param("ss", $startDate, $endDate);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Get top selling products
 * @param mysqli $conn
 * @param int $limit
 * @return array
 */
function getTopSellingProducts($conn, $limit = 10) {
    $stmt = $conn->prepare("SELECT 
                            p.id, p.barcode, p.name,
                            COALESCE(SUM(si.quantity), 0) as total_sold,
                            COALESCE(SUM(si.total), 0) as total_revenue
                            FROM products p
                            LEFT JOIN sale_items si ON p.id = si.product_id
                            GROUP BY p.id
                            ORDER BY total_sold DESC
                            LIMIT ?");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    return $products;
}

/**
 * Validate required fields
 * @param array $data
 * @param array $required
 * @return array
 */
function validateRequired($data, $required) {
    $errors = [];
    foreach ($required as $field) {
        if (!isset($data[$field]) || trim($data[$field]) === '') {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
        }
    }
    return $errors;
}

/**
 * Log activity
 * @param mysqli $conn
 * @param string $action
 * @param string $details
 * @param int $userId
 */
function logActivity($conn, $action, $details, $userId = null) {
    if ($userId === null) {
        $userId = $_SESSION['user_id'] ?? 0;
    }
    
    // Create activity_logs table if not exists
    $conn->query("CREATE TABLE IF NOT EXISTS activity_logs (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT,
        action VARCHAR(100),
        details TEXT,
        ip_address VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $userId, $action, $details, $ip);
    $stmt->execute();
}
?>
