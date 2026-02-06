<?php
/**
 * Get Reports AJAX Handler
 * QuickPOS - Point of Sale System
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');

session_start();

// Database connection
$conn = new mysqli('localhost', 'root', '', 'quickpos_db');
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}
$conn->set_charset("utf8mb4");

// Check login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

$type = $_GET['type'] ?? 'daily';

try {
    switch ($type) {
        case 'daily':
            echo json_encode(getDailyReport($conn));
            break;
        case 'weekly':
            echo json_encode(getWeeklyReport($conn));
            break;
        case 'monthly':
            echo json_encode(getMonthlyReport($conn));
            break;
        case 'profit':
            echo json_encode(getProfitReport($conn));
            break;
        case 'products':
            echo json_encode(getTopProductsReport($conn));
            break;
        case 'stock':
            echo json_encode(getStockReport($conn));
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid report type']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();

// Daily Report
function getDailyReport($conn) {
    $today = date('Y-m-d');
    
    // Stats
    $statsResult = $conn->query("SELECT 
        COALESCE(SUM(total), 0) as total_sales,
        COUNT(*) as total_orders,
        COALESCE(SUM(discount_amount), 0) as total_discount,
        COALESCE(AVG(total), 0) as avg_order
        FROM sales WHERE DATE(created_at) = '$today'");
    $stats = $statsResult->fetch_assoc();
    
    // Sales list
    $salesResult = $conn->query("SELECT s.*, c.name as customer_name,
        (SELECT COUNT(*) FROM sale_items WHERE sale_id = s.id) as item_count,
        TIME_FORMAT(s.created_at, '%h:%i %p') as time
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        WHERE DATE(s.created_at) = '$today'
        ORDER BY s.created_at DESC");
    
    $sales = [];
    while ($row = $salesResult->fetch_assoc()) {
        $sales[] = $row;
    }
    
    return ['success' => true, 'stats' => $stats, 'sales' => $sales];
}

// Weekly Report
function getWeeklyReport($conn) {
    // Stats
    $statsResult = $conn->query("SELECT 
        COALESCE(SUM(total), 0) as total_sales,
        COUNT(*) as total_orders,
        COALESCE(SUM(total) / 7, 0) as daily_avg,
        (SELECT COALESCE(SUM(quantity), 0) FROM sale_items si 
         INNER JOIN sales s ON si.sale_id = s.id 
         WHERE s.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)) as items_sold
        FROM sales WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
    $stats = $statsResult->fetch_assoc();
    
    // Daily breakdown
    $dailyResult = $conn->query("SELECT 
        DATE(created_at) as date,
        DAYNAME(created_at) as day_name,
        COUNT(*) as orders,
        COALESCE(SUM(total), 0) as sales
        FROM sales 
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date DESC");
    
    $daily = [];
    while ($row = $dailyResult->fetch_assoc()) {
        $row['date'] = date('d M Y', strtotime($row['date']));
        $daily[] = $row;
    }
    
    return ['success' => true, 'stats' => $stats, 'daily' => $daily];
}

// Monthly Report
function getMonthlyReport($conn) {
    $month = date('Y-m');
    
    // Stats
    $statsResult = $conn->query("SELECT 
        COALESCE(SUM(s.total), 0) as total_sales,
        COUNT(s.id) as total_orders,
        COALESCE(SUM(si.cost_price * si.quantity), 0) as total_cost,
        COALESCE(SUM(s.dues_amount), 0) as pending_dues
        FROM sales s
        LEFT JOIN sale_items si ON s.id = si.sale_id
        WHERE DATE_FORMAT(s.created_at, '%Y-%m') = '$month'");
    $stats = $statsResult->fetch_assoc();
    $stats['total_profit'] = $stats['total_sales'] - $stats['total_cost'];
    
    // Payment methods
    $pmResult = $conn->query("SELECT payment_method as method, SUM(paid_amount) as total
        FROM sales WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month'
        GROUP BY payment_method");
    
    $paymentMethods = [];
    while ($row = $pmResult->fetch_assoc()) {
        $paymentMethods[] = $row;
    }
    
    return ['success' => true, 'stats' => $stats, 'payment_methods' => $paymentMethods];
}

// Profit Report
function getProfitReport($conn) {
    $month = date('Y-m');
    
    // Revenue
    $revenueResult = $conn->query("SELECT COALESCE(SUM(total), 0) as revenue FROM sales WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month'");
    $revenue = $revenueResult->fetch_assoc()['revenue'];
    
    // Cost
    $costResult = $conn->query("SELECT COALESCE(SUM(si.cost_price * si.quantity), 0) as cost
        FROM sale_items si
        INNER JOIN sales s ON si.sale_id = s.id
        WHERE DATE_FORMAT(s.created_at, '%Y-%m') = '$month'");
    $cost = $costResult->fetch_assoc()['cost'];
    
    // Discounts
    $discountResult = $conn->query("SELECT COALESCE(SUM(discount_amount), 0) as discounts FROM sales WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month'");
    $discounts = $discountResult->fetch_assoc()['discounts'];
    
    // Dues received
    $duesResult = $conn->query("SELECT COALESCE(SUM(amount), 0) as received FROM payment_logs WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month'");
    $duesReceived = 0;
    if ($duesResult) {
        $duesReceived = $duesResult->fetch_assoc()['received'] ?? 0;
    }
    
    $profit = $revenue - $cost;
    
    return [
        'success' => true,
        'stats' => [
            'revenue' => $revenue,
            'cost' => $cost,
            'profit' => $profit,
            'discounts' => $discounts,
            'dues_received' => $duesReceived
        ]
    ];
}

// Top Products Report
function getTopProductsReport($conn) {
    $month = date('Y-m');
    
    $result = $conn->query("SELECT 
        p.name, p.barcode,
        SUM(si.quantity) as qty_sold,
        SUM(si.total) as revenue,
        SUM((si.unit_price - si.cost_price) * si.quantity) as profit
        FROM sale_items si
        INNER JOIN sales s ON si.sale_id = s.id
        INNER JOIN products p ON si.product_id = p.id
        WHERE DATE_FORMAT(s.created_at, '%Y-%m') = '$month'
        GROUP BY si.product_id
        ORDER BY qty_sold DESC
        LIMIT 20");
    
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    
    return ['success' => true, 'products' => $products];
}

// Stock Report
function getStockReport($conn) {
    // Stats
    $totalProducts = $conn->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'")->fetch_assoc()['count'];
    $stockValue = $conn->query("SELECT SUM(cost_price * stock) as value FROM products WHERE status = 'active'")->fetch_assoc()['value'] ?? 0;
    $lowStock = $conn->query("SELECT COUNT(*) as count FROM products WHERE stock <= min_stock AND stock > 0 AND status = 'active'")->fetch_assoc()['count'];
    $outOfStock = $conn->query("SELECT COUNT(*) as count FROM products WHERE stock = 0 AND status = 'active'")->fetch_assoc()['count'];
    
    // Products
    $result = $conn->query("SELECT p.*, c.name as category
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.status = 'active'
        ORDER BY p.stock ASC");
    
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    
    return [
        'success' => true,
        'stats' => [
            'total_products' => $totalProducts,
            'stock_value' => $stockValue,
            'low_stock' => $lowStock,
            'out_of_stock' => $outOfStock
        ],
        'products' => $products
    ];
}
?>
