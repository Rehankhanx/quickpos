<?php
/**
 * Products Management Page - FIXED
 * QuickPOS - Point of Sale System
 */

$pageTitle = 'Products';
$currentPage = 'products';
require_once '../includes/header.php';

// Get categories for dropdown
$categories = $conn->query("SELECT * FROM categories WHERE status = 'active' ORDER BY name");
$categoriesList = [];
while ($cat = $categories->fetch_assoc()) {
    $categoriesList[] = $cat;
}

// Get low stock count
$lowStockProducts = getLowStockProducts($conn);
?>

<?php if (!empty($lowStockProducts)): ?>
<div class="alert alert-warning d-flex align-items-center mb-4">
    <i class="bi bi-exclamation-triangle me-2"></i>
    <strong><?php echo count($lowStockProducts); ?></strong>&nbsp;product(s) are running low on stock!
    <a href="inventory.php" class="ms-auto btn btn-sm btn-warning">View Inventory</a>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <span><i class="bi bi-box-seam me-2"></i>All Products</span>
            <input type="text" id="productSearch" class="form-control form-control-sm" 
                   placeholder="Search products..." style="width: 250px;">
        </div>
        <button class="btn btn-primary btn-sm" onclick="openProductModal()">
            <i class="bi bi-plus-circle me-1"></i>Add Product
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th width="50">#</th>
                        <th>Barcode</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th class="text-end">Cost</th>
                        <th class="text-end">Price</th>
                        <th class="text-center">Stock</th>
                        <th>Status</th>
                        <th width="120">Actions</th>
                    </tr>
                </thead>
                <tbody id="productsTable">
                    <tr>
                        <td colspan="9" class="text-center py-4">
                            <div class="spinner-border text-primary" role="status"></div>
                            <p class="mt-2 mb-0">Loading products...</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Product Modal -->
<div class="modal fade" id="productModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="productModalTitle">Add Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="productForm">
                <div class="modal-body">
                    <input type="hidden" id="productId" name="id">
                    
                    <div class="mb-3">
                        <label class="form-label">Barcode <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="productBarcode" name="barcode" required>
                            <button type="button" class="btn btn-outline-secondary" onclick="generateBarcode()">
                                <i class="bi bi-upc-scan"></i> Generate
                            </button>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Product Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="productName" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Category <span class="text-danger">*</span></label>
                        <select class="form-select" id="productCategory" name="category_id" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categoriesList as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Cost Price (PKR) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rs.</span>
                                <input type="number" class="form-control" id="productCostPrice" name="cost_price" 
                                       step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Sale Price (PKR) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rs.</span>
                                <input type="number" class="form-control" id="productSalePrice" name="sale_price" 
                                       step="0.01" min="0" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Stock Quantity <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="productStock" name="stock" min="0" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Min Stock Alert</label>
                            <input type="number" class="form-control" id="productMinStock" name="min_stock" min="0" value="10">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" id="productDescription" name="description" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>Save Product
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extraScripts = <<<'SCRIPT'
<script>
const productModal = new bootstrap.Modal(document.getElementById('productModal'));

// Load products on page load - THIS IS THE FIX!
document.addEventListener('DOMContentLoaded', function() {
    console.log('Page loaded, fetching products...');
    loadProducts();
});

// Search products with debounce
let searchTimeout;
document.getElementById('productSearch').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => loadProducts(this.value), 300);
});

// Load products function
async function loadProducts(search = '') {
    const tbody = document.getElementById('productsTable');
    tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4"><div class="spinner-border text-primary"></div><p class="mt-2 mb-0">Loading...</p></td></tr>';
    
    try {
        const response = await fetch('../ajax/get_products.php?search=' + encodeURIComponent(search));
        const text = await response.text();
        console.log('Products response:', text);
        
        let data;
        try {
            data = JSON.parse(text);
        } catch(e) {
            console.error('JSON parse error:', e);
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-danger">Error parsing response</td></tr>';
            return;
        }
        
        if (data.success) {
            renderProducts(data.products);
        } else {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-danger">' + (data.message || 'Error loading products') + '</td></tr>';
        }
    } catch (error) {
        console.error('Fetch error:', error);
        tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-danger">Connection error: ' + error.message + '</td></tr>';
    }
}

