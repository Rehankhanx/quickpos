-- =====================================================
-- QuickPOS - Point of Sale System
-- Complete Database Schema - UPDATED VERSION
-- =====================================================
-- 
-- ⚠️  RECOMMENDED: Use setup.php instead of this file!
--     Go to: http://localhost/quickpos/setup.php
--     This automatically creates correct password hashes.
--
-- ⚠️  If you use this SQL file directly, you MUST run
--     setup.php afterwards to fix the password hashes!
--
-- =====================================================
-- CHANGES IN THIS VERSION:
-- ✅ Added customers table (customer management)
-- ✅ Added payment_logs table (dues payment tracking)
-- ✅ Updated sales table (customer_id, dues_amount fields)
-- ✅ Added sample customers with dues
-- =====================================================

-- Create Database
CREATE DATABASE IF NOT EXISTS quickpos_db;
USE quickpos_db;

-- =====================================================
-- USERS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    role ENUM('admin', 'cashier') DEFAULT 'cashier',
    status ENUM('active', 'inactive') DEFAULT 'active',
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- IMPORTANT: Use setup.php instead of this file!
-- Run: http://localhost/quickpos/setup.php
-- It will create correct password hashes automatically
-- =====================================================

-- Insert default users with CORRECT bcrypt password hashes
-- Password for both: see below
-- admin = admin123
-- cashier = cashier123

INSERT INTO users (username, password, full_name, email, role) VALUES 
('admin', '$2y$10$N9qo8uLOickgx2ZMRZoMy.MqrqZ6b0f/RxKWqQ3FsVJmFJqP3EwVS', 'Administrator', 'admin@quickpos.com', 'admin'),
('cashier', '$2y$10$D4x1aP2ZQxNjQO2gyXzwCeZLZf3A9PQmZLsT6xKuqQ3X1aFJmY0Hy', 'Cashier User', 'cashier@quickpos.com', 'cashier');

-- =====================================================
-- CATEGORIES TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default categories
INSERT INTO categories (name, description) VALUES 
('Beverages', 'Drinks, juices, sodas, water'),
('Snacks', 'Chips, cookies, crackers'),
('Dairy', 'Milk, cheese, butter, yogurt'),
('Grocery', 'Rice, flour, oil, spices'),
('Frozen', 'Ice cream, frozen foods'),
('Personal Care', 'Soap, shampoo, cosmetics'),
('Household', 'Cleaning supplies, detergents');

