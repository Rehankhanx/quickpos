<?php
/**
 * QuickPOS Setup Script - FIXED USER CREATION
 * Run this to setup database and create tables
 * URL: http://localhost/quickpos/setup.php
 */

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'quickpos_db';

echo "<!DOCTYPE html><html><head><title>QuickPOS Setup</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head><body class='bg-light'><div class='container py-5'>";
echo "<div class='card shadow'><div class='card-header bg-primary text-white'><h3 class='mb-0'><i class='bi bi-gear'></i> QuickPOS Setup</h3></div>";
echo "<div class='card-body'><pre style='background:#1e293b;color:#10b981;padding:20px;border-radius:8px;max-height:500px;overflow:auto;'>";

// Step 1: Connect
echo "Step 1: Connecting to MySQL... ";
$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    echo "<span style='color:#ef4444'>FAILED!</span>\n" . $conn->connect_error;
    exit;
}
echo "<span style='color:#10b981'>OK</span>\n";

// Step 2: Create Database
echo "Step 2: Creating database... ";
$conn->query("CREATE DATABASE IF NOT EXISTS $dbname");
$conn->select_db($dbname);
echo "<span style='color:#10b981'>OK</span>\n";

// Step 3: Drop and recreate users table to fix foreign key issues
echo "Step 3: Fixing users table...\n";

// Check if sales table has data
$salesCheck = $conn->query("SELECT COUNT(*) as cnt FROM sales");
$hasSales = false;
if ($salesCheck) {
    $hasSales = $salesCheck->fetch_assoc()['cnt'] > 0;
}

if (!$hasSales) {
    // Safe to recreate users table
    $conn->query("SET FOREIGN_KEY_CHECKS = 0");
    $conn->query("DROP TABLE IF EXISTS users");
    $conn->query("SET FOREIGN_KEY_CHECKS = 1");
}

// Create Users table
$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    role ENUM('admin', 'cashier') DEFAULT 'cashier',
    status ENUM('active', 'inactive') DEFAULT 'active',
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
echo "  ✓ users table ready\n";

// Step 4: Create/Update other tables
echo "Step 4: Creating tables...\n";

