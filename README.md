# QuickPOS - Point of Sale System

A complete, production-ready Point of Sale (POS) system built with PHP, MySQL, and Bootstrap.

## Features

- **User Authentication** - Secure login with role-based access (Admin/Cashier)
- **POS Terminal** - Fast barcode scanning with keyboard input support
- **Product Management** - Full CRUD with barcode generation
- **Inventory Management** - Stock tracking, adjustments, and low-stock alerts
- **Sales Processing** - Cart management, discounts, tax calculation
- **Invoice Printing** - Professional invoices with print support
- **Reports** - Daily, monthly, profit/loss, and stock reports
- **Multi-user Support** - Admin and cashier roles

## Requirements

- XAMPP (Apache + MySQL)
- PHP 7.4 or higher
- MySQL 5.7 or higher

## Installation

### Step 1: Copy Files
Copy the entire project folder to your XAMPP htdocs directory:
```
C:\xampp\htdocs\quickpos\
```

### Step 2: Start XAMPP
1. Open XAMPP Control Panel
2. Start **Apache** and **MySQL**

### Step 3: Create Database
**Option A: Automatic (Recommended)**
Simply open the application in your browser. The database will be created automatically.

**Option B: Manual**
1. Open phpMyAdmin: http://localhost/phpmyadmin
2. Create a new database named `quickpos_db`
3. Import the SQL file: `sql/database.sql`

### Step 4: Access the Application
Open your browser and go to:
```
http://localhost/quickpos/
```

## Default Login Credentials

| Role    | Username | Password    |
|---------|----------|-------------|
| Admin   | admin    | admin123    |
| Cashier | cashier  | cashier123  |

**⚠️ Important:** Change the default passwords after first login!

## Folder Structure

```
quickpos/
├── ajax/                    # AJAX PHP handlers
│   ├── login.php
│   ├── logout.php
│   ├── get_products.php
│   ├── save_product.php
│   ├── save_sale.php
│   └── ...
├── assets/
│   └── css/
│       └── style.css       # Custom styles
├── config/
│   └── database.php        # Database configuration
├── includes/
│   ├── auth.php            # Authentication functions
│   ├── functions.php       # Helper functions
│   ├── header.php          # Common header
│   └── footer.php          # Common footer
├── pages/
│   ├── dashboard.php       # Dashboard
│   ├── pos.php             # POS Terminal
│   ├── products.php        # Product management
│   ├── categories.php      # Categories
│   ├── inventory.php       # Inventory management
│   ├── suppliers.php       # Suppliers
│   ├── sales.php           # Sales history
│   ├── reports.php         # Reports
│   ├── users.php           # User management
│   └── settings.php        # System settings
├── sql/
│   └── database.sql        # Database schema
├── index.php               # Login page
└── README.md               # This file
```

## Database Configuration

If you need to change database settings, edit `config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // Your MySQL password
define('DB_NAME', 'quickpos_db');
```

## Using the Barcode Scanner

The POS terminal supports USB barcode scanners that work as keyboard input:

1. Connect your barcode scanner
2. Go to POS Terminal
3. The barcode input field is auto-focused
4. Scan any barcode - product will be added automatically
5. Press Enter after scanning (most scanners do this automatically)

## Key Features Guide

### POS Terminal
- Scan barcodes or click products to add to cart
- Adjust quantities with +/- buttons
- Apply discounts (fixed amount or percentage)
- Choose payment method (Cash/Card)
- Complete sale and print invoice

### Product Management
- Add products with unique barcodes
- Generate random barcodes
- Set cost price, sale price, and stock
- Track low stock items

### Inventory
- View current stock levels
- Adjust stock (add/remove)
- Track all stock movements
- Low stock alerts

### Reports
- Daily sales summary
- Monthly sales summary
- Profit/loss analysis
- Current stock report

## Keyboard Shortcuts

| Key | Action |
|-----|--------|
| F12 | Complete Sale (in POS) |

## Troubleshooting

### "Connection failed" error
- Make sure MySQL is running in XAMPP
- Check database credentials in `config/database.php`

### Products not loading
- Check if the database was created properly
- Run the SQL file manually in phpMyAdmin

### Login not working
- Clear browser cache and cookies
- Make sure the users table has data

## Security Notes

1. Change default passwords immediately
2. Use HTTPS in production
3. Configure proper file permissions
4. Keep PHP and MySQL updated

## License

This project is open source and available for personal and commercial use.

## Support

For issues or questions, please check the code comments or create an issue.
