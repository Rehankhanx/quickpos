<?php
/**
 * Settings Page (Admin Only) - Complete Version
 * QuickPOS - Point of Sale System
 */

$pageTitle = 'Settings';
$currentPage = 'settings';
require_once '../includes/header.php';

if (!isAdmin()) {
    header('Location: dashboard.php');
    exit;
}

$settings = getAllSettings($conn);

// Get list of backups
$backupFolder = '../backups';
$backups = [];
if (file_exists($backupFolder)) {
    $files = glob($backupFolder . '/*.sql');
    foreach ($files as $file) {
        $backups[] = [
            'name' => basename($file),
            'size' => filesize($file),
            'date' => filemtime($file)
        ];
    }
    // Sort by date descending
    usort($backups, function($a, $b) {
        return $b['date'] - $a['date'];
    });
}
?>

<style>
    .settings-card {
        background: white;
        border-radius: 16px;
        padding: 25px;
        margin-bottom: 20px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    .settings-card h5 {
        color: #1f2937;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 2px solid #e5e7eb;
    }
    .settings-card h5 i {
        margin-right: 10px;
        color: #2563eb;
    }
    .form-label {
        font-weight: 600;
        color: #374151;
    }
    .btn-backup {
        background: linear-gradient(135deg, #10b981, #059669);
        color: white;
        border: none;
    }
    .btn-backup:hover {
        background: linear-gradient(135deg, #059669, #047857);
        color: white;
    }
    .btn-restore {
        background: linear-gradient(135deg, #f59e0b, #d97706);
        color: white;
        border: none;
    }
    .btn-restore:hover {
        background: linear-gradient(135deg, #d97706, #b45309);
        color: white;
    }
    .backup-list {
        max-height: 200px;
        overflow-y: auto;
    }
    .backup-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px;
        background: #f3f4f6;
        border-radius: 8px;
        margin-bottom: 8px;
    }
    .backup-item:hover {
        background: #e5e7eb;
    }
    .emoji-picker {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    .emoji-option {
        width: 50px;
        height: 50px;
        border: 2px solid #e5e7eb;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        cursor: pointer;
        transition: all 0.3s;
    }
    .emoji-option:hover, .emoji-option.selected {
        border-color: #2563eb;
        background: #dbeafe;
    }
</style>

<div class="row">
    <!-- Shop Information -->
    <div class="col-lg-6">
        <div class="settings-card">
            <h5><i class="bi bi-shop"></i>Shop Information</h5>
            <form id="shopForm">
                <div class="mb-3">
                    <label class="form-label">Shop Name</label>
                    <input type="text" class="form-control" name="shop_name" 
                           value="<?php echo htmlspecialchars($settings['shop_name'] ?? 'QuickPOS Store'); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Shop Logo (Emoji)</label>
                    <div class="emoji-picker">
                        <?php
                        $logos = ['🛒', '🏪', '🏬', '🛍️', '💼', '🏢', '🌟', '💎', '🎯', '⭐'];
                        $currentLogo = $settings['shop_logo'] ?? '🛒';
                        foreach ($logos as $logo):
                        ?>
                        <div class="emoji-option <?php echo $logo === $currentLogo ? 'selected' : ''; ?>" 
                             data-emoji="<?php echo $logo; ?>"><?php echo $logo; ?></div>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="shop_logo" id="shopLogo" value="<?php echo $currentLogo; ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Address</label>
                    <textarea class="form-control" name="shop_address" rows="2"><?php echo htmlspecialchars($settings['shop_address'] ?? ''); ?></textarea>
                </div>
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" class="form-control" name="shop_phone" 
                               value="<?php echo htmlspecialchars($settings['shop_phone'] ?? ''); ?>">
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="shop_email" 
                               value="<?php echo htmlspecialchars($settings['shop_email'] ?? ''); ?>">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i>Save Shop Info
                </button>
            </form>
        </div>
        
        <!-- Currency & Tax -->
        <div class="settings-card">
            <h5><i class="bi bi-currency-dollar"></i>Currency & Tax</h5>
            <form id="currencyForm">
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label">Currency Symbol</label>
                        <select class="form-select" name="currency_symbol">
                            <?php
                            $currencies = ['Rs.' => 'Rs. (PKR)', '$' => '$ (USD)', '€' => '€ (EUR)', '£' => '£ (GBP)', '₹' => '₹ (INR)'];
                            $currentCurrency = $settings['currency_symbol'] ?? 'Rs.';
                            foreach ($currencies as $symbol => $label):
                            ?>
                            <option value="<?php echo $symbol; ?>" <?php echo $symbol === $currentCurrency ? 'selected' : ''; ?>>
                                <?php echo $label; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label">Currency Position</label>
                        <select class="form-select" name="currency_position">
                            <option value="before" <?php echo ($settings['currency_position'] ?? 'before') === 'before' ? 'selected' : ''; ?>>Before (Rs. 100)</option>
                            <option value="after" <?php echo ($settings['currency_position'] ?? '') === 'after' ? 'selected' : ''; ?>>After (100 Rs.)</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label">Tax Rate (%)</label>
                        <input type="number" class="form-control" name="tax_rate" min="0" max="100" step="0.1"
                               value="<?php echo $settings['tax_rate'] ?? 0; ?>">
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label">Tax Name</label>
                        <input type="text" class="form-control" name="tax_name" 
                               value="<?php echo htmlspecialchars($settings['tax_name'] ?? 'Tax'); ?>" placeholder="GST, VAT, Tax">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i>Save Currency Settings
                </button>
            </form>
        </div>
    </div>
    
    <div class="col-lg-6">
        <!-- Invoice Settings -->
        <div class="settings-card">
            <h5><i class="bi bi-receipt"></i>Invoice Settings</h5>
            <form id="invoiceForm">
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label">Invoice Prefix</label>
                        <input type="text" class="form-control" name="invoice_prefix" 
                               value="<?php echo htmlspecialchars($settings['invoice_prefix'] ?? 'INV-'); ?>">
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label">Receipt Width</label>
                        <select class="form-select" name="receipt_width">
                            <option value="58mm" <?php echo ($settings['receipt_width'] ?? '80mm') === '58mm' ? 'selected' : ''; ?>>58mm (Mini)</option>
                            <option value="80mm" <?php echo ($settings['receipt_width'] ?? '80mm') === '80mm' ? 'selected' : ''; ?>>80mm (Standard)</option>
                            <option value="A4" <?php echo ($settings['receipt_width'] ?? '') === 'A4' ? 'selected' : ''; ?>>A4 (Full Page)</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Receipt Footer Text</label>
                    <input type="text" class="form-control" name="receipt_footer" 
                           value="<?php echo htmlspecialchars($settings['receipt_footer'] ?? 'Thank you for your purchase!'); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Low Stock Threshold</label>
                    <input type="number" class="form-control" name="low_stock_threshold" min="1"
                           value="<?php echo $settings['low_stock_threshold'] ?? 10; ?>">
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i>Save Invoice Settings
                </button>
            </form>
        </div>
        
        <!-- Backup & Restore -->
        <div class="settings-card">
            <h5><i class="bi bi-database"></i>Backup & Restore</h5>
            
            <div class="row mb-4">
                <div class="col-6">
                    <button class="btn btn-backup w-100 py-3" onclick="backupDatabase()">
                        <i class="bi bi-download me-2"></i>Backup Database
                    </button>
                    <small class="text-muted d-block mt-2 text-center">Download SQL file</small>
                </div>
                <div class="col-6">
                    <button class="btn btn-restore w-100 py-3" onclick="document.getElementById('restoreFile').click()">
                        <i class="bi bi-upload me-2"></i>Restore Database
                    </button>
                    <input type="file" id="restoreFile" accept=".sql" style="display:none" onchange="restoreDatabase(this)">
                    <small class="text-muted d-block mt-2 text-center">Upload SQL file</small>
                </div>
            </div>
            
            <?php if (!empty($backups)): ?>
            <h6 class="mb-3"><i class="bi bi-clock-history me-2"></i>Recent Backups</h6>
            <div class="backup-list">
                <?php foreach (array_slice($backups, 0, 5) as $backup): ?>
                <div class="backup-item">
                    <div>
                        <strong><?php echo $backup['name']; ?></strong><br>
                        <small class="text-muted">
                            <?php echo date('d M Y, h:i A', $backup['date']); ?> • 
                            <?php echo number_format($backup['size'] / 1024, 1); ?> KB
                        </small>
                    </div>
                    <a href="../backups/<?php echo $backup['name']; ?>" download class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-download"></i>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center text-muted py-3">
                <i class="bi bi-archive" style="font-size: 32px;"></i>
                <p class="mt-2 mb-0">No backups yet</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- System Info -->
        <div class="settings-card">
            <h5><i class="bi bi-info-circle"></i>System Information</h5>
            <table class="table table-sm mb-0">
                <tr><td><strong>PHP Version</strong></td><td><?php echo phpversion(); ?></td></tr>
                <tr><td><strong>MySQL Version</strong></td><td><?php echo $conn->server_info; ?></td></tr>
                <tr><td><strong>Server</strong></td><td><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></td></tr>
                <tr><td><strong>Database</strong></td><td><?php echo DB_NAME; ?></td></tr>
                <tr>
                    <td><strong>Total Products</strong></td>
                    <td><?php echo $conn->query("SELECT COUNT(*) as c FROM products")->fetch_assoc()['c']; ?></td>
                </tr>
                <tr>
                    <td><strong>Total Sales</strong></td>
                    <td><?php echo $conn->query("SELECT COUNT(*) as c FROM sales")->fetch_assoc()['c']; ?></td>
                </tr>
            </table>
        </div>
    </div>
</div>

<?php
$extraScripts = <<<'SCRIPT'
<script>
// Emoji picker
document.querySelectorAll('.emoji-option').forEach(option => {
    option.addEventListener('click', function() {
        document.querySelectorAll('.emoji-option').forEach(o => o.classList.remove('selected'));
        this.classList.add('selected');
        document.getElementById('shopLogo').value = this.dataset.emoji;
    });
});

// Save settings forms
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        await saveSettings(new FormData(this));
    });
});

async function saveSettings(formData) {
    try {
        const response = await fetch('../ajax/save_settings.php', { method: 'POST', body: formData });
        const data = await response.json();
        
        if (data.success) {
            showNotification(data.message, 'success');
        } else {
            showNotification(data.message, 'error');
        }
    } catch (error) {
        showNotification('Error saving settings', 'error');
    }
}

// Backup database
function backupDatabase() {
    showNotification('Creating backup...', 'info');
    
    // Create a hidden iframe for download
    const iframe = document.createElement('iframe');
    iframe.style.display = 'none';
    iframe.src = '../ajax/backup_database.php';
    document.body.appendChild(iframe);
    
    setTimeout(() => {
        document.body.removeChild(iframe);
        showNotification('Backup downloaded!', 'success');
        location.reload();
    }, 2000);
}

// Restore database
async function restoreDatabase(input) {
    if (!input.files.length) return;
    
    const file = input.files[0];
    
    if (!file.name.endsWith('.sql')) {
        showNotification('Please select a .sql file', 'error');
        return;
    }
    
    if (!confirm('⚠️ WARNING: This will overwrite your current database!\n\nAre you sure you want to restore from:\n' + file.name + '?')) {
        input.value = '';
        return;
    }
    
    const formData = new FormData();
    formData.append('backup_file', file);
    
    showNotification('Restoring database...', 'info');
    
    try {
        const response = await fetch('../ajax/restore_database.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification(data.message, 'success');
            setTimeout(() => location.reload(), 2000);
        } else {
            showNotification(data.message, 'error');
        }
    } catch (error) {
        showNotification('Error restoring database', 'error');
    }
    
    input.value = '';
}
</script>
SCRIPT;

require_once '../includes/footer.php';
?>