// Categories
$conn->query("CREATE TABLE IF NOT EXISTS categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
echo "  ✓ categories\n";

// Suppliers
$conn->query("CREATE TABLE IF NOT EXISTS suppliers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    company_name VARCHAR(150) NOT NULL,
    contact_person VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
echo "  ✓ suppliers\n";

// Products
$conn->query("CREATE TABLE IF NOT EXISTS products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    barcode VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    category_id INT,
    supplier_id INT,
    cost_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    sale_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    stock INT NOT NULL DEFAULT 0,
    min_stock INT DEFAULT 10,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_barcode (barcode)
)");
echo "  ✓ products\n";

// Customers
$conn->query("CREATE TABLE IF NOT EXISTS customers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    dues DECIMAL(10,2) DEFAULT 0.00,
    total_purchases DECIMAL(12,2) DEFAULT 0.00,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
echo "  ✓ customers\n";

// Payment Logs
$conn->query("CREATE TABLE IF NOT EXISTS payment_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT,
    amount DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(50),
    notes TEXT,
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
echo "  ✓ payment_logs\n";

// Sales - Remove foreign key constraint for easier setup
$conn->query("CREATE TABLE IF NOT EXISTS sales (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_number VARCHAR(50) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    customer_id INT DEFAULT NULL,
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    discount_percent DECIMAL(5,2) DEFAULT 0.00,
    tax_percent DECIMAL(5,2) DEFAULT 0.00,
    tax_amount DECIMAL(10,2) DEFAULT 0.00,
    total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    paid_amount DECIMAL(10,2) DEFAULT 0.00,
    change_amount DECIMAL(10,2) DEFAULT 0.00,
    dues_amount DECIMAL(10,2) DEFAULT 0.00,
    payment_method VARCHAR(50) DEFAULT 'cash',
    payment_status ENUM('paid', 'partial', 'unpaid') DEFAULT 'paid',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_invoice (invoice_number),
    INDEX idx_date (created_at)
)");
echo "  ✓ sales\n";

// Sale Items
$conn->query("CREATE TABLE IF NOT EXISTS sale_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sale_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    barcode VARCHAR(50),
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    cost_price DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
echo "  ✓ sale_items\n";

// Stock Movements
$conn->query("CREATE TABLE IF NOT EXISTS stock_movements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    type ENUM('in', 'out', 'adjustment', 'sale', 'purchase') NOT NULL,
    quantity INT NOT NULL,
    reference_type VARCHAR(50),
    reference_id INT,
    notes TEXT,
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
echo "  ✓ stock_movements\n";

// Settings
$conn->query("CREATE TABLE IF NOT EXISTS settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
echo "  ✓ settings\n";

// Held Sales
$conn->query("CREATE TABLE IF NOT EXISTS held_sales (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    cart_data TEXT,
    customer_name VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
echo "  ✓ held_sales\n";

// Step 5: Create Users - IMPORTANT FIX
echo "\nStep 5: Creating/Updating users...\n";

// Delete existing users and recreate with correct passwords
$conn->query("DELETE FROM users WHERE username IN ('admin', 'cashier')");

// Create password hashes
$adminPass = password_hash('admin123', PASSWORD_DEFAULT);
$cashierPass = password_hash('cashier123', PASSWORD_DEFAULT);

// Insert admin
$adminSQL = "INSERT INTO users (username, password, full_name, email, role, status) 
             VALUES ('admin', '$adminPass', 'Administrator', 'admin@quickpos.com', 'admin', 'active')";
if ($conn->query($adminSQL)) {
    $adminId = $conn->insert_id;
    echo "  ✓ Admin created (ID: $adminId)\n";
    echo "    Username: <span style='color:#60a5fa'>admin</span>\n";
    echo "    Password: <span style='color:#60a5fa'>admin123</span>\n";
} else {
    echo "  <span style='color:#ef4444'>Admin creation failed: " . $conn->error . "</span>\n";
}

// Insert cashier
$cashierSQL = "INSERT INTO users (username, password, full_name, email, role, status) 
               VALUES ('cashier', '$cashierPass', 'Cashier User', 'cashier@quickpos.com', 'cashier', 'active')";
if ($conn->query($cashierSQL)) {
    $cashierId = $conn->insert_id;
    echo "  ✓ Cashier created (ID: $cashierId)\n";
    echo "    Username: <span style='color:#60a5fa'>cashier</span>\n";
    echo "    Password: <span style='color:#60a5fa'>cashier123</span>\n";
} else {
    echo "  <span style='color:#ef4444'>Cashier creation failed: " . $conn->error . "</span>\n";
}

// Verify users exist
$userCheck = $conn->query("SELECT id, username, role FROM users");
echo "\n  Users in database:\n";
while ($u = $userCheck->fetch_assoc()) {
    echo "    - ID: {$u['id']}, Username: {$u['username']}, Role: {$u['role']}\n";
}

// Step 6: Default Data
echo "\nStep 6: Adding default data...\n";

// Categories
$conn->query("INSERT IGNORE INTO categories (name, description) VALUES 
    ('Beverages', 'Drinks and juices'),
    ('Snacks', 'Chips and cookies'),
    ('Dairy', 'Milk and cheese'),
    ('Grocery', 'Rice, flour, oil')");
echo "  ✓ Categories added\n";

// Sample Customers
$conn->query("INSERT IGNORE INTO customers (name, phone, address, dues) VALUES 
    ('Walk-in Customer', '0000-0000000', 'General Customer', 0),
    ('Ahmed Ali', '0300-1111111', 'Gulberg, Lahore', 500),
    ('Sara Khan', '0321-2222222', 'DHA, Lahore', 0),
    ('Usman Malik', '0333-3333333', 'Model Town', 1200)");
echo "  ✓ Sample customers added\n";

// Settings
$conn->query("INSERT INTO settings (setting_key, setting_value) VALUES 
    ('shop_name', 'QuickPOS Store'),
    ('shop_address', 'Main Market, Lahore'),
    ('shop_phone', '0300-1234567'),
    ('tax_rate', '0'),
    ('currency_symbol', 'Rs.'),
    ('invoice_prefix', 'INV-')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
echo "  ✓ Settings configured\n";

// Sample Products
$conn->query("INSERT IGNORE INTO products (barcode, name, category_id, cost_price, sale_price, stock) VALUES 
    ('8901234567890', 'Coca Cola 500ml', 1, 80, 100, 50),
    ('8901234567891', 'Pepsi 500ml', 1, 75, 95, 45),
    ('8901234567892', 'Mineral Water 1L', 1, 30, 50, 100),
    ('8901234567893', 'Lays Classic', 2, 80, 100, 60),
    ('8901234567894', 'Oreo Cookies', 2, 120, 150, 35),
    ('8901234567895', 'Fresh Milk 1L', 3, 180, 220, 25),
    ('8901234567896', 'Cheese Slices', 3, 250, 320, 20),
    ('8901234567897', 'Basmati Rice 5kg', 4, 800, 950, 30),
    ('8901234567898', 'Cooking Oil 1L', 4, 350, 420, 35),
    ('8901234567899', 'Sugar 1kg', 4, 120, 150, 50)");
echo "  ✓ Sample products added\n";

echo "\n<span style='color:#fbbf24;font-size:18px'>════════════════════════════════════════</span>\n";
echo "<span style='color:#10b981;font-size:20px'>✅ SETUP COMPLETED SUCCESSFULLY!</span>\n";
echo "<span style='color:#fbbf24;font-size:18px'>════════════════════════════════════════</span>\n\n";

echo "<span style='color:#60a5fa'>Login Credentials:</span>\n";
echo "  Admin:   <span style='color:#fff'>admin / admin123</span>\n";
echo "  Cashier: <span style='color:#fff'>cashier / cashier123</span>\n";

echo "</pre></div>";
echo "<div class='card-footer'>";
echo "<a href='index.php' class='btn btn-primary btn-lg'><i class='bi bi-box-arrow-in-right'></i> Go to Login</a> ";
echo "<a href='pages/pos.php' class='btn btn-success btn-lg ms-2'><i class='bi bi-cart'></i> Go to POS</a> ";
echo "</div></div></div>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css' rel='stylesheet'>";
echo "</body></html>";

$conn->close();
?>