// Render products table
function renderProducts(products) {
    const tbody = document.getElementById('productsTable');
    
    if (!products || products.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">No products found. Click "Add Product" to add one.</td></tr>';
        return;
    }
    
    tbody.innerHTML = products.map((p, i) => {
        let statusBadge = '<span class="badge bg-success">In Stock</span>';
        if (p.stock == 0) {
            statusBadge = '<span class="badge bg-danger">Out of Stock</span>';
        } else if (p.stock <= p.min_stock) {
            statusBadge = '<span class="badge bg-warning text-dark">Low Stock</span>';
        }
        
        return `
            <tr>
                <td>${i + 1}</td>
                <td><code>${p.barcode}</code></td>
                <td><strong>${escapeHtml(p.name)}</strong></td>
                <td>${p.category_name || '-'}</td>
                <td class="text-end">Rs. ${parseFloat(p.cost_price).toLocaleString()}</td>
                <td class="text-end fw-bold text-success">Rs. ${parseFloat(p.sale_price).toLocaleString()}</td>
                <td class="text-center">${p.stock}</td>
                <td>${statusBadge}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary me-1" onclick="editProduct(${p.id})"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteProduct(${p.id}, '${escapeHtml(p.name)}')"><i class="bi bi-trash"></i></button>
                </td>
            </tr>
        `;
    }).join('');
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Open product modal
function openProductModal() {
    document.getElementById('productModalTitle').textContent = 'Add Product';
    document.getElementById('productForm').reset();
    document.getElementById('productId').value = '';
    productModal.show();
}

// Generate barcode
function generateBarcode() {
    const barcode = '89' + Math.random().toString().substr(2, 11).padStart(11, '0');
    document.getElementById('productBarcode').value = barcode;
}

// Edit product
async function editProduct(id) {
    try {
        const response = await fetch('../ajax/get_product.php?id=' + id);
        const data = await response.json();
        
        if (data.success) {
            const p = data.product;
            document.getElementById('productModalTitle').textContent = 'Edit Product';
            document.getElementById('productId').value = p.id;
            document.getElementById('productBarcode').value = p.barcode;
            document.getElementById('productName').value = p.name;
            document.getElementById('productCategory').value = p.category_id || '';
            document.getElementById('productCostPrice').value = p.cost_price;
            document.getElementById('productSalePrice').value = p.sale_price;
            document.getElementById('productStock').value = p.stock;
            document.getElementById('productMinStock').value = p.min_stock;
            document.getElementById('productDescription').value = p.description || '';
            productModal.show();
        } else {
            showNotification(data.message || 'Error loading product', 'error');
        }
    } catch (error) {
        showNotification('Error loading product', 'error');
    }
}

// Save product
document.getElementById('productForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';
    
    try {
        const response = await fetch('../ajax/save_product.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification(data.message, 'success');
            productModal.hide();
            loadProducts();
        } else {
            showNotification(data.message, 'error');
        }
    } catch (error) {
        showNotification('Error saving product', 'error');
    } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="bi bi-save me-1"></i>Save Product';
    }
});

// Delete product
async function deleteProduct(id, name) {
    if (!confirm(`Are you sure you want to delete "${name}"?`)) return;
    
    try {
        const response = await fetch('../ajax/delete_product.php?id=' + id, { method: 'DELETE' });
        const data = await response.json();
        
        if (data.success) {
            showNotification(data.message, 'success');
            loadProducts();
        } else {
            showNotification(data.message, 'error');
        }
    } catch (error) {
        showNotification('Error deleting product', 'error');
    }
}
</script>
SCRIPT;

require_once '../includes/footer.php';
?>
