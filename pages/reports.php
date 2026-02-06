<?php
/**
 * Reports Page - FIXED with Working Buttons
 * QuickPOS - Point of Sale System
 */

$pageTitle = 'Reports';
$currentPage = 'reports';
require_once '../includes/header.php';
?>

<style>
    .report-card {
        background: white;
        border-radius: 16px;
        padding: 30px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s;
        border: 2px solid transparent;
        height: 100%;
    }
    .report-card:hover {
        border-color: #2563eb;
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
    .report-card i {
        font-size: 56px;
        margin-bottom: 15px;
    }
    .report-card h5 {
        margin-bottom: 10px;
        font-weight: 600;
    }
    .report-content {
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        overflow: hidden;
    }
    .stat-box {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 25px;
        border-radius: 12px;
        text-align: center;
    }
    .stat-box h2 {
        font-size: 32px;
        font-weight: 700;
        margin: 0;
    }
    .stat-box p {
        margin: 5px 0 0;
        opacity: 0.9;
    }
    .stat-box.green { background: linear-gradient(135deg, #10b981, #059669); }
    .stat-box.blue { background: linear-gradient(135deg, #2563eb, #1d4ed8); }
    .stat-box.orange { background: linear-gradient(135deg, #f59e0b, #d97706); }
    .stat-box.red { background: linear-gradient(135deg, #ef4444, #dc2626); }
    .stat-box.purple { background: linear-gradient(135deg, #8b5cf6, #7c3aed); }
</style>

<!-- Report Type Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-4 col-lg-2">
        <div class="report-card" onclick="loadReport('daily')">
            <i class="bi bi-calendar-day text-primary"></i>
            <h5>Daily Sales</h5>
            <p class="text-muted mb-0">Today's summary</p>
        </div>
    </div>
    <div class="col-md-4 col-lg-2">
        <div class="report-card" onclick="loadReport('weekly')">
            <i class="bi bi-calendar-week text-success"></i>
            <h5>Weekly Sales</h5>
            <p class="text-muted mb-0">Last 7 days</p>
        </div>
    </div>
    <div class="col-md-4 col-lg-2">
        <div class="report-card" onclick="loadReport('monthly')">
            <i class="bi bi-calendar-month text-info"></i>
            <h5>Monthly Sales</h5>
            <p class="text-muted mb-0">This month</p>
        </div>
    </div>
    <div class="col-md-4 col-lg-2">
        <div class="report-card" onclick="loadReport('profit')">
            <i class="bi bi-graph-up-arrow text-warning"></i>
            <h5>Profit/Loss</h5>
            <p class="text-muted mb-0">Financial summary</p>
        </div>
    </div>
    <div class="col-md-4 col-lg-2">
        <div class="report-card" onclick="loadReport('products')">
            <i class="bi bi-trophy text-danger"></i>
            <h5>Top Products</h5>
            <p class="text-muted mb-0">Best sellers</p>
        </div>
    </div>
    <div class="col-md-4 col-lg-2">
        <div class="report-card" onclick="loadReport('stock')">
            <i class="bi bi-box-seam text-secondary"></i>
            <h5>Stock Report</h5>
            <p class="text-muted mb-0">Inventory status</p>
        </div>
    </div>
</div>

<!-- Report Content -->
<div class="report-content" id="reportContent">
    <div class="text-center py-5">
        <i class="bi bi-bar-chart-line text-muted" style="font-size: 80px;"></i>
        <h4 class="mt-3 text-muted">Select a Report</h4>
        <p class="text-muted">Click on any report card above to view details</p>
    </div>
</div>

<?php
$extraScripts = <<<'SCRIPT'
<script>
// Load report
async function loadReport(type) {
    const content = document.getElementById('reportContent');
    content.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" style="width:3rem;height:3rem;"></div><p class="mt-3">Loading report...</p></div>';
    
    try {
        const response = await fetch('../ajax/get_reports.php?type=' + type);
        const text = await response.text();
        
        let data;
        try {
            data = JSON.parse(text);
        } catch(e) {
            content.innerHTML = '<div class="p-4 text-danger">Error parsing response: ' + text.substring(0, 200) + '</div>';
            return;
        }
        
        if (data.success) {
            renderReport(type, data);
        } else {
            content.innerHTML = '<div class="p-4 text-danger">' + (data.message || 'Error loading report') + '</div>';
        }
    } catch (error) {
        content.innerHTML = '<div class="p-4 text-danger">Connection error: ' + error.message + '</div>';
    }
}

// Render report
function renderReport(type, data) {
    const content = document.getElementById('reportContent');
    let html = '';
    
    switch(type) {
        case 'daily':
            html = renderDailyReport(data);
            break;
        case 'weekly':
            html = renderWeeklyReport(data);
            break;
        case 'monthly':
            html = renderMonthlyReport(data);
            break;
        case 'profit':
            html = renderProfitReport(data);
            break;
        case 'products':
            html = renderTopProductsReport(data);
            break;
        case 'stock':
            html = renderStockReport(data);
            break;
    }
    
    content.innerHTML = html;
}

// Daily Report
function renderDailyReport(data) {
    const stats = data.stats;
    const sales = data.sales || [];
    
    return `
        <div class="p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4><i class="bi bi-calendar-day me-2"></i>Daily Sales Report</h4>
                <span class="badge bg-primary fs-6">${new Date().toLocaleDateString('en-PK', {weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'})}</span>
            </div>
            
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="stat-box blue">
                        <h2>Rs. ${parseFloat(stats.total_sales || 0).toLocaleString()}</h2>
                        <p>Total Sales</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-box green">
                        <h2>${stats.total_orders || 0}</h2>
                        <p>Total Orders</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-box orange">
                        <h2>Rs. ${parseFloat(stats.total_discount || 0).toLocaleString()}</h2>
                        <p>Discounts Given</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-box purple">
                        <h2>Rs. ${parseFloat(stats.avg_order || 0).toLocaleString()}</h2>
                        <p>Average Order</p>
                    </div>
                </div>
            </div>
            
            <h5 class="mb-3">Today's Transactions</h5>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Invoice</th>
                            <th>Time</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th class="text-end">Total</th>
                            <th>Payment</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${sales.length > 0 ? sales.map(s => `
                            <tr>
                                <td><strong>${s.invoice_number}</strong></td>
                                <td>${s.time}</td>
                                <td>${s.customer_name || 'Walk-in'}</td>
                                <td>${s.item_count} items</td>
                                <td class="text-end fw-bold">Rs. ${parseFloat(s.total).toLocaleString()}</td>
                                <td><span class="badge bg-${s.payment_status === 'paid' ? 'success' : 'warning'}">${s.payment_method}</span></td>
                            </tr>
                        `).join('') : '<tr><td colspan="6" class="text-center text-muted py-4">No sales today</td></tr>'}
                    </tbody>
                </table>
            </div>
        </div>
    `;
}

// Weekly Report
function renderWeeklyReport(data) {
    const stats = data.stats;
    const daily = data.daily || [];
    
    return `
        <div class="p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4><i class="bi bi-calendar-week me-2"></i>Weekly Sales Report</h4>
                <span class="badge bg-success fs-6">Last 7 Days</span>
            </div>
            
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="stat-box green">
                        <h2>Rs. ${parseFloat(stats.total_sales || 0).toLocaleString()}</h2>
                        <p>Total Sales</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-box blue">
                        <h2>${stats.total_orders || 0}</h2>
                        <p>Total Orders</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-box purple">
                        <h2>Rs. ${parseFloat(stats.daily_avg || 0).toLocaleString()}</h2>
                        <p>Daily Average</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-box orange">
                        <h2>${stats.items_sold || 0}</h2>
                        <p>Items Sold</p>
                    </div>
                </div>
            </div>
            
            <h5 class="mb-3">Daily Breakdown</h5>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Date</th>
                            <th>Day</th>
                            <th class="text-center">Orders</th>
                            <th class="text-end">Sales</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${daily.map(d => `
                            <tr>
                                <td>${d.date}</td>
                                <td>${d.day_name}</td>
                                <td class="text-center">${d.orders}</td>
                                <td class="text-end fw-bold">Rs. ${parseFloat(d.sales).toLocaleString()}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        </div>
    `;
}

// Monthly Report
function renderMonthlyReport(data) {
    const stats = data.stats;
    
    return `
        <div class="p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4><i class="bi bi-calendar-month me-2"></i>Monthly Sales Report</h4>
                <span class="badge bg-info fs-6">${new Date().toLocaleDateString('en-PK', {month: 'long', year: 'numeric'})}</span>
            </div>
            
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="stat-box blue">
                        <h2>Rs. ${parseFloat(stats.total_sales || 0).toLocaleString()}</h2>
                        <p>Total Sales</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-box green">
                        <h2>${stats.total_orders || 0}</h2>
                        <p>Total Orders</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-box purple">
                        <h2>Rs. ${parseFloat(stats.total_profit || 0).toLocaleString()}</h2>
                        <p>Gross Profit</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-box orange">
                        <h2>Rs. ${parseFloat(stats.pending_dues || 0).toLocaleString()}</h2>
                        <p>Pending Dues</p>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header"><i class="bi bi-cash-stack me-2"></i>Payment Methods</div>
                        <div class="card-body">
                            ${(data.payment_methods || []).map(p => `
                                <div class="d-flex justify-content-between mb-2">
                                    <span>${p.method.toUpperCase()}</span>
                                    <strong>Rs. ${parseFloat(p.total).toLocaleString()}</strong>
                                </div>
                            `).join('') || '<p class="text-muted">No data</p>'}
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header"><i class="bi bi-percent me-2"></i>Summary</div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Total Revenue</span>
                                <strong class="text-success">Rs. ${parseFloat(stats.total_sales || 0).toLocaleString()}</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Total Cost</span>
                                <strong class="text-danger">Rs. ${parseFloat(stats.total_cost || 0).toLocaleString()}</strong>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between">
                                <span><strong>Net Profit</strong></span>
                                <strong class="text-primary fs-5">Rs. ${parseFloat(stats.total_profit || 0).toLocaleString()}</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
}

// Profit Report
function renderProfitReport(data) {
    const stats = data.stats;
    const profit = parseFloat(stats.profit || 0);
    
    return `
        <div class="p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4><i class="bi bi-graph-up-arrow me-2"></i>Profit & Loss Report</h4>
                <div>
                    <button class="btn btn-outline-primary btn-sm me-2" onclick="loadReport('profit')">This Month</button>
                    <button class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
                </div>
            </div>
            
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="stat-box green">
                        <h2>Rs. ${parseFloat(stats.revenue || 0).toLocaleString()}</h2>
                        <p><i class="bi bi-arrow-up-circle"></i> Total Revenue</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-box red">
                        <h2>Rs. ${parseFloat(stats.cost || 0).toLocaleString()}</h2>
                        <p><i class="bi bi-arrow-down-circle"></i> Total Cost</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-box ${profit >= 0 ? 'blue' : 'red'}">
                        <h2>Rs. ${Math.abs(profit).toLocaleString()}</h2>
                        <p><i class="bi bi-${profit >= 0 ? 'graph-up' : 'graph-down'}"></i> ${profit >= 0 ? 'Net Profit' : 'Net Loss'}</p>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-success text-white"><i class="bi bi-plus-circle me-2"></i>Income</div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Product Sales</span>
                                <strong>Rs. ${parseFloat(stats.revenue || 0).toLocaleString()}</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Dues Received</span>
                                <strong>Rs. ${parseFloat(stats.dues_received || 0).toLocaleString()}</strong>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between">
                                <strong>Total Income</strong>
                                <strong class="text-success">Rs. ${parseFloat((stats.revenue || 0) + (stats.dues_received || 0)).toLocaleString()}</strong>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-danger text-white"><i class="bi bi-dash-circle me-2"></i>Expenses</div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Product Cost</span>
                                <strong>Rs. ${parseFloat(stats.cost || 0).toLocaleString()}</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Discounts Given</span>
                                <strong>Rs. ${parseFloat(stats.discounts || 0).toLocaleString()}</strong>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between">
                                <strong>Total Expenses</strong>
                                <strong class="text-danger">Rs. ${parseFloat((stats.cost || 0) + (stats.discounts || 0)).toLocaleString()}</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="alert ${profit >= 0 ? 'alert-success' : 'alert-danger'} mt-4 text-center">
                <h4 class="mb-0">
                    ${profit >= 0 ? '<i class="bi bi-emoji-smile me-2"></i>Great! You are in Profit' : '<i class="bi bi-emoji-frown me-2"></i>Warning: You are in Loss'}
                </h4>
            </div>
        </div>
    `;
}

// Top Products Report
function renderTopProductsReport(data) {
    const products = data.products || [];
    
    return `
        <div class="p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4><i class="bi bi-trophy me-2"></i>Top Selling Products</h4>
                <span class="badge bg-warning text-dark fs-6">This Month</span>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th width="50">Rank</th>
                            <th>Product</th>
                            <th>Barcode</th>
                            <th class="text-center">Qty Sold</th>
                            <th class="text-end">Revenue</th>
                            <th class="text-end">Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${products.length > 0 ? products.map((p, i) => `
                            <tr>
                                <td>
                                    ${i < 3 ? `<span class="badge bg-${i === 0 ? 'warning' : i === 1 ? 'secondary' : 'danger'}">${i + 1}</span>` : i + 1}
                                </td>
                                <td><strong>${p.name}</strong></td>
                                <td><code>${p.barcode}</code></td>
                                <td class="text-center"><span class="badge bg-primary">${p.qty_sold}</span></td>
                                <td class="text-end">Rs. ${parseFloat(p.revenue).toLocaleString()}</td>
                                <td class="text-end text-success fw-bold">Rs. ${parseFloat(p.profit).toLocaleString()}</td>
                            </tr>
                        `).join('') : '<tr><td colspan="6" class="text-center text-muted py-4">No sales data</td></tr>'}
                    </tbody>
                </table>
            </div>
        </div>
    `;
}

// Stock Report
function renderStockReport(data) {
    const products = data.products || [];
    const stats = data.stats;
    
    return `
        <div class="p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4><i class="bi bi-box-seam me-2"></i>Stock Report</h4>
                <button class="btn btn-outline-primary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
            </div>
            
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="stat-box blue">
                        <h2>${stats.total_products || 0}</h2>
                        <p>Total Products</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-box green">
                        <h2>Rs. ${parseFloat(stats.stock_value || 0).toLocaleString()}</h2>
                        <p>Stock Value</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-box orange">
                        <h2>${stats.low_stock || 0}</h2>
                        <p>Low Stock Items</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-box red">
                        <h2>${stats.out_of_stock || 0}</h2>
                        <p>Out of Stock</p>
                    </div>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Product</th>
                            <th>Barcode</th>
                            <th>Category</th>
                            <th class="text-center">Stock</th>
                            <th class="text-end">Cost</th>
                            <th class="text-end">Value</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${products.map(p => {
                            let status = '<span class="badge bg-success">OK</span>';
                            if (p.stock == 0) status = '<span class="badge bg-danger">Out</span>';
                            else if (p.stock <= p.min_stock) status = '<span class="badge bg-warning text-dark">Low</span>';
                            
                            return `
                                <tr>
                                    <td><strong>${p.name}</strong></td>
                                    <td><code>${p.barcode}</code></td>
                                    <td>${p.category || '-'}</td>
                                    <td class="text-center">${p.stock}</td>
                                    <td class="text-end">Rs. ${parseFloat(p.cost_price).toLocaleString()}</td>
                                    <td class="text-end">Rs. ${parseFloat(p.cost_price * p.stock).toLocaleString()}</td>
                                    <td>${status}</td>
                                </tr>
                            `;
                        }).join('')}
                    </tbody>
                </table>
            </div>
        </div>
    `;
}
</script>
SCRIPT;

require_once '../includes/footer.php';
?>
