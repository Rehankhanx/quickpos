<?php
/**
 * Test Sale & User Verification Script
 * Run this to test if everything works
 * URL: http://localhost/quickpos/test_sale.php
 */

echo "<h1>QuickPOS - System Test</h1>";
echo "<pre style='background:#1e293b;color:#10b981;padding:20px;border-radius:10px;'>";

// Step 1: Database Connection
echo "Step 1: Connecting to database...\n";
$conn = new mysqli('localhost', 'root', '', 'quickpos_db');
if ($conn->connect_error) {
    echo "<span style='color:#ef4444'>FAILED: " . $conn->connect_error . "</span>\n";
    echo "</pre>";
    echo "<a href='setup.php' class='btn' style='display:inline-block;padding:15px 30px;background:#2563eb;color:white;text-decoration:none;border-radius:8px;'>Run Setup</a>";
    exit;
}
echo "<span style='color:#10b981'>OK</span>\n\n";

// Step 2: Check Users Table
echo "Step 2: Checking users table...\n";
$usersCheck = $conn->query("SELECT id, username, role, status FROM users");
if (!$usersCheck) {
    echo "<span style='color:#ef4444'>Users table doesn't exist!</span>\n";
    echo "</pre>";
    echo "<a href='setup.php' class='btn' style='display:inline-block;padding:15px 30px;background:#2563eb;color:white;text-decoration:none;border-radius:8px;'>Run Setup</a>";
    exit;
}

if ($usersCheck->num_rows == 0) {
    echo "<span style='color:#ef4444'>No users found in database!</span>\n";
    echo "</pre>";
    echo "<a href='setup.php' class='btn' style='display:inline-block;padding:15px 30px;background:#2563eb;color:white;text-decoration:none;border-radius:8px;'>Run Setup</a>";
    exit;
}

echo "  Users found:\n";
while ($u = $usersCheck->fetch_assoc()) {
    echo "    - ID: <span style='color:#fbbf24'>{$u['id']}</span>, Username: <span style='color:#60a5fa'>{$u['username']}</span>, Role: {$u['role']}, Status: {$u['status']}\n";
}
echo "\n";

// Step 3: Check tables exist
echo "Step 3: Checking tables...\n";
$tables = ['sales', 'sale_items', 'products', 'stock_movements', 'customers'];
$allTablesOk = true;
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows > 0) {
        echo "  ✓ $table exists\n";
    } else {
        echo "  <span style='color:#ef4444'>✗ $table MISSING</span>\n";
        $allTablesOk = false;
    }
}

if (!$allTablesOk) {
    echo "</pre>";
    echo "<a href='setup.php' class='btn' style='display:inline-block;padding:15px 30px;background:#2563eb;color:white;text-decoration:none;border-radius:8px;'>Run Setup</a>";
    exit;
}
echo "\n";

// Step 4: Check products
echo "Step 4: Checking products...\n";
$products = $conn->query("SELECT id, name, stock, sale_price FROM products WHERE status = 'active' LIMIT 5");
if ($products->num_rows > 0) {
    while ($p = $products->fetch_assoc()) {
        echo "  Product #{$p['id']}: {$p['name']} (Stock: {$p['stock']}, Price: Rs.{$p['sale_price']})\n";
    }
} else {
    echo "  <span style='color:#ef4444'>No products found!</span>\n";
}
echo "\n";

// Step 5: Test creating a sale
echo "Step 5: Testing sale creation...\n";

// Get first user ID
$firstUser = $conn->query("SELECT id FROM users LIMIT 1")->fetch_assoc();
$userId = $firstUser['id'];
echo "  Using user ID: $userId\n";

// Get a product
$product = $conn->query("SELECT * FROM products WHERE stock > 0 LIMIT 1")->fetch_assoc();
if (!$product) {
    echo "<span style='color:#ef4444'>No products with stock available!</span>\n";
    exit;
}