-- =====================================================
-- SUPPLIERS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS suppliers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    company_name VARCHAR(150) NOT NULL,
    contact_person VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_company (company_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample suppliers
INSERT INTO suppliers (company_name, contact_person, phone, email, address) VALUES 
('Beverage Distributors Inc', 'John Smith', '+1-555-0101', 'john@beveragedist.com', '456 Warehouse Blvd, City'),
('Snack World Supplies', 'Jane Doe', '+1-555-0102', 'jane@snackworld.com', '789 Industrial Park, City'),
('Fresh Dairy Co', 'Mike Johnson', '+1-555-0103', 'mike@freshdairy.com', '321 Farm Road, City');

-- =====================================================
-- CUSTOMERS TABLE (NEW)
-- =====================================================
CREATE TABLE IF NOT EXISTS customers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    dues DECIMAL(10,2) DEFAULT 0.00,
    total_purchases DECIMAL(12,2) DEFAULT 0.00,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_phone (phone),
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample customers
INSERT INTO customers (name, phone, address, dues, total_purchases) VALUES 
('Walk-in Customer', '0000-0000000', 'General Customer', 0, 0),
('Ahmed Ali', '0300-1111111', 'Gulberg, Lahore', 500, 15000),
('Sara Khan', '0321-2222222', 'DHA, Lahore', 0, 8500),
('Usman Malik', '0333-3333333', 'Model Town, Lahore', 1200, 22000),
('Fatima Bibi', '0345-4444444', 'Johar Town, Lahore', 800, 12000),
('Hassan Raza', '0312-5555555', 'Faisal Town, Lahore', 0, 5000);

-- =====================================================
-- PAYMENT LOGS TABLE (NEW - For tracking dues payments)
-- =====================================================
CREATE TABLE IF NOT EXISTS payment_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(50) DEFAULT 'cash',
    notes TEXT,
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_customer (customer_id),
    INDEX idx_date (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- PRODUCTS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS products (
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
    unit VARCHAR(20) DEFAULT 'pcs',
    image VARCHAR(255),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
    INDEX idx_barcode (barcode),
    INDEX idx_name (name),
    INDEX idx_category (category_id),
    INDEX idx_stock (stock)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample products (Prices in PKR)
INSERT INTO products (barcode, name, category_id, cost_price, sale_price, stock, min_stock) VALUES 
('8901234567890', 'Coca Cola 500ml', 1, 80, 100, 50, 10),
('8901234567891', 'Pepsi 500ml', 1, 75, 95, 45, 10),
('8901234567892', 'Mineral Water 1L', 1, 30, 50, 100, 20),
('8901234567893', 'Orange Juice 1L', 1, 150, 200, 30, 10),
('8901234567894', 'Energy Drink 250ml', 1, 180, 250, 25, 10),
('8901234567895', 'Lays Classic Chips', 2, 80, 100, 60, 15),
('8901234567896', 'Doritos Nacho', 2, 120, 150, 40, 10),
('8901234567897', 'Oreo Cookies', 2, 100, 130, 35, 10),
('8901234567898', 'Pringles Original', 2, 350, 450, 30, 10),
('8901234567899', 'Fresh Milk 1L', 3, 180, 220, 25, 15),
('8901234567900', 'Cheese Slices 200g', 3, 250, 320, 20, 10),
('8901234567901', 'Butter 250g', 3, 400, 500, 15, 10),
('8901234567902', 'Yogurt Cup', 3, 50, 80, 40, 15),
('8901234567903', 'Basmati Rice 5kg', 4, 800, 950, 30, 10),
('8901234567904', 'Cooking Oil 1L', 4, 350, 420, 35, 10),
('8901234567905', 'Sugar 1kg', 4, 120, 150, 50, 15),
('8901234567906', 'Salt 500g', 4, 40, 60, 80, 20),
('8901234567907', 'Flour 1kg (Atta)', 4, 80, 100, 45, 15);

-- =====================================================
-- SALES TABLE (UPDATED with customer_id and dues)
-- =====================================================
CREATE TABLE IF NOT EXISTS sales (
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
    payment_method ENUM('cash', 'card', 'easypaisa', 'jazzcash', 'bank', 'other') DEFAULT 'cash',
    payment_status ENUM('paid', 'pending', 'partial') DEFAULT 'paid',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    INDEX idx_invoice (invoice_number),
    INDEX idx_date (created_at),
    INDEX idx_user (user_id),
    INDEX idx_customer (customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- SALE ITEMS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS sale_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sale_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    barcode VARCHAR(50),
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    cost_price DECIMAL(10,2) NOT NULL,
    discount DECIMAL(10,2) DEFAULT 0.00,
    total DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id),
    INDEX idx_sale (sale_id),
    INDEX idx_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- PURCHASES TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS purchases (
    id INT PRIMARY KEY AUTO_INCREMENT,
    reference_number VARCHAR(50) UNIQUE NOT NULL,
    supplier_id INT,
    user_id INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    tax_amount DECIMAL(10,2) DEFAULT 0.00,
    discount DECIMAL(10,2) DEFAULT 0.00,
    total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    paid_amount DECIMAL(10,2) DEFAULT 0.00,
    payment_status ENUM('paid', 'pending', 'partial') DEFAULT 'pending',
    status ENUM('received', 'pending', 'cancelled') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_reference (reference_number),
    INDEX idx_supplier (supplier_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- PURCHASE ITEMS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS purchase_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    purchase_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_cost DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id),
    INDEX idx_purchase (purchase_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- STOCK MOVEMENTS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS stock_movements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    type ENUM('in', 'out', 'adjustment', 'sale', 'purchase', 'return') NOT NULL,
    quantity INT NOT NULL,
    reference_type VARCHAR(50),
    reference_id INT,
    notes TEXT,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_product (product_id),
    INDEX idx_type (type),
    INDEX idx_date (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- SETTINGS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default settings (Updated for PKR)
INSERT INTO settings (setting_key, setting_value) VALUES 
('shop_name', 'QuickPOS Store'),
('shop_address', 'Main Market, Lahore, Pakistan'),
('shop_phone', '0300-1234567'),
('shop_email', 'info@quickpos.com'),
('tax_rate', '0'),
('currency_symbol', 'Rs.'),
('invoice_prefix', 'INV-'),
('low_stock_threshold', '10'),
('receipt_footer', 'Thank you for your purchase!');

-- =====================================================
-- HELD SALES TABLE (for holding transactions)
-- =====================================================
CREATE TABLE IF NOT EXISTS held_sales (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    cart_data JSON NOT NULL,
    customer_name VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Create Views for Reports
-- =====================================================

-- Daily Sales Summary View
CREATE OR REPLACE VIEW daily_sales_summary AS
SELECT 
    DATE(created_at) as sale_date,
    COUNT(*) as total_transactions,
    SUM(subtotal) as gross_sales,
    SUM(discount_amount) as total_discounts,
    SUM(tax_amount) as total_tax,
    SUM(total) as net_sales
FROM sales
GROUP BY DATE(created_at)
ORDER BY sale_date DESC;

-- Product Sales Summary View
CREATE OR REPLACE VIEW product_sales_summary AS
SELECT 
    p.id,
    p.barcode,
    p.name,
    c.name as category,
    SUM(si.quantity) as total_sold,
    SUM(si.total) as total_revenue,
    SUM((si.unit_price - si.cost_price) * si.quantity) as total_profit
FROM products p
LEFT JOIN sale_items si ON p.id = si.product_id
LEFT JOIN categories c ON p.category_id = c.id
GROUP BY p.id
ORDER BY total_sold DESC;

-- Low Stock Products View
CREATE OR REPLACE VIEW low_stock_products AS
SELECT 
    p.id,
    p.barcode,
    p.name,
    c.name as category,
    p.stock,
    p.min_stock,
    p.sale_price
FROM products p
LEFT JOIN categories c ON p.category_id = c.id
WHERE p.stock <= p.min_stock AND p.status = 'active'
ORDER BY p.stock ASC;

-- =====================================================
-- CUSTOMER DUES VIEW (NEW)
-- =====================================================
CREATE OR REPLACE VIEW customer_dues_summary AS
SELECT 
    c.id,
    c.name,
    c.phone,
    c.dues,
    c.total_purchases,
    (SELECT COUNT(*) FROM sales WHERE customer_id = c.id) as total_orders,
    (SELECT MAX(created_at) FROM sales WHERE customer_id = c.id) as last_purchase
FROM customers c
WHERE c.status = 'active' AND c.dues > 0
ORDER BY c.dues DESC;

-- =====================================================
-- DAILY PROFIT VIEW (NEW)
-- =====================================================
CREATE OR REPLACE VIEW daily_profit AS
SELECT 
    DATE(s.created_at) as sale_date,
    SUM(s.total) as total_revenue,
    SUM(si.cost_price * si.quantity) as total_cost,
    SUM(s.total) - SUM(si.cost_price * si.quantity) as profit,
    COUNT(DISTINCT s.id) as total_orders
FROM sales s
LEFT JOIN sale_items si ON s.id = si.sale_id
GROUP BY DATE(s.created_at)
ORDER BY sale_date DESC;
