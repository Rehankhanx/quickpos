<?php
/**
 * Inventory Management Page with Print
 * QuickPOS - Point of Sale System
 */

$pageTitle = 'Inventory';
$currentPage = 'inventory';
require_once '../includes/header.php';

// Get inventory stats
$totalValue = $conn->query("SELECT SUM(cost_price * stock) as total FROM products WHERE status = 'active'")->fetch_assoc()['total'] ?? 0;
$lowStockCount = count(getLowStockProducts($conn));
$outOfStockCount = $conn->query("SELECT COUNT(*) as count FROM products WHERE stock = 0 AND status = 'active'")->fetch_assoc()['count'];
$totalProducts = $conn->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'")->fetch_assoc()['count'];

// Get products for adjustment dropdown
$products = $conn->query("SELECT id, name, stock FROM products WHERE status = 'active' ORDER BY name");
$productsList = [];
while ($p = $products->fetch_assoc()) {
    $productsList[] = $p;
}

// Get all products for table
$allProducts = $conn->query("SELECT p.*, c.name as category_name FROM products p 
                              LEFT JOIN categories c ON p.category_id = c.id 
                              WHERE p.status = 'active' ORDER BY p.stock ASC");
?>

<style>
    @media print {
        body * { visibility: hidden; }
        #printArea, #printArea * { visibility: visible; }
        #printArea { position: absolute; left: 0; top: 0; width: 100%; }
        .no-print { display: none !important; }
    }
    .inventory-stat { 
        background: white;
        padding: 20px; 
        border-radius: 12px; 
        text-align: center;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        border-left: 4px solid;
    }
    .inventory-stat.blue { border-color: #2563eb; }
    .inventory-stat.green { border-color: #10b981; }
    .inventory-stat.yellow { border-color: #f59e0b; }
    .inventory-stat.red { border-color: #ef4444; }
    .inventory-stat h3 { margin: 0; font-size: 24px; }
    .inventory-stat p { margin: 5px 0 0; color: #6b7280; }
    .stock-badge {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    .stock-ok { background: #d1fae5; color: #059669; }
    .stock-low { background: #fef3c7; color: #d97706; }
    .stock-out { background: #fee2e2; color: #dc2626; }
</style>

<div class="no-print">
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="inventory-stat blue">
                <h3><?php echo $totalProducts; ?></h3>
                <p><i class="bi bi-box-seam me-1"></i>Total Products</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="inventory-stat green">
                <h3>Rs. <?php echo number_format($totalValue); ?></h3>
                <p><i class="bi bi-currency-dollar me-1"></i>Stock Value</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="inventory-stat yellow">
                <h3><?php echo $lowStockCount; ?></h3>
                <p><i class="bi bi-exclamation-triangle me-1"></i>Low Stock</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="inventory-stat red">
                <h3><?php echo $outOfStockCount; ?></h3>
                <p><i class="bi bi-x-circle me-1"></i>Out of Stock</p>
            </div>
        </div>
    </div>

    <!-- Stock Adjustment -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="bi bi-sliders me-2"></i>Quick Stock Adjustment
        </div>
        <div class="card-body">
            <form id="adjustmentForm" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Select Product</label>
                    <select class="form-select" id="adjustProduct" name="product_id" required>
                        <option value="">-- Choose Product --</option>
                        <?php foreach ($productsList as $p): ?>
                            <option value="<?php echo $p['id']; ?>">
                                <?php echo htmlspecialchars($p['name']); ?> (Stock: <?php echo $p['stock']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Action</label>
                    <select class="form-select" id="adjustType" name="type">
                        <option value="add">➕ Add Stock</option>
                        <option value="subtract">➖ Remove Stock</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Quantity</label>
                    <input type="number" class="form-control" id="adjustQty" name="quantity" placeholder="Qty" min="1" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Reason</label>
                    <input type="text" class="form-control" id="adjustReason" name="reason" placeholder="e.g., Purchase, Damaged">
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-check-lg"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Stock Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-archive me-2"></i>Current Stock</span>
            <button class="btn btn-success btn-sm" onclick="printStock()">
                <i class="bi bi-printer me-1"></i>Print Stock Report
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Barcode</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th class="text-center">Stock</th>
                            <th class="text-center">Min Stock</th>
                            <th class="text-end">Cost Price</th>
                            <th class="text-end">Stock Value</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $i = 0;
                        $allProducts->data_seek(0);
                        while ($p = $allProducts->fetch_assoc()): 
                            $i++;
                            $stockValue = $p['cost_price'] * $p['stock'];
                            $status = 'ok';
                            if ($p['stock'] == 0) $status = 'out';
                            elseif ($p['stock'] <= $p['min_stock']) $status = 'low';
                        ?>
                        <tr>
                            <td><?php echo $i; ?></td>
                            <td><code><?php echo $p['barcode']; ?></code></td>
                            <td><strong><?php echo htmlspecialchars($p['name']); ?></strong></td>
                            <td><?php echo $p['category_name'] ?? '-'; ?></td>
                            <td class="text-center">
                                <strong class="<?php echo $status === 'out' ? 'text-danger' : ($status === 'low' ? 'text-warning' : ''); ?>">
                                    <?php echo $p['stock']; ?>
                                </strong>
                            </td>
                            <td class="text-center"><?php echo $p['min_stock']; ?></td>
                            <td class="text-end">Rs. <?php echo number_format($p['cost_price']); ?></td>
                            <td class="text-end">Rs. <?php echo number_format($stockValue); ?></td>
                            <td>
                                <?php if ($status === 'out'): ?>
                                    <span class="stock-badge stock-out">Out of Stock</span>
                                <?php elseif ($status === 'low'): ?>
                                    <span class="stock-badge stock-low">Low Stock</span>
                                <?php else: ?>
                                    <span class="stock-badge stock-ok">In Stock</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                    <tfoot class="table-dark">
                        <tr>
                            <td colspan="7" class="text-end"><strong>Total Stock Value:</strong></td>
                            <td class="text-end"><strong>Rs. <?php echo number_format($totalValue); ?></strong></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Stock Movement Log -->
    <div class="card mt-4">
        <div class="card-header">
            <i class="bi bi-clock-history me-2"></i>Recent Stock Movements
        </div>
        <div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Product</th>
                        <th>Type</th>
                        <th class="text-center">Quantity</th>
                        <th>Reason</th>
                        <th>User</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $movements = $conn->query("SELECT sm.*, p.name as product_name, u.full_name 
                        FROM stock_movements sm 
                        LEFT JOIN products p ON sm.product_id = p.id 
                        LEFT JOIN users u ON sm.user_id = u.id 
                        ORDER BY sm.created_at DESC LIMIT 15");
                    
                    if ($movements->num_rows === 0):
                    ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No stock movements yet</td></tr>
                    <?php else: ?>
                        <?php while ($m = $movements->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('d M Y, h:i A', strtotime($m['created_at'])); ?></td>
                            <td><?php echo htmlspecialchars($m['product_name']); ?></td>
                            <td>
                                <?php if (in_array($m['type'], ['in', 'purchase'])): ?>
                                    <span class="badge bg-success"><i class="bi bi-arrow-up"></i> <?php echo ucfirst($m['type']); ?></span>
                                <?php else: ?>
                                    <span class="badge bg-danger"><i class="bi bi-arrow-down"></i> <?php echo ucfirst($m['type']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><?php echo $m['quantity']; ?></td>
                            <td><?php echo htmlspecialchars($m['notes'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($m['full_name'] ?? 'System'); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Print Area -->
<div id="printArea" style="display: none;">
    <div style="text-align:center;border-bottom:2px solid #000;padding-bottom:15px;margin-bottom:20px;">
        <h2 style="margin:0;"><?php echo htmlspecialchars($settings['shop_name'] ?? 'QuickPOS Store'); ?></h2>
        <p style="margin:5px 0;"><?php echo htmlspecialchars($settings['shop_address'] ?? ''); ?></p>
    </div>
    <h3 style="text-align:center;">Stock Inventory Report</h3>
    <p style="text-align:center;color:#666;">Generated: <span id="printDate"></span></p>
    
    <div style="display:flex;justify-content:space-around;margin:20px 0;padding:15px;background:#f5f5f5;border-radius:8px;">
        <div><strong>Total Products:</strong> <?php echo $totalProducts; ?></div>
        <div><strong>Stock Value:</strong> Rs. <?php echo number_format($totalValue); ?></div>
        <div><strong>Low Stock:</strong> <?php echo $lowStockCount; ?></div>
        <div><strong>Out of Stock:</strong> <?php echo $outOfStockCount; ?></div>
    </div>
    
    <table border="1" cellpadding="8" cellspacing="0" width="100%">
        <thead style="background:#333;color:#fff;">
            <tr>
                <th>#</th>
                <th>Barcode</th>
                <th>Product</th>
                <th>Category</th>
                <th align="center">Stock</th>
                <th align="right">Cost</th>
                <th align="right">Value</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $i = 0;
            $allProducts->data_seek(0);
            while ($p = $allProducts->fetch_assoc()): 
                $i++;
                $stockValue = $p['cost_price'] * $p['stock'];
                $status = 'OK';
                $statusColor = '';
                if ($p['stock'] == 0) { $status = 'OUT'; $statusColor = 'color:red;font-weight:bold;'; }
                elseif ($p['stock'] <= $p['min_stock']) { $status = 'LOW'; $statusColor = 'color:orange;font-weight:bold;'; }
            ?>
            <tr>
                <td><?php echo $i; ?></td>
                <td><?php echo $p['barcode']; ?></td>
                <td><?php echo htmlspecialchars($p['name']); ?></td>
                <td><?php echo $p['category_name'] ?? '-'; ?></td>
                <td align="center"><?php echo $p['stock']; ?></td>
                <td align="right">Rs. <?php echo number_format($p['cost_price']); ?></td>
                <td align="right">Rs. <?php echo number_format($stockValue); ?></td>
                <td style="<?php echo $statusColor; ?>"><?php echo $status; ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
        <tfoot style="background:#eee;font-weight:bold;">
            <tr>
                <td colspan="6" align="right">Total Stock Value:</td>
                <td align="right">Rs. <?php echo number_format($totalValue); ?></td>
                <td></td>
            </tr>
        </tfoot>
    </table>
    <p style="text-align:center;margin-top:30px;color:#666;">
        <?php echo htmlspecialchars($settings['receipt_footer'] ?? 'Thank you for your business!'); ?>
    </p>
</div>

<?php
$extraScripts = <<<'SCRIPT'
<script>
// Stock adjustment form
document.getElementById('adjustmentForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
    
    try {
        const response = await fetch('../ajax/adjust_stock.php', { method: 'POST', body: formData });
        const data = await response.json();
        
        if (data.success) {
            showNotification(data.message, 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showNotification(data.message, 'error');
        }
    } catch (error) {
        showNotification('Error adjusting stock', 'error');
    }
    
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-check-lg"></i>';
});

// Print stock report
function printStock() {
    document.getElementById('printDate').textContent = new Date().toLocaleString();
    
    document.getElementById('printArea').style.display = 'block';
    document.querySelector('.no-print').style.display = 'none';
    
    setTimeout(() => {
        window.print();
        document.getElementById('printArea').style.display = 'none';
        document.querySelector('.no-print').style.display = 'block';
    }, 300);
}
</script>
SCRIPT;

require_once '../includes/footer.php';
?>