$oldStock = $product['stock'];
echo "  Using product: {$product['name']} (Stock before: $oldStock)\n";

// Create test sale
$invoiceNumber = 'TEST-' . date('YmdHis');
$total = $product['sale_price'];

$conn->begin_transaction();

try {
    // Insert sale with valid user_id
    $saleSQL = "INSERT INTO sales (invoice_number, user_id, subtotal, total, paid_amount, payment_method, payment_status) 
                VALUES ('$invoiceNumber', $userId, $total, $total, $total, 'cash', 'paid')";
    
    if (!$conn->query($saleSQL)) {
        throw new Exception("Sale insert failed: " . $conn->error);
    }
    
    $saleId = $conn->insert_id;
    echo "  ✓ Sale created (ID: $saleId)\n";
    
    // Insert sale item
    $itemSQL = "INSERT INTO sale_items (sale_id, product_id, product_name, quantity, unit_price, cost_price, total) 
                VALUES ($saleId, {$product['id']}, '{$product['name']}', 1, {$product['sale_price']}, {$product['cost_price']}, {$product['sale_price']})";
    
    if (!$conn->query($itemSQL)) {
        throw new Exception("Sale item insert failed: " . $conn->error);
    }
    echo "  ✓ Sale item added\n";
    
    // Update stock
    $stockSQL = "UPDATE products SET stock = stock - 1 WHERE id = {$product['id']}";
    if (!$conn->query($stockSQL)) {
        throw new Exception("Stock update failed: " . $conn->error);
    }
    echo "  ✓ Stock updated\n";
    
    // Verify stock changed
    $newStock = $conn->query("SELECT stock FROM products WHERE id = {$product['id']}")->fetch_assoc()['stock'];
    echo "  Stock after: $newStock (reduced by 1)\n";
    
    if ($newStock == $oldStock - 1) {
        echo "\n<span style='color:#10b981;font-size:18px'>✅ SALE TEST PASSED!</span>\n";
    } else {
        echo "\n<span style='color:#ef4444'>❌ Stock not reduced correctly</span>\n";
    }
    
    $conn->commit();
    
    // Cleanup - delete test sale
    echo "\nStep 6: Cleaning up test data...\n";
    $conn->query("DELETE FROM sale_items WHERE sale_id = $saleId");
    $conn->query("DELETE FROM sales WHERE id = $saleId");
    $conn->query("UPDATE products SET stock = $oldStock WHERE id = {$product['id']}");
    echo "  ✓ Test data cleaned up\n";
    echo "  ✓ Stock restored to $oldStock\n";
    
} catch (Exception $e) {
    $conn->rollback();
    echo "<span style='color:#ef4444'>ERROR: " . $e->getMessage() . "</span>\n";
    
    // Check if it's a foreign key error
    if (strpos($e->getMessage(), 'foreign key') !== false) {
        echo "\n<span style='color:#fbbf24'>⚠️ Foreign key error detected!</span>\n";
        echo "This means the user_id doesn't exist in users table.\n";
        echo "Please run setup.php to fix this.\n";
    }
}

echo "\n";
echo "═══════════════════════════════════════════\n";
echo "<span style='color:#fbbf24'>If all tests passed, your POS should work!</span>\n";
echo "═══════════════════════════════════════════\n";
echo "</pre>";

echo "<br>";
echo "<a href='setup.php' style='display:inline-block;padding:15px 30px;background:#f59e0b;color:white;text-decoration:none;border-radius:8px;font-weight:bold;margin-right:10px;'>Re-run Setup</a>";
echo "<a href='index.php' style='display:inline-block;padding:15px 30px;background:#2563eb;color:white;text-decoration:none;border-radius:8px;font-weight:bold;margin-right:10px;'>Go to Login</a>";
echo "<a href='pages/pos.php' style='display:inline-block;padding:15px 30px;background:#10b981;color:white;text-decoration:none;border-radius:8px;font-weight:bold;'>Open POS Terminal</a>";

$conn->close();
?>
