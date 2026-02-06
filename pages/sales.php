<?php
/**
 * Sales History Page with Print
 * QuickPOS - Point of Sale System
 */

$pageTitle = 'Sales History';
$currentPage = 'sales';
require_once '../includes/header.php';
?>

<style>
    @media print {
        body * { visibility: hidden; }
        #printArea, #printArea * { visibility: visible; }
        #printArea { position: absolute; left: 0; top: 0; width: 100%; }
        .no-print { display: none !important; }
    }
    .print-header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 15px; margin-bottom: 20px; }
    .print-logo { font-size: 48px; }
</style>

<div class="card no-print">
    <div class="card-header">
        <div class="row align-items-center">
            <div class="col-md-3">
                <span><i class="bi bi-receipt me-2"></i>Sales History</span>
            </div>
            <div class="col-md-9">
                <div class="d-flex gap-2 justify-content-md-end flex-wrap">
                    <input type="date" id="dateFrom" class="form-control form-control-sm" style="width: 140px;">
                    <input type="date" id="dateTo" class="form-control form-control-sm" style="width: 140px;">
                    <button class="btn btn-primary btn-sm" onclick="loadSales()">
                        <i class="bi bi-filter"></i> Filter
                    </button>
                    <button class="btn btn-success btn-sm" onclick="printReport()">
                        <i class="bi bi-printer"></i> Print Report
                    </button>
                    <button class="btn btn-outline-secondary btn-sm" onclick="exportCSV()">
                        <i class="bi bi-download"></i> Export CSV
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <!-- Stats Row -->
        <div class="row g-3 p-3 bg-light border-bottom">
            <div class="col-md-3">
                <div class="text-center">
                    <h4 class="mb-0 text-primary" id="totalSales">Rs. 0</h4>
                    <small class="text-muted">Total Sales</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center">
                    <h4 class="mb-0 text-success" id="totalOrders">0</h4>
                    <small class="text-muted">Total Orders</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center">
                    <h4 class="mb-0 text-warning" id="totalDiscount">Rs. 0</h4>
                    <small class="text-muted">Total Discounts</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center">
                    <h4 class="mb-0 text-danger" id="totalDues">Rs. 0</h4>
                    <small class="text-muted">Total Dues</small>
                </div>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Date & Time</th>
                        <th>Customer</th>
                        <th class="text-center">Items</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Paid</th>
                        <th class="text-end">Dues</th>
                        <th>Payment</th>
                        <th width="100">Actions</th>
                    </tr>
                </thead>
                <tbody id="salesTable">
                    <tr>
                        <td colspan="9" class="text-center py-4">
                            <div class="spinner-border text-primary" role="status"></div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Print Area -->
<div id="printArea" style="display: none;">
    <div class="print-header">
        <div class="print-logo"><?php echo $settings['shop_logo'] ?? '🛒'; ?></div>
        <h2><?php echo htmlspecialchars($settings['shop_name'] ?? 'QuickPOS Store'); ?></h2>
        <p><?php echo htmlspecialchars($settings['shop_address'] ?? ''); ?></p>
        <p>Tel: <?php echo htmlspecialchars($settings['shop_phone'] ?? ''); ?></p>
    </div>
    <h3 class="text-center">Sales Report</h3>
    <p class="text-center" id="printDateRange"></p>
    
    <div id="printStats" style="display:flex;justify-content:space-around;margin:20px 0;padding:15px;background:#f5f5f5;border-radius:8px;">
    </div>
    
    <table border="1" cellpadding="8" cellspacing="0" width="100%" id="printTable">
        <thead style="background:#333;color:#fff;">
            <tr>
                <th>Invoice</th>
                <th>Date</th>
                <th>Customer</th>
                <th>Items</th>
                <th align="right">Total</th>
                <th align="right">Paid</th>
                <th>Payment</th>
            </tr>
        </thead>
        <tbody id="printTableBody"></tbody>
    </table>
    
    <p style="text-align:center;margin-top:30px;color:#666;">
        Generated on: <span id="printDate"></span><br>
        <?php echo htmlspecialchars($settings['receipt_footer'] ?? 'Thank you for your business!'); ?>
    </p>
</div>

<!-- Sale Details Modal -->
<div class="modal fade" id="saleModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-receipt me-2"></i>Sale Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="saleDetails"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="printInvoice()">
                    <i class="bi bi-printer me-1"></i>Print Invoice
                </button>
            </div>
        </div>
    </div>
</div>

<?php
$extraScripts = <<<'SCRIPT'
<script>
const saleModal = new bootstrap.Modal(document.getElementById('saleModal'));
let salesData = [];

// Set default dates
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date().toISOString().split('T')[0];
    const firstDay = new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().split('T')[0];
    document.getElementById('dateFrom').value = firstDay;
    document.getElementById('dateTo').value = today;
    loadSales();
});

// Load sales
async function loadSales() {
    const dateFrom = document.getElementById('dateFrom').value;
    const dateTo = document.getElementById('dateTo').value;
    const tbody = document.getElementById('salesTable');
    tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4"><div class="spinner-border text-primary"></div></td></tr>';
    
    try {
        const response = await fetch(`../ajax/get_sales.php?from=${dateFrom}&to=${dateTo}`);
        const data = await response.json();
        
        if (data.success) {
            salesData = data.sales;
            renderSales(data.sales);
            updateStats(data.sales);
        } else {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-danger">' + data.message + '</td></tr>';
        }
    } catch (error) {
        tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-danger">Error loading sales</td></tr>';
    }
}

