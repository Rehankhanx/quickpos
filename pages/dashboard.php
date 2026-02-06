<?php
/**
 * Dashboard Page
 * QuickPOS - Point of Sale System
 */

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';
require_once '../includes/header.php';

// Get statistics
$todayStats = getDailySalesStats($conn);
$monthlyStats = getMonthlySalesStats($conn);
$profitStats = getProfitStats($conn);
$topProducts = getTopSellingProducts($conn, 5);
$lowStockProducts = getLowStockProducts($conn);

// Get total products
$productCount = $conn->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'")->fetch_assoc()['count'];
?>

<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="icon blue"><i class="bi bi-currency-dollar"></i></div>
            <h3><?php echo formatCurrency($todayStats['net_sales'] ?? 0); ?></h3>
            <p>Today's Sales</p>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="icon green"><i class="bi bi-receipt"></i></div>
            <h3><?php echo $todayStats['total_transactions'] ?? 0; ?></h3>
            <p>Today's Orders</p>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="icon yellow"><i class="bi bi-box-seam"></i></div>
            <h3><?php echo $productCount; ?></h3>
            <p>Total Products</p>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="icon red"><i class="bi bi-exclamation-triangle"></i></div>
            <h3><?php echo count($lowStockProducts); ?></h3>
            <p>Low Stock Items</p>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="icon purple"><i class="bi bi-calendar-month"></i></div>
            <h3><?php echo formatCurrency($monthlyStats['net_sales'] ?? 0); ?></h3>
            <p>Monthly Sales</p>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="icon green"><i class="bi bi-graph-up-arrow"></i></div>
            <h3><?php echo formatCurrency($profitStats['gross_profit'] ?? 0); ?></h3>
            <p>Monthly Profit</p>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="icon blue"><i class="bi bi-cart-check"></i></div>
            <h3><?php echo $monthlyStats['total_transactions'] ?? 0; ?></h3>
            <p>Monthly Orders</p>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="icon yellow"><i class="bi bi-cash-stack"></i></div>
            <h3><?php echo formatCurrency($monthlyStats['total_discounts'] ?? 0); ?></h3>
            <p>Total Discounts</p>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Top Selling Products -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-trophy me-2"></i>Top Selling Products</span>
                <a href="reports.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th class="text-center">Sold</th>
                            <th class="text-end">Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($topProducts)): ?>
                            <tr>
                                <td colspan="3" class="text-center py-4 text-muted">No sales data yet</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($topProducts as $product): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($product['name']); ?></strong><br>
                                    <small class="text-muted"><?php echo $product['barcode']; ?></small>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-success"><?php echo $product['total_sold'] ?? 0; ?></span>
                                </td>
                                <td class="text-end fw-bold"><?php echo formatCurrency($product['total_revenue'] ?? 0); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Low Stock Alert -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-exclamation-triangle text-warning me-2"></i>Low Stock Alert</span>
                <a href="inventory.php" class="btn btn-sm btn-outline-warning">Manage Stock</a>
            </div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th class="text-center">Current</th>
                            <th class="text-center">Min</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($lowStockProducts)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">
                                    <i class="bi bi-check-circle text-success me-2"></i>All products are well stocked
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach (array_slice($lowStockProducts, 0, 5) as $product): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($product['name']); ?></strong><br>
                                    <small class="text-muted"><?php echo $product['barcode']; ?></small>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?php echo $product['stock'] == 0 ? 'bg-danger' : 'bg-warning text-dark'; ?>">
                                        <?php echo $product['stock']; ?>
                                    </span>
                                </td>
                                <td class="text-center"><?php echo $product['min_stock']; ?></td>
                                <td>
                                    <?php if ($product['stock'] == 0): ?>
                                        <span class="badge bg-danger">Out of Stock</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Low Stock</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Recent Sales -->
<div class="card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-clock-history me-2"></i>Recent Sales</span>
        <a href="sales.php" class="btn btn-sm btn-outline-primary">View All</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Date & Time</th>
                        <th>Cashier</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="recentSalesTable">
                    <?php
                    $recentSales = $conn->query("SELECT s.*, u.full_name as cashier_name,
                                                (SELECT COUNT(*) FROM sale_items WHERE sale_id = s.id) as item_count
                                                FROM sales s
                                                LEFT JOIN users u ON s.user_id = u.id
                                                ORDER BY s.created_at DESC LIMIT 10");
                    
                    if ($recentSales->num_rows === 0):
                    ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No sales yet</td>
                        </tr>
                    <?php else: ?>
                        <?php while ($sale = $recentSales->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo $sale['invoice_number']; ?></strong></td>
                            <td><?php echo formatDateTime($sale['created_at']); ?></td>
                            <td><?php echo htmlspecialchars($sale['cashier_name']); ?></td>
                            <td><?php echo $sale['item_count']; ?> items</td>
                            <td class="fw-bold"><?php echo formatCurrency($sale['total']); ?></td>
                            <td>
                                <span class="badge <?php echo $sale['payment_method'] === 'cash' ? 'bg-success' : 'bg-info'; ?>">
                                    <?php echo strtoupper($sale['payment_method']); ?>
                                </span>
                            </td>
                            <td><span class="badge bg-success">Completed</span></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
