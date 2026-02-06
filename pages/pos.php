<?php
/**
 * POS Terminal - COMPLETELY FIXED VERSION
 * QuickPOS - Point of Sale System
 */

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

// Database connection
$conn = new mysqli('localhost', 'root', '', 'quickpos_db');
$conn->set_charset("utf8mb4");

// Get settings
$settings = [];
$settingsResult = $conn->query("SELECT setting_key, setting_value FROM settings");
if ($settingsResult) {
    while ($row = $settingsResult->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

$shopName = $settings['shop_name'] ?? 'QuickPOS Store';
$shopAddress = $settings['shop_address'] ?? '';
$shopPhone = $settings['shop_phone'] ?? '';

// Get categories
$categories = $conn->query("SELECT * FROM categories WHERE status = 'active' ORDER BY name");

// Get customers
$customers = $conn->query("SELECT id, name, phone, dues FROM customers WHERE status = 'active' ORDER BY name");

// Generate invoice number
$today = date('Ymd');
$result = $conn->query("SELECT COUNT(*) as cnt FROM sales WHERE DATE(created_at) = CURDATE()");
$count = $result ? $result->fetch_assoc()['cnt'] + 1 : 1;
$invoiceNumber = 'INV-' . $today . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

$currentUser = [
    'id' => $_SESSION['user_id'],
    'full_name' => $_SESSION['full_name'] ?? 'User',
    'role' => $_SESSION['role'] ?? 'cashier'
];

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Terminal - <?php echo htmlspecialchars($shopName); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { background: #1a1a2e; font-family: 'Segoe UI', sans-serif; margin: 0; overflow: hidden; }
        
        .pos-wrapper { display: flex; height: 100vh; }
        
        /* Sidebar */
        .pos-sidebar { width: 70px; background: #16213e; display: flex; flex-direction: column; align-items: center; padding: 15px 0; }
        .pos-sidebar a { color: #8892b0; padding: 15px; text-decoration: none; font-size: 22px; border-radius: 10px; margin: 5px; transition: all 0.3s; }
        .pos-sidebar a:hover, .pos-sidebar a.active { color: #64ffda; background: rgba(100,255,218,0.1); }
        
        /* Main Area */
        .pos-main { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
        
        /* Top Bar */
        .pos-topbar { background: #16213e; padding: 15px 25px; display: flex; justify-content: space-between; align-items: center; }
        .pos-topbar h4 { color: #fff; margin: 0; }
        .pos-topbar .info { color: #8892b0; }
        
        /* Content */
        .pos-content { flex: 1; display: flex; padding: 20px; gap: 20px; overflow: hidden; }
        
        /* Products Panel */
        .products-panel { flex: 1; background: #16213e; border-radius: 20px; display: flex; flex-direction: column; overflow: hidden; }
        
        /* Barcode Input */
        .barcode-section { background: linear-gradient(135deg, #667eea, #764ba2); padding: 20px; margin: 15px; border-radius: 15px; }
        .barcode-section label { color: #fff; font-weight: 600; display: block; margin-bottom: 10px; }
        .barcode-input { width: 100%; padding: 15px 20px; font-size: 20px; border: none; border-radius: 10px; text-align: center; font-weight: 600; letter-spacing: 2px; }
        .barcode-input:focus { outline: none; box-shadow: 0 0 0 4px rgba(255,255,255,0.3); }
        
        /* Categories */
        .category-section { display: flex; gap: 10px; padding: 0 15px 15px; flex-wrap: wrap; }
        .cat-btn { padding: 8px 16px; border: none; border-radius: 20px; background: #0f3460; color: #8892b0; cursor: pointer; font-size: 13px; transition: all 0.3s; }
        .cat-btn.active, .cat-btn:hover { background: #64ffda; color: #0a192f; }
        
        /* Products Grid */
        .products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 12px; padding: 15px; overflow-y: auto; flex: 1; }
        .product-item { background: #0f3460; border-radius: 12px; padding: 15px 10px; text-align: center; cursor: pointer; transition: all 0.3s; border: 2px solid transparent; }
        .product-item:hover { border-color: #64ffda; transform: translateY(-3px); }
        .product-item.out-of-stock { opacity: 0.4; pointer-events: none; }
        .product-item .icon { font-size: 28px; margin-bottom: 8px; }
        .product-item h6 { color: #fff; font-size: 12px; margin: 0 0 5px; line-height: 1.3; }
        .product-item .price { color: #64ffda; font-size: 16px; font-weight: 700; }
        .product-item .stock { color: #8892b0; font-size: 11px; margin-top: 4px; }
        .product-item .stock.low { color: #ffd93d; }
        
        /* Cart Panel */
        .cart-panel { width: 400px; background: #16213e; border-radius: 20px; display: flex; flex-direction: column; overflow: hidden; }
        
        .cart-header { background: #0f3460; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; }
        .cart-header h5 { color: #fff; margin: 0; font-size: 16px; }
        .cart-header .invoice-num { color: #64ffda; font-weight: 600; font-size: 14px; }
        
        /* Customer Select */
        .customer-section { padding: 15px; border-bottom: 1px solid #0f3460; }
        .customer-section select { width: 100%; padding: 10px; border-radius: 8px; border: 2px solid #0f3460; background: #1a1a2e; color: #fff; }
        
        /* Cart Items */
        .cart-items { flex: 1; overflow-y: auto; padding: 15px; }
        .cart-item { display: flex; align-items: center; background: #0f3460; border-radius: 10px; padding: 10px; margin-bottom: 10px; gap: 10px; }
        .cart-item-info { flex: 1; }
        .cart-item-info h6 { color: #fff; margin: 0; font-size: 13px; }
        .cart-item-info small { color: #8892b0; }
        .cart-item-qty { display: flex; align-items: center; gap: 8px; }
        .qty-btn { width: 28px; height: 28px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; font-size: 14px; display: flex; align-items: center; justify-content: center; }
        .qty-btn.minus { background: #ff6b6b; color: #fff; }
        .qty-btn.plus { background: #51cf66; color: #fff; }
        .cart-item-total { color: #64ffda; font-weight: 700; min-width: 70px; text-align: right; font-size: 14px; }
        .cart-item .remove-btn { color: #ff6b6b; cursor: pointer; font-size: 18px; margin-left: 5px; }
        
        /* Cart Footer */
        .cart-footer { background: #0f3460; padding: 20px; }
        .summary-row { display: flex; justify-content: space-between; color: #8892b0; padding: 5px 0; font-size: 14px; }
        .summary-row.total { color: #fff; font-size: 22px; font-weight: 700; border-top: 2px solid #1a1a2e; padding-top: 15px; margin-top: 10px; }
        .summary-row.total span:last-child { color: #64ffda; }
        .summary-row.dues { color: #ff6b6b; }
        
        .payment-row { display: flex; gap: 10px; margin: 15px 0; }
        .payment-row input, .payment-row select { flex: 1; padding: 12px; border-radius: 8px; border: 2px solid #1a1a2e; background: #1a1a2e; color: #fff; font-size: 14px; }
        .payment-row input:focus, .payment-row select:focus { outline: none; border-color: #64ffda; }
        
        .action-row { display: flex; gap: 10px; margin-bottom: 15px; }
        .action-row button { flex: 1; padding: 12px; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; font-size: 14px; }
        .btn-hold { background: #ffd93d; color: #000; }
        .btn-clear { background: #ff6b6b; color: #fff; }
        
        .checkout-btn { width: 100%; padding: 16px; background: linear-gradient(135deg, #51cf66, #37b24d); color: #fff; border: none; border-radius: 10px; font-size: 18px; font-weight: 700; cursor: pointer; transition: all 0.3s; }
        .checkout-btn:hover:not(:disabled) { transform: scale(1.02); box-shadow: 0 8px 25px rgba(81,207,102,0.4); }
        .checkout-btn:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }
        
        /* Empty Cart */
        .empty-cart { text-align: center; padding: 40px 20px; color: #8892b0; }
        .empty-cart i { font-size: 50px; margin-bottom: 15px; opacity: 0.5; }
        
        /* Toast Notification */
        .toast-notification { position: fixed; top: 20px; right: 20px; padding: 15px 25px; border-radius: 10px; color: #fff; font-weight: 600; z-index: 9999; transform: translateX(400px); transition: transform 0.3s ease; }
        .toast-notification.show { transform: translateX(0); }
        .toast-notification.success { background: #51cf66; }
        .toast-notification.error { background: #ff6b6b; }
        .toast-notification.info { background: #339af0; }
        
        /* Receipt Modal */
        .modal-content { background: #16213e; border: none; border-radius: 20px; }
        .modal-header { border-bottom: 1px solid #0f3460; }
        .modal-header .modal-title { color: #fff; }
        .modal-header .btn-close { filter: invert(1); }
        .modal-body { padding: 0; }
        .modal-footer { border-top: 1px solid #0f3460; }
        
        /* Thermal Receipt */
        .thermal-receipt { width: 80mm; max-width: 100%; margin: 0 auto; background: #fff; color: #000; padding: 15px; font-family: 'Courier New', monospace; font-size: 12px; }
        .thermal-receipt .header { text-align: center; border-bottom: 2px dashed #000; padding-bottom: 10px; margin-bottom: 10px; }
        .thermal-receipt .header h3 { margin: 5px 0; font-size: 18px; }
        .thermal-receipt .header p { margin: 2px 0; font-size: 11px; }
        .thermal-receipt .shop-logo { font-size: 40px; }
        .thermal-receipt .info-section { margin: 10px 0; padding: 10px 0; border-bottom: 1px dashed #000; }
        .thermal-receipt .info-row { display: flex; justify-content: space-between; margin: 3px 0; }
        .thermal-receipt .items-section { border-bottom: 1px dashed #000; padding-bottom: 10px; margin-bottom: 10px; }
        .thermal-receipt .item-row { margin: 5px 0; }
        .thermal-receipt .item-row .name { font-weight: bold; }
        .thermal-receipt .item-row .details { display: flex; justify-content: space-between; padding-left: 10px; }
        .thermal-receipt .totals-section { margin: 10px 0; }
        .thermal-receipt .total-row { display: flex; justify-content: space-between; padding: 3px 0; }
        .thermal-receipt .total-row.grand { font-size: 16px; font-weight: bold; border-top: 2px dashed #000; padding-top: 10px; margin-top: 10px; }
        .thermal-receipt .footer { text-align: center; margin-top: 15px; padding-top: 10px; border-top: 1px dashed #000; }
        .thermal-receipt .footer p { margin: 3px 0; }
        
        /* Print Styles */
        @media print {
            body * { visibility: hidden; }
            .thermal-receipt, .thermal-receipt * { visibility: visible; }
            .thermal-receipt { position: fixed; left: 50%; top: 0; transform: translateX(-50%); width: 80mm; box-shadow: none; }
        }
    </style>
</head>
<body>
    <!-- Toast Notification -->
    <div id="toast" class="toast-notification"></div>
    
    <div class="pos-wrapper">
        <!-- Sidebar -->
        <div class="pos-sidebar">
            <a href="dashboard.php" title="Dashboard"><i class="bi bi-speedometer2"></i></a>
            <a href="pos.php" class="active" title="POS"><i class="bi bi-upc-scan"></i></a>
            <a href="products.php" title="Products"><i class="bi bi-box-seam"></i></a>
            <a href="customers.php" title="Customers"><i class="bi bi-people"></i></a>
            <a href="sales.php" title="Sales"><i class="bi bi-receipt"></i></a>
            <a href="reports.php" title="Reports"><i class="bi bi-graph-up"></i></a>
            <div style="flex:1"></div>
            <a href="#" onclick="logout()" title="Logout"><i class="bi bi-box-arrow-left"></i></a>
        </div>
        
        <!-- Main Area -->
        <div class="pos-main">
            <!-- Top Bar -->
            <div class="pos-topbar">
                <h4><i class="bi bi-upc-scan me-2"></i><?php echo htmlspecialchars($shopName); ?></h4>
                <div class="info">
                    <span id="clock"></span>
                    <span class="ms-3"><i class="bi bi-person-circle me-1"></i><?php echo htmlspecialchars($currentUser['full_name']); ?></span>
                </div>
            </div>
            
            <!-- Content -->
            <div class="pos-content">
                <!-- Products Panel -->
                <div class="products-panel">
                    <!-- Barcode Input -->
                    <div class="barcode-section">
                        <label><i class="bi bi-upc-scan me-2"></i>Scan Barcode or Enter Code</label>
                        <input type="text" id="barcodeInput" class="barcode-input" placeholder="Scan here..." autofocus>
                    </div>
                    
                    <!-- Categories -->
                    <div class="category-section">
                        <button class="cat-btn active" data-id="all">All</button>
                        <?php if ($categories): while ($cat = $categories->fetch_assoc()): ?>
                            <button class="cat-btn" data-id="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></button>
                        <?php endwhile; endif; ?>
                    </div>
                    
                    <!-- Products Grid -->
                    <div class="products-grid" id="productsGrid">
                        <div style="grid-column:1/-1;text-align:center;padding:40px;color:#8892b0;">
                            <div class="spinner-border text-light" role="status"></div>
                            <p class="mt-2">Loading products...</p>
                        </div>
                    </div>
                </div>
                
                <!-- Cart Panel -->
                <div class="cart-panel">
                    <!-- Cart Header -->
                    <div class="cart-header">
                        <h5><i class="bi bi-cart3 me-2"></i>Current Sale</h5>
                        <span class="invoice-num" id="invoiceNum"><?php echo $invoiceNumber; ?></span>
                    </div>
                    
                    <!-- Customer Select -->
                    <div class="customer-section">
                        <select id="customerSelect">
                            <option value="">Walk-in Customer</option>
                            <?php if ($customers): while ($c = $customers->fetch_assoc()): ?>
                                <option value="<?php echo $c['id']; ?>" data-dues="<?php echo $c['dues']; ?>">
                                    <?php echo htmlspecialchars($c['name']); ?> (<?php echo $c['phone']; ?>)
                                    <?php if ($c['dues'] > 0): ?> - Dues: Rs.<?php echo number_format($c['dues']); ?><?php endif; ?>
                                </option>
                            <?php endwhile; endif; ?>
                        </select>
                    </div>
                    
                    <!-- Cart Items -->
                    <div class="cart-items" id="cartItems">
                        <div class="empty-cart">
                            <i class="bi bi-cart-x"></i>
                            <p>Cart is empty</p>
                            <small>Scan barcode or click product</small>
                        </div>
                    </div>
                    
                    <!-- Cart Footer -->
                    <div class="cart-footer">
                        <div class="summary-row">
                            <span>Subtotal:</span>
                            <span id="subtotal">Rs. 0</span>
                        </div>
                        <div class="summary-row">
                            <span>Discount:</span>
                            <span id="discountDisplay">Rs. 0</span>
                        </div>
                        <div class="summary-row total">
                            <span>Total:</span>
                            <span id="grandTotal">Rs. 0</span>
                        </div>
                        <div class="summary-row dues" id="duesRow" style="display:none;">
                            <span>Dues (Balance):</span>
                            <span id="duesDisplay">Rs. 0</span>
                        </div>
                        
                        <div class="payment-row">
                            <input type="number" id="discountInput" placeholder="Discount (Rs.)" min="0">
                            <select id="paymentMethod">
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                                <option value="easypaisa">Easypaisa</option>
                                <option value="jazzcash">JazzCash</option>
                            </select>
                        </div>
                        
                        <div class="payment-row">
                            <input type="number" id="paidAmount" placeholder="Amount Received (Rs.)" min="0">
                            <div style="flex:1;background:#1a1a2e;border-radius:8px;padding:10px;text-align:center;">
                                <small style="color:#8892b0;">Change</small><br>
                                <strong id="changeDisplay" style="color:#64ffda;font-size:16px;">Rs. 0</strong>
                            </div>
                        </div>
                        
                        <div class="action-row">
                            <button class="btn-hold" onclick="holdSale()"><i class="bi bi-pause-circle me-1"></i>Hold</button>
                            <button class="btn-clear" onclick="clearCart()"><i class="bi bi-trash me-1"></i>Clear</button>
                        </div>
                        
                        <button class="checkout-btn" id="checkoutBtn" onclick="completeSale()" disabled>
                            <i class="bi bi-check-circle me-2"></i>Complete Sale (F12)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Receipt Modal -->
    <div class="modal fade" id="receiptModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-check-circle text-success me-2"></i>Sale Complete!</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="receiptBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="printReceipt()"><i class="bi bi-printer me-1"></i>Print Receipt</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Constants
        const SHOP_NAME = '<?php echo addslashes($shopName); ?>';
        const SHOP_ADDRESS = '<?php echo addslashes($shopAddress); ?>';
        const SHOP_PHONE = '<?php echo addslashes($shopPhone); ?>';
        
        // State
        let cart = [];
        let products = [];
        let currentInvoice = '<?php echo $invoiceNumber; ?>';
        let receiptModal;
        
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            console.log('POS Loaded');
            receiptModal = new bootstrap.Modal(document.getElementById('receiptModal'));
            loadProducts();
            updateClock();
            setInterval(updateClock, 1000);
            setupEventListeners();
        });
        
        // Clock
        function updateClock() {
            document.getElementById('clock').textContent = new Date().toLocaleString('en-PK');
        }
        
        // Event Listeners
        function setupEventListeners() {
            // Barcode input
            document.getElementById('barcodeInput').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    scanBarcode(this.value.trim());
                    this.value = '';
                }
            });
            
            // Category buttons
            document.querySelectorAll('.cat-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    loadProducts(this.dataset.id);
                });
            });
            
            // Discount input
            document.getElementById('discountInput').addEventListener('input', updateTotals);
            
            // Paid amount
            document.getElementById('paidAmount').addEventListener('input', updateTotals);
            
            // F12 shortcut
            document.addEventListener('keydown', function(e) {
                if (e.key === 'F12') {
                    e.preventDefault();
                    if (!document.getElementById('checkoutBtn').disabled) {
                        completeSale();
                    }
                }
            });
        }
        
        // Load Products
        async function loadProducts(categoryId = 'all') {
            const grid = document.getElementById('productsGrid');
            grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:40px;color:#8892b0;"><div class="spinner-border text-light"></div><p class="mt-2">Loading...</p></div>';
            
            try {
                let url = '../ajax/get_pos_products.php';
                if (categoryId && categoryId !== 'all') {
                    url += '?category=' + categoryId;
                }
                
                console.log('Loading products from:', url);
                const response = await fetch(url);
                const text = await response.text();
                console.log('Response:', text);
                
                const data = JSON.parse(text);
                
                if (data.success) {
                    products = data.products;
                    renderProducts();
                } else {
                    grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:40px;color:#ff6b6b;">' + (data.message || 'Error loading products') + '</div>';
                }
            } catch (error) {
                console.error('Error:', error);
                grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:40px;color:#ff6b6b;">Error loading products: ' + error.message + '</div>';
            }
        }
        
        // Render Products
        function renderProducts() {
            const grid = document.getElementById('productsGrid');
            
            if (products.length === 0) {
                grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:40px;color:#8892b0;">No products found</div>';
                return;
            }
            
            grid.innerHTML = products.map(p => {
                const outOfStock = p.stock <= 0 ? 'out-of-stock' : '';
                const lowStock = p.stock <= p.min_stock && p.stock > 0 ? 'low' : '';
                return `
                    <div class="product-item ${outOfStock}" onclick="addToCart(${p.id})">
                        <div class="icon">📦</div>
                        <h6>${escapeHtml(p.name)}</h6>
                        <div class="price">Rs. ${parseInt(p.sale_price).toLocaleString()}</div>
                        <div class="stock ${lowStock}">Stock: ${p.stock}</div>
                    </div>
                `;
            }).join('');
        }
        
        // Escape HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Scan Barcode
        async function scanBarcode(barcode) {
            if (!barcode) return;
            
            try {
                const response = await fetch('../ajax/get_product_by_barcode.php?barcode=' + encodeURIComponent(barcode));
                const data = await response.json();
                
                if (data.success) {
                    addToCartProduct(data.product);
                } else {
                    showToast(data.message || 'Product not found', 'error');
                }
            } catch (error) {
                showToast('Error scanning barcode', 'error');
            }
            
            document.getElementById('barcodeInput').focus();
        }
        
        // Add to Cart
        function addToCart(productId) {
            const product = products.find(p => p.id == productId);
            if (product) {
                addToCartProduct(product);
            }
        }
        
        function addToCartProduct(product) {
            if (product.stock <= 0) {
                showToast('Out of stock!', 'error');
                return;
            }
            
            const existing = cart.find(item => item.id == product.id);
            
            if (existing) {
                if (existing.qty >= product.stock) {
                    showToast('Not enough stock!', 'error');
                    return;
                }
                existing.qty++;
            } else {
                cart.push({
                    id: product.id,
                    name: product.name,
                    barcode: product.barcode || '',
                    price: parseFloat(product.sale_price),
                    cost: parseFloat(product.cost_price || 0),
                    qty: 1,
                    stock: parseInt(product.stock)
                });
            }
            
            renderCart();
            showToast('Added: ' + product.name, 'success');
        }
        
        // Render Cart
        function renderCart() {
            const container = document.getElementById('cartItems');
            
            if (cart.length === 0) {
                container.innerHTML = '<div class="empty-cart"><i class="bi bi-cart-x"></i><p>Cart is empty</p><small>Scan barcode or click product</small></div>';
                document.getElementById('checkoutBtn').disabled = true;
                updateTotals();
                return;
            }
            
            container.innerHTML = cart.map((item, i) => `
                <div class="cart-item">
                    <div class="cart-item-info">
                        <h6>${escapeHtml(item.name)}</h6>
                        <small>Rs. ${item.price.toLocaleString()} × ${item.qty}</small>
                    </div>
                    <div class="cart-item-qty">
                        <button class="qty-btn minus" onclick="updateQty(${i}, -1)">−</button>
                        <span style="color:#fff;min-width:25px;text-align:center;">${item.qty}</span>
                        <button class="qty-btn plus" onclick="updateQty(${i}, 1)">+</button>
                    </div>
                    <div class="cart-item-total">Rs. ${(item.price * item.qty).toLocaleString()}</div>
                    <i class="bi bi-x-circle remove-btn" onclick="removeItem(${i})"></i>
                </div>
            `).join('');
            
            document.getElementById('checkoutBtn').disabled = false;
            updateTotals();
        }
        
        // Update Quantity
        function updateQty(index, delta) {
            const item = cart[index];
            const newQty = item.qty + delta;
            
            if (newQty < 1) {
                removeItem(index);
                return;
            }
            
            if (newQty > item.stock) {
                showToast('Not enough stock!', 'error');
                return;
            }
            
            item.qty = newQty;
            renderCart();
        }
        
        // Remove Item
        function removeItem(index) {
            cart.splice(index, 1);
            renderCart();
        }
        
        // Clear Cart
        function clearCart() {
            if (cart.length && !confirm('Clear cart?')) return;
            cart = [];
            document.getElementById('discountInput').value = '';
            document.getElementById('paidAmount').value = '';
            renderCart();
        }
        
        // Update Totals
        function updateTotals() {
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.qty), 0);
            const discount = parseFloat(document.getElementById('discountInput').value) || 0;
            const total = Math.max(0, subtotal - discount);
            const paid = parseFloat(document.getElementById('paidAmount').value) || 0;
            const change = Math.max(0, paid - total);
            const dues = Math.max(0, total - paid);
            
            document.getElementById('subtotal').textContent = 'Rs. ' + subtotal.toLocaleString();
            document.getElementById('discountDisplay').textContent = 'Rs. ' + discount.toLocaleString();
            document.getElementById('grandTotal').textContent = 'Rs. ' + total.toLocaleString();
            document.getElementById('changeDisplay').textContent = 'Rs. ' + change.toLocaleString();
            
            // Show dues row if partial payment
            const duesRow = document.getElementById('duesRow');
            if (paid > 0 && paid < total) {
                duesRow.style.display = 'flex';
                document.getElementById('duesDisplay').textContent = 'Rs. ' + dues.toLocaleString();
            } else {
                duesRow.style.display = 'none';
            }
        }
        
        // Complete Sale
        async function completeSale() {
            if (cart.length === 0) {
                showToast('Cart is empty!', 'error');
                return;
            }
            
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.qty), 0);
            const discount = parseFloat(document.getElementById('discountInput').value) || 0;
            const total = Math.max(0, subtotal - discount);
            const paid = parseFloat(document.getElementById('paidAmount').value) || 0;
            const change = Math.max(0, paid - total);
            const dues = Math.max(0, total - paid);
            const customerId = document.getElementById('customerSelect').value || null;
            const paymentMethod = document.getElementById('paymentMethod').value;
            
            // Validate
            if (dues > 0 && !customerId) {
                showToast('Please select a customer for credit sale!', 'error');
                return;
            }
            
            const saleData = {
                invoice_number: currentInvoice,
                customer_id: customerId,
                items: cart,
                subtotal: subtotal,
                discount_amount: discount,
                tax_amount: 0,
                total: total,
                paid_amount: paid || total,
                change_amount: change,
                dues_amount: dues,
                payment_method: paymentMethod,
                payment_status: dues > 0 ? 'partial' : 'paid'
            };
            
            console.log('Sale Data:', saleData);
            
            const btn = document.getElementById('checkoutBtn');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
            
            try {
                const response = await fetch('../ajax/save_sale.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(saleData)
                });
                
                const text = await response.text();
                console.log('Sale Response:', text);
                
                let data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    throw new Error('Invalid response: ' + text.substring(0, 100));
                }
                
                if (data.success) {
                    showToast('Sale completed!', 'success');
                    showReceipt(saleData, data.sale);
                    
                    // Reset
                    cart = [];
                    currentInvoice = data.next_invoice || generateInvoice();
                    document.getElementById('invoiceNum').textContent = currentInvoice;
                    document.getElementById('discountInput').value = '';
                    document.getElementById('paidAmount').value = '';
                    document.getElementById('customerSelect').value = '';
                    renderCart();
                    loadProducts();
                } else {
                    showToast(data.message || 'Sale failed!', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('Error: ' + error.message, 'error');
            }
            
            btn.disabled = cart.length === 0;
            btn.innerHTML = '<i class="bi bi-check-circle me-2"></i>Complete Sale (F12)';
        }
        
        // Generate Invoice Number
        function generateInvoice() {
            const today = new Date();
            const dateStr = today.getFullYear() + 
                String(today.getMonth() + 1).padStart(2, '0') + 
                String(today.getDate()).padStart(2, '0');
            const rand = Math.floor(Math.random() * 9000) + 1000;
            return 'INV-' + dateStr + '-' + rand;
        }
        
        // Show Receipt
        function showReceipt(saleData, saleResult) {
            const now = new Date();
            const receipt = `
                <div class="thermal-receipt" id="thermalReceipt">
                    <div class="header">
                        <div class="shop-logo">🛒</div>
                        <h3>${SHOP_NAME}</h3>
                        <p>${SHOP_ADDRESS}</p>
                        <p>Tel: ${SHOP_PHONE}</p>
                    </div>
                    
                    <div class="info-section">
                        <div class="info-row"><span>Invoice:</span><span>${saleResult.invoice_number}</span></div>
                        <div class="info-row"><span>Date:</span><span>${now.toLocaleDateString('en-PK')}</span></div>
                        <div class="info-row"><span>Time:</span><span>${now.toLocaleTimeString('en-PK')}</span></div>
                    </div>
                    
                    <div class="items-section">
                        ${saleData.items.map(item => `
                            <div class="item-row">
                                <div class="name">${escapeHtml(item.name)}</div>
                                <div class="details">
                                    <span>${item.qty} × Rs.${item.price.toLocaleString()}</span>
                                    <span>Rs.${(item.qty * item.price).toLocaleString()}</span>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                    
                    <div class="totals-section">
                        <div class="total-row"><span>Subtotal:</span><span>Rs.${saleData.subtotal.toLocaleString()}</span></div>
                        <div class="total-row"><span>Discount:</span><span>Rs.${saleData.discount_amount.toLocaleString()}</span></div>
                        <div class="total-row grand"><span>TOTAL:</span><span>Rs.${saleData.total.toLocaleString()}</span></div>
                        <div class="total-row"><span>Paid:</span><span>Rs.${saleData.paid_amount.toLocaleString()}</span></div>
                        ${saleData.change_amount > 0 ? `<div class="total-row"><span>Change:</span><span>Rs.${saleData.change_amount.toLocaleString()}</span></div>` : ''}
                        ${saleData.dues_amount > 0 ? `<div class="total-row" style="color:red;font-weight:bold;"><span>DUES:</span><span>Rs.${saleData.dues_amount.toLocaleString()}</span></div>` : ''}
                    </div>
                    
                    <div class="footer">
                        <p><strong>Thank You!</strong></p>
                        <p>Please visit again</p>
                        <p style="font-size:10px;margin-top:10px;">Powered by Rehan Alam</p>
                    </div>
                </div>
            `;
            
            document.getElementById('receiptBody').innerHTML = receipt;
            receiptModal.show();
        }
        
        // Print Receipt
        function printReceipt() {
            const content = document.getElementById('thermalReceipt').outerHTML;
            const printWindow = window.open('', '_blank', 'width=350,height=600');
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Receipt</title>
                    <style>
                        body { margin: 0; padding: 0; font-family: 'Courier New', monospace; }
                        .thermal-receipt { width: 80mm; padding: 10px; font-size: 12px; }
                        .header { text-align: center; border-bottom: 2px dashed #000; padding-bottom: 10px; margin-bottom: 10px; }
                        .header h3 { margin: 5px 0; font-size: 18px; }
                        .header p { margin: 2px 0; font-size: 11px; }
                        .shop-logo { font-size: 40px; }
                        .info-section { margin: 10px 0; padding: 10px 0; border-bottom: 1px dashed #000; }
                        .info-row { display: flex; justify-content: space-between; margin: 3px 0; }
                        .items-section { border-bottom: 1px dashed #000; padding-bottom: 10px; margin-bottom: 10px; }
                        .item-row { margin: 5px 0; }
                        .item-row .name { font-weight: bold; }
                        .item-row .details { display: flex; justify-content: space-between; padding-left: 10px; }
                        .totals-section { margin: 10px 0; }
                        .total-row { display: flex; justify-content: space-between; padding: 3px 0; }
                        .total-row.grand { font-size: 16px; font-weight: bold; border-top: 2px dashed #000; padding-top: 10px; margin-top: 10px; }
                        .footer { text-align: center; margin-top: 15px; padding-top: 10px; border-top: 1px dashed #000; }
                        .footer p { margin: 3px 0; }
                        @media print { @page { margin: 0; size: 80mm auto; } }
                    </style>
                </head>
                <body>${content}</body>
                </html>
            `);
            printWindow.document.close();
            printWindow.onload = function() {
                printWindow.print();
                printWindow.close();
            };
        }
        
        // Hold Sale
        function holdSale() {
            showToast('Hold feature coming soon!', 'info');
        }
        
        // Toast Notification
        function showToast(message, type = 'info') {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = 'toast-notification ' + type + ' show';
            setTimeout(() => toast.classList.remove('show'), 3000);
        }
        
        // Logout
        async function logout() {
            if (confirm('Logout?')) {
                await fetch('../ajax/logout.php');
                window.location.href = '../index.php';
            }
        }
    </script>
</body>
</html>