// Render sales table
function renderSales(sales) {
    const tbody = document.getElementById('salesTable');
    
    if (!sales || sales.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">No sales found for selected period</td></tr>';
        return;
    }
    
    tbody.innerHTML = sales.map(s => `
        <tr>
            <td><strong>${s.invoice_number}</strong></td>
            <td>${s.created_at}</td>
            <td>${s.customer_name || 'Walk-in'}</td>
            <td class="text-center"><span class="badge bg-primary">${s.item_count}</span></td>
            <td class="text-end fw-bold">Rs. ${parseFloat(s.total).toLocaleString()}</td>
            <td class="text-end text-success">Rs. ${parseFloat(s.paid_amount || 0).toLocaleString()}</td>
            <td class="text-end ${s.dues_amount > 0 ? 'text-danger fw-bold' : ''}">
                Rs. ${parseFloat(s.dues_amount || 0).toLocaleString()}
            </td>
            <td>
                <span class="badge bg-${getPaymentBadge(s.payment_method)}">${(s.payment_method || 'cash').toUpperCase()}</span>
            </td>
            <td>
                <button class="btn btn-sm btn-outline-primary me-1" onclick="viewSale(${s.id})" title="View">
                    <i class="bi bi-eye"></i>
                </button>
                <button class="btn btn-sm btn-outline-success" onclick="printSingleInvoice(${s.id})" title="Print">
                    <i class="bi bi-printer"></i>
                </button>
            </td>
        </tr>
    `).join('');
}

function getPaymentBadge(method) {
    const badges = {
        'cash': 'success',
        'card': 'info',
        'easypaisa': 'warning',
        'jazzcash': 'danger',
        'bank': 'primary'
    };
    return badges[method] || 'secondary';
}

// Update stats
function updateStats(sales) {
    const totalSales = sales.reduce((sum, s) => sum + parseFloat(s.total || 0), 0);
    const totalDiscount = sales.reduce((sum, s) => sum + parseFloat(s.discount_amount || 0), 0);
    const totalDues = sales.reduce((sum, s) => sum + parseFloat(s.dues_amount || 0), 0);
    
    document.getElementById('totalSales').textContent = 'Rs. ' + totalSales.toLocaleString();
    document.getElementById('totalOrders').textContent = sales.length;
    document.getElementById('totalDiscount').textContent = 'Rs. ' + totalDiscount.toLocaleString();
    document.getElementById('totalDues').textContent = 'Rs. ' + totalDues.toLocaleString();
}

// View sale details
async function viewSale(id) {
    try {
        const response = await fetch('../ajax/get_sale_details.php?id=' + id);
        const data = await response.json();
        
        if (data.success) {
            document.getElementById('saleDetails').innerHTML = data.html;
            saleModal.show();
        } else {
            showNotification(data.message, 'error');
        }
    } catch (error) {
        showNotification('Error loading sale details', 'error');
    }
}

// Print invoice from modal
function printInvoice() {
    const content = document.getElementById('saleDetails').innerHTML;
    const printWindow = window.open('', '_blank', 'width=400,height=600');
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Invoice</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
            <style>body{padding:20px;font-family:monospace;}</style>
        </head>
        <body>${content}</body>
        </html>
    `);
    printWindow.document.close();
    setTimeout(() => { printWindow.print(); }, 500);
}

// Print single invoice
async function printSingleInvoice(id) {
    await viewSale(id);
    setTimeout(() => printInvoice(), 500);
}

// Print full report
function printReport() {
    const dateFrom = document.getElementById('dateFrom').value;
    const dateTo = document.getElementById('dateTo').value;
    
    // Prepare print area
    document.getElementById('printDateRange').textContent = `From: ${dateFrom} To: ${dateTo}`;
    document.getElementById('printDate').textContent = new Date().toLocaleString();
    
    // Stats
    const totalSales = salesData.reduce((sum, s) => sum + parseFloat(s.total || 0), 0);
    const totalDues = salesData.reduce((sum, s) => sum + parseFloat(s.dues_amount || 0), 0);
    document.getElementById('printStats').innerHTML = `
        <div><strong>Total Sales:</strong> Rs. ${totalSales.toLocaleString()}</div>
        <div><strong>Total Orders:</strong> ${salesData.length}</div>
        <div><strong>Total Dues:</strong> Rs. ${totalDues.toLocaleString()}</div>
    `;
    
    // Table
    document.getElementById('printTableBody').innerHTML = salesData.map(s => `
        <tr>
            <td>${s.invoice_number}</td>
            <td>${s.created_at}</td>
            <td>${s.customer_name || 'Walk-in'}</td>
            <td>${s.item_count}</td>
            <td align="right">Rs. ${parseFloat(s.total).toLocaleString()}</td>
            <td align="right">Rs. ${parseFloat(s.paid_amount || 0).toLocaleString()}</td>
            <td>${(s.payment_method || 'cash').toUpperCase()}</td>
        </tr>
    `).join('');
    
    // Show and print
    document.getElementById('printArea').style.display = 'block';
    document.querySelector('.no-print').style.display = 'none';
    
    setTimeout(() => {
        window.print();
        document.getElementById('printArea').style.display = 'none';
        document.querySelector('.no-print').style.display = 'block';
    }, 300);
}

// Export CSV
function exportCSV() {
    let csv = 'Invoice,Date,Customer,Items,Total,Paid,Dues,Payment\n';
    salesData.forEach(s => {
        csv += `${s.invoice_number},${s.created_at},"${s.customer_name || 'Walk-in'}",${s.item_count},${s.total},${s.paid_amount || 0},${s.dues_amount || 0},${s.payment_method || 'cash'}\n`;
    });
    
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'sales_report_' + new Date().toISOString().split('T')[0] + '.csv';
    a.click();
}
</script>
SCRIPT;

require_once '../includes/footer.php';
?>
