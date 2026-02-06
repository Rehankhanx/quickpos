<?php
/**
 * Save Settings AJAX Handler
 */

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !isAdmin()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request'], 405);
}

$allowedSettings = [
    'shop_name', 'shop_address', 'shop_phone', 'shop_email',
    'tax_rate', 'currency_symbol', 'invoice_prefix', 'low_stock_threshold', 'receipt_footer'
];

$updated = 0;
foreach ($_POST as $key => $value) {
    if (in_array($key, $allowedSettings)) {
        if (updateSetting($conn, $key, trim($value))) {
            $updated++;
        }
    }
}

if ($updated > 0) {
    logActivity($conn, 'update_settings', 'Updated ' . $updated . ' settings');
    jsonResponse(['success' => true, 'message' => 'Settings saved successfully']);
} else {
    jsonResponse(['success' => false, 'message' => 'No settings were updated']);
}
?>
