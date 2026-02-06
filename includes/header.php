<?php
/**
 * Common Header - UPDATED with Customers
 * QuickPOS - Point of Sale System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

// Check authentication
requireAuth();

// Check session timeout
if (!checkSessionTimeout()) {
    header('Location: ../index.php?timeout=1');
    exit;
}

// Get current user
$currentUser = getCurrentUser();

// Get settings
$settings = getAllSettings($conn);
$shopName = $settings['shop_name'] ?? 'QuickPOS';
$currency = $settings['currency_symbol'] ?? 'Rs.';

// Get low stock count for notification
$lowStockCount = count(getLowStockProducts($conn));

// Get total dues
$totalDues = $conn->query("SELECT SUM(dues) as total FROM customers WHERE status = 'active'")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Dashboard'; ?> - <?php echo htmlspecialchars($shopName); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <i class="bi bi-shop"></i>
            <h3><?php echo htmlspecialchars($shopName); ?></h3>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="<?php echo $currentPage === 'dashboard' ? 'active' : ''; ?>">
                <i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="pos.php" class="<?php echo $currentPage === 'pos' ? 'active' : ''; ?>">
                <i class="bi bi-upc-scan"></i> POS Terminal</a></li>
            <li><a href="products.php" class="<?php echo $currentPage === 'products' ? 'active' : ''; ?>">
                <i class="bi bi-box-seam"></i> Products</a></li>
            <li><a href="categories.php" class="<?php echo $currentPage === 'categories' ? 'active' : ''; ?>">
                <i class="bi bi-tags"></i> Categories</a></li>
            <li><a href="customers.php" class="<?php echo $currentPage === 'customers' ? 'active' : ''; ?>">
                <i class="bi bi-people"></i> Customers
                <?php if ($totalDues > 0): ?>
                    <span class="badge bg-danger ms-auto"><?php echo $currency . number_format($totalDues); ?></span>
                <?php endif; ?>
            </a></li>
            <li><a href="inventory.php" class="<?php echo $currentPage === 'inventory' ? 'active' : ''; ?>">
                <i class="bi bi-archive"></i> Inventory</a></li>
            <li><a href="suppliers.php" class="<?php echo $currentPage === 'suppliers' ? 'active' : ''; ?>">
                <i class="bi bi-truck"></i> Suppliers</a></li>
            <li><a href="sales.php" class="<?php echo $currentPage === 'sales' ? 'active' : ''; ?>">
                <i class="bi bi-receipt"></i> Sales History</a></li>
            <li><a href="reports.php" class="<?php echo $currentPage === 'reports' ? 'active' : ''; ?>">
                <i class="bi bi-graph-up"></i> Reports</a></li>
            <?php if (isAdmin()): ?>
            <li><a href="users.php" class="<?php echo $currentPage === 'users' ? 'active' : ''; ?>">
                <i class="bi bi-person-gear"></i> Users</a></li>
            <li><a href="settings.php" class="<?php echo $currentPage === 'settings' ? 'active' : ''; ?>">
                <i class="bi bi-gear"></i> Settings</a></li>
            <?php endif; ?>
            <li><a href="#" id="logoutBtn"><i class="bi bi-box-arrow-left"></i> Logout</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navbar -->
        <div class="top-navbar">
            <div class="d-flex align-items-center">
                <button class="btn btn-light me-3 d-lg-none" id="sidebarToggle">
                    <i class="bi bi-list"></i>
                </button>
                <h2 class="page-title mb-0"><?php echo $pageTitle ?? 'Dashboard'; ?></h2>
            </div>
            <div class="d-flex align-items-center gap-3">
                <!-- Low Stock Alert -->
                <?php if ($lowStockCount > 0): ?>
                <div class="dropdown">
                    <button class="btn btn-outline-warning position-relative" data-bs-toggle="dropdown">
                        <i class="bi bi-exclamation-triangle"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?php echo $lowStockCount; ?>
                        </span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end p-3" style="width: 300px;">
                        <h6 class="mb-2"><i class="bi bi-exclamation-triangle text-warning me-2"></i>Low Stock Alert</h6>
                        <small class="text-muted"><?php echo $lowStockCount; ?> product(s) are running low</small>
                        <hr>
                        <a href="inventory.php" class="btn btn-sm btn-warning w-100">View Inventory</a>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Date/Time -->
                <span class="text-muted d-none d-md-inline" id="currentDateTime"></span>
                
                <!-- User Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                        <div class="user-avatar"><?php echo strtoupper(substr($currentUser['full_name'], 0, 1)); ?></div>
                        <div class="d-none d-md-block text-start">
                            <strong class="d-block" style="font-size: 14px;"><?php echo htmlspecialchars($currentUser['full_name']); ?></strong>
                            <small class="text-muted"><?php echo ucfirst($currentUser['role']); ?></small>
                        </div>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="#"><i class="bi bi-person me-2"></i>Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="#" id="logoutBtn2"><i class="bi bi-box-arrow-left me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Content Area -->
        <div class="content-area">
