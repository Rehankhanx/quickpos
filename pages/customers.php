<?php
/**
 * Customer Management Page with Print
 * QuickPOS - Point of Sale System
 */

$pageTitle = 'Customers';
$currentPage = 'customers';
require_once '../includes/header.php';
?>

<style>
    @media print {
        body * { visibility: hidden; }
        #printArea, #printArea * { visibility: visible; }
        #printArea { position: absolute; left: 0; top: 0; width: 100%; }
        .no-print { display: none !important; }
    }
    .customer-stat { 
        background: linear-gradient(135deg, #667eea, #764ba2); 
        color: white; 
        padding: 20px; 
        border-radius: 12px; 
        text-align: center;
    }
    .customer-stat.green { background: linear-gradient(135deg, #10b981, #059669); }
    .customer-stat.red { background: linear-gradient(135deg, #ef4444, #dc2626); }
    .customer-stat h3 { margin: 0; font-size: 28px; }
    .customer-stat p { margin: 5px 0 0; opacity: 0.9; }
</style>

<div class="no-print">
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="customer-stat">
                <?php
                $totalCustomers = $conn->query("SELECT COUNT(*) as count FROM customers WHERE status = 'active'")->fetch_assoc()['count'] ?? 0;
                ?>
                <h3><?php echo $totalCustomers; ?></h3>
                <p><i class="bi bi-people me-1"></i>Total Customers</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="customer-stat red">
                <?php
                $totalDues = $conn->query("SELECT SUM(dues) as total FROM customers WHERE status = 'active'")->fetch_assoc()['total'] ?? 0;
                ?>
                <h3>Rs. <?php echo number_format($totalDues); ?></h3>
                <p><i class="bi bi-cash-stack me-1"></i>Total Pending Dues</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="customer-stat green">
                <?php
                $withDues = $conn->query("SELECT COUNT(*) as count FROM customers WHERE dues > 0 AND status = 'active'")->fetch_assoc()['count'] ?? 0;
                ?>
                <h3><?php echo $withDues; ?></h3>
                <p><i class="bi bi-person-exclamation me-1"></i>Customers with Dues</p>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-3">
                <span><i class="bi bi-people me-2"></i>All Customers</span>
                <input type="text" id="customerSearch" class="form-control form-control-sm" 
                       placeholder="Search by name or phone..." style="width: 220px;">
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-success btn-sm" onclick="printCustomers()">
                    <i class="bi bi-printer me-1"></i>Print List
                </button>
                <button class="btn btn-primary btn-sm" onclick="openCustomerModal()">
                    <i class="bi bi-plus-circle me-1"></i>Add Customer
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>Customer Name</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th class="text-end">Total Purchases</th>
                            <th class="text-end text-danger">Dues</th>
                            <th>Status</th>
                            <th width="150">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="customersTable">
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <div class="spinner-border text-primary" role="status"></div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Print Area -->
<div id="printArea" style="display: none;">
    <div style="text-align:center;border-bottom:2px solid #000;padding-bottom:15px;margin-bottom:20px;">
        <h2 style="margin:0;"><?php echo htmlspecialchars($settings['shop_name'] ?? 'QuickPOS Store'); ?></h2>
        <p style="margin:5px 0;"><?php echo htmlspecialchars($settings['shop_address'] ?? ''); ?></p>
    </div>
    <h3 style="text-align:center;">Customer List & Dues Report</h3>
    <p style="text-align:center;color:#666;">Generated: <span id="printDate"></span></p>
    
    <div style="display:flex;justify-content:space-around;margin:20px 0;padding:15px;background:#f5f5f5;border-radius:8px;">
        <div><strong>Total Customers:</strong> <?php echo $totalCustomers; ?></div>
        <div><strong>Total Dues:</strong> Rs. <?php echo number_format($totalDues); ?></div>
        <div><strong>With Dues:</strong> <?php echo $withDues; ?></div>
    </div>
    
    <table border="1" cellpadding="8" cellspacing="0" width="100%">
        <thead style="background:#333;color:#fff;">
            <tr>
                <th>#</th>
                <th>Customer Name</th>
                <th>Phone</th>
                <th>Address</th>
                <th align="right">Total Purchases</th>
                <th align="right">Dues</th>
            </tr>
        </thead>
        <tbody id="printTableBody"></tbody>
    </table>
    <p style="text-align:center;margin-top:30px;color:#666;">
        <?php echo htmlspecialchars($settings['receipt_footer'] ?? 'Thank you for your business!'); ?>
    </p>
</div>

<!-- Customer Modal -->
<div class="modal fade" id="customerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="customerModalTitle">Add Customer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="customerForm">
                <div class="modal-body">
                    <input type="hidden" id="customerId" name="id">
                    
                    <div class="mb-3">
                        <label class="form-label">Customer Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="customerName" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="customerPhone" name="phone" required placeholder="03XX-XXXXXXX">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" id="customerEmail" name="email">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea class="form-control" id="customerAddress" name="address" rows="2"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Opening Dues (PKR)</label>
                        <div class="input-group">
                            <span class="input-group-text">Rs.</span>
                            <input type="number" class="form-control" id="customerDues" name="dues" min="0" step="0.01" value="0">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>Save Customer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Pay Dues Modal -->
<div class="modal fade" id="payDuesModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="bi bi-cash me-2"></i>Receive Payment</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="payDuesForm">
                <div class="modal-body">
                    <input type="hidden" id="payCustomerId" name="customer_id">
                    
                    <div class="alert alert-info">
                        <strong>Customer:</strong> <span id="payCustomerName"></span><br>
                        <strong>Current Dues:</strong> Rs. <span id="payCurrentDues"></span>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Amount Received <span class="text-danger">*</span></label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text">Rs.</span>
                            <input type="number" class="form-control" id="payAmount" name="amount" min="1" step="0.01" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Payment Method</label>
                        <select class="form-select" name="payment_method">
                            <option value="cash">Cash</option>
                            <option value="bank">Bank Transfer</option>
                            <option value="easypaisa">Easypaisa</option>
                            <option value="jazzcash">JazzCash</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <input type="text" class="form-control" name="notes" placeholder="Optional notes">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle me-1"></i>Receive Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extraScripts = <<<'SCRIPT'
<script>
const customerModal = new bootstrap.Modal(document.getElementById('customerModal'));
const payDuesModal = new bootstrap.Modal(document.getElementById('payDuesModal'));
let customersData = [];

document.addEventListener('DOMContentLoaded', loadCustomers);

// Search
let searchTimeout;
document.getElementById('customerSearch').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => loadCustomers(this.value), 300);
});

// Load customers
async function loadCustomers(search = '') {
    const tbody = document.getElementById('customersTable');
    tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4"><div class="spinner-border text-primary"></div></td></tr>';
    
    try {
        const response = await fetch('../ajax/get_customers.php?search=' + encodeURIComponent(search));
        const data = await response.json();
        
        if (data.success) {
            customersData = data.customers;
            renderCustomers(data.customers);
        } else {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-danger">' + data.message + '</td></tr>';
        }
    } catch (error) {
        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-danger">Error loading customers</td></tr>';
    }
}

// Render
function renderCustomers(customers) {
    const tbody = document.getElementById('customersTable');
    
    if (!customers || customers.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">No customers found</td></tr>';
        return;
    }
    
    tbody.innerHTML = customers.map((c, i) => `
        <tr>
            <td>${i + 1}</td>
            <td><strong>${escapeHtml(c.name)}</strong></td>
            <td><i class="bi bi-telephone me-1"></i>${c.phone || '-'}</td>
            <td>${c.address || '-'}</td>
            <td class="text-end">Rs. ${parseFloat(c.total_purchases || 0).toLocaleString()}</td>
            <td class="text-end ${c.dues > 0 ? 'text-danger fw-bold' : 'text-success'}">
                Rs. ${parseFloat(c.dues || 0).toLocaleString()}
            </td>
            <td><span class="badge bg-${c.status === 'active' ? 'success' : 'secondary'}">${c.status}</span></td>
            <td>
                ${c.dues > 0 ? `<button class="btn btn-sm btn-success me-1" onclick="openPayDues(${c.id}, '${escapeHtml(c.name)}', ${c.dues})" title="Receive Payment"><i class="bi bi-cash"></i></button>` : ''}
                <button class="btn btn-sm btn-outline-primary me-1" onclick="editCustomer(${c.id})" title="Edit"><i class="bi bi-pencil"></i></button>
                <button class="btn btn-sm btn-outline-danger" onclick="deleteCustomer(${c.id}, '${escapeHtml(c.name)}')" title="Delete"><i class="bi bi-trash"></i></button>
            </td>
        </tr>
    `).join('');
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Open modal
function openCustomerModal() {
    document.getElementById('customerModalTitle').textContent = 'Add Customer';
    document.getElementById('customerForm').reset();
    document.getElementById('customerId').value = '';
    customerModal.show();
}

// Edit customer
async function editCustomer(id) {
    try {
        const response = await fetch('../ajax/get_customers.php?id=' + id);
        const data = await response.json();
        
        if (data.success && data.customer) {
            const c = data.customer;
            document.getElementById('customerModalTitle').textContent = 'Edit Customer';
            document.getElementById('customerId').value = c.id;
            document.getElementById('customerName').value = c.name;
            document.getElementById('customerPhone').value = c.phone || '';
            document.getElementById('customerEmail').value = c.email || '';
            document.getElementById('customerAddress').value = c.address || '';
            document.getElementById('customerDues').value = c.dues || 0;
            customerModal.show();
        }
    } catch (error) {
        showNotification('Error loading customer', 'error');
    }
}

// Save customer
document.getElementById('customerForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    try {
        const response = await fetch('../ajax/save_customer.php', {
            method: 'POST',
            body: new FormData(this)
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification(data.message, 'success');
            customerModal.hide();
            loadCustomers();
            setTimeout(() => location.reload(), 500);
        } else {
            showNotification(data.message, 'error');
        }
    } catch (error) {
        showNotification('Error saving customer', 'error');
    }
});

// Delete
async function deleteCustomer(id, name) {
    if (!confirm(`Delete customer "${name}"?`)) return;
    
    try {
        const response = await fetch('../ajax/delete_customer.php?id=' + id);
        const data = await response.json();
        
        if (data.success) {
            showNotification(data.message, 'success');
            loadCustomers();
            setTimeout(() => location.reload(), 500);
        } else {
            showNotification(data.message, 'error');
        }
    } catch (error) {
        showNotification('Error deleting customer', 'error');
    }
}

// Pay dues
function openPayDues(id, name, dues) {
    document.getElementById('payCustomerId').value = id;
    document.getElementById('payCustomerName').textContent = name;
    document.getElementById('payCurrentDues').textContent = parseFloat(dues).toLocaleString();
    document.getElementById('payAmount').value = '';
    document.getElementById('payAmount').max = dues;
    payDuesModal.show();
}

document.getElementById('payDuesForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    try {
        const response = await fetch('../ajax/pay_dues.php', {
            method: 'POST',
            body: new FormData(this)
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification(data.message, 'success');
            payDuesModal.hide();
            loadCustomers();
            setTimeout(() => location.reload(), 500);
        } else {
            showNotification(data.message, 'error');
        }
    } catch (error) {
        showNotification('Error processing payment', 'error');
    }
});

// Print customers
function printCustomers() {
    document.getElementById('printDate').textContent = new Date().toLocaleString();
    
    document.getElementById('printTableBody').innerHTML = customersData.map((c, i) => `
        <tr>
            <td>${i + 1}</td>
            <td>${escapeHtml(c.name)}</td>
            <td>${c.phone || '-'}</td>
            <td>${c.address || '-'}</td>
            <td align="right">Rs. ${parseFloat(c.total_purchases || 0).toLocaleString()}</td>
            <td align="right" style="${c.dues > 0 ? 'color:red;font-weight:bold;' : ''}">Rs. ${parseFloat(c.dues || 0).toLocaleString()}</td>
        </tr>
    `).join('');
    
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
