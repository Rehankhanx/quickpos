<?php
/**
 * Get Sale Details AJAX Handler
 * QuickPOS - Point of Sale System
 */

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid sale ID']);
}

// Get sale
$stmt = $conn->prepare("SELECT s.*, u.full_name as cashier_name FROM sales s 
                        LEFT JOIN users u ON s.user_id = u.id WHERE s.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$sale = $stmt->get_result()->fetch_assoc();

if (!$sale) {
    jsonResponse(['success' => false, 'message' => 'Sale not found']);
}

// Get sale items
$itemsStmt = $conn->prepare("SELECT * FROM sale_items WHERE sale_id = ?");
$itemsStmt->bind_param("i", $id);
$itemsStmt->execute();
$items = $itemsStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get settings
$settings = getAllSettings($conn);
$shopName = htmlspecialchars($settings['shop_name'] ?? 'QuickPOS');
$shopAddress = htmlspecialchars($settings['shop_address'] ?? '');
$shopPhone = htmlspecialchars($settings['shop_phone'] ?? '');
$currency = $settings['currency_symbol'] ?? '$';

// Generate HTML
$itemsHtml = '';
foreach ($items as $i => $item) {
    $itemsHtml .= "<tr>
        <td>" . ($i + 1) . "</td>
        <td>" . htmlspecialchars($item['product_name']) . "<br><small class='text-muted'>{$item['barcode']}</small></td>
        <td class='text-end'>{$currency}" . number_format($item['unit_price'], 2) . "</td>
        <td class='text-center'>{$item['quantity']}</td>
        <td class='text-end'>{$currency}" . number_format($item['total'], 2) . "</td>
    </tr>";
}

$html = <<<HTML
<div class="text-center border-bottom pb-3 mb-3">
    <h4 class="mb-1">{$shopName}</h4>
    <p class="mb-1 text-muted">{$shopAddress}</p>
    <p class="mb-0 text-muted">{$shopPhone}</p>
</div>

<div class="row mb-3">
    <div class="col-6">
        <strong>Invoice:</strong> {$sale['invoice_number']}<br>
        <strong>Date:</strong> {$sale['created_at']}
    </div>
    <div class="col-6 text-end">
        <strong>Cashier:</strong> {$sale['cashier_name']}<br>
        <strong>Payment:</strong> <span class="badge bg-success">{$sale['payment_method']}</span>
    </div>
</div>

<table class="table table-sm table-bordered">
    <thead class="table-dark">
        <tr>
            <th width="30">#</th>
            <th>Item</th>
            <th class="text-end" width="80">Price</th>
            <th class="text-center" width="50">Qty</th>
            <th class="text-end" width="90">Total</th>
        </tr>
    </thead>
    <tbody>{$itemsHtml}</tbody>
</table>

<div class="row">
    <div class="col-6"></div>
    <div class="col-6">
        <table class="table table-sm mb-0">
            <tr><td>Subtotal:</td><td class="text-end">{$currency}{$sale['subtotal']}</td></tr>
            <tr><td>Discount:</td><td class="text-end">-{$currency}{$sale['discount_amount']}</td></tr>
            <tr><td>Tax:</td><td class="text-end">{$currency}{$sale['tax_amount']}</td></tr>
            <tr class="table-dark fw-bold"><td>Total:</td><td class="text-end">{$currency}{$sale['total']}</td></tr>
            <tr><td>Paid:</td><td class="text-end">{$currency}{$sale['paid_amount']}</td></tr>
            <tr><td>Change:</td><td class="text-end">{$currency}{$sale['change_amount']}</td></tr>
        </table>
    </div>
</div>
HTML;

jsonResponse(['success' => true, 'sale' => $sale, 'items' => $items, 'html' => $html]);
?>
