<?php
/**
 * Suppliers Management Page
 * QuickPOS - Point of Sale System
 */

$pageTitle = 'Suppliers';
$currentPage = 'suppliers';
require_once '../includes/header.php';
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-truck me-2"></i>All Suppliers</span>
        <button class="btn btn-primary btn-sm" onclick="openSupplierModal()">
            <i class="bi bi-plus-circle me-1"></i>Add Supplier
        </button>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th width="50">#</th>
                    <th>Company Name</th>
                    <th>Contact Person</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Address</th>
                    <th width="120">Actions</th>
                </tr>
            </thead>
            <tbody id="suppliersTable">
                <?php
                $suppliers = $conn->query("SELECT * FROM suppliers WHERE status = 'active' ORDER BY company_name");
                $i = 0;
                while ($s = $suppliers->fetch_assoc()):
                    $i++;
                ?>
                <tr>
                    <td><?php echo $i; ?></td>
                    <td><strong><?php echo htmlspecialchars($s['company_name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($s['contact_person'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($s['phone'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($s['email'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($s['address'] ?? '-'); ?></td>
                    <td>
                        <button class="btn btn-action edit" onclick='editSupplier(<?php echo json_encode($s); ?>)'><i class="bi bi-pencil"></i></button>
                        <button class="btn btn-action delete" onclick="deleteSupplier(<?php echo $s['id']; ?>)"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Supplier Modal -->
<div class="modal fade" id="supplierModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="supplierModalTitle">Add Supplier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="supplierForm">
                <div class="modal-body">
                    <input type="hidden" id="supplierId" name="id">
                    <div class="mb-3">
                        <label class="form-label">Company Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="companyName" name="company_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contact Person</label>
                        <input type="text" class="form-control" id="contactPerson" name="contact_person">
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control" id="supplierPhone" name="phone">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" id="supplierEmail" name="email">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea class="form-control" id="supplierAddress" name="address" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extraScripts = <<<'SCRIPT'
<script>
const supplierModal = new bootstrap.Modal(document.getElementById('supplierModal'));

function openSupplierModal() {
    document.getElementById('supplierModalTitle').textContent = 'Add Supplier';
    document.getElementById('supplierForm').reset();
    document.getElementById('supplierId').value = '';
    supplierModal.show();
}

function editSupplier(s) {
    document.getElementById('supplierModalTitle').textContent = 'Edit Supplier';
    document.getElementById('supplierId').value = s.id;
    document.getElementById('companyName').value = s.company_name;
    document.getElementById('contactPerson').value = s.contact_person || '';
    document.getElementById('supplierPhone').value = s.phone || '';
    document.getElementById('supplierEmail').value = s.email || '';
    document.getElementById('supplierAddress').value = s.address || '';
    supplierModal.show();
}

document.getElementById('supplierForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    try {
        const response = await fetch('../ajax/save_supplier.php', { method: 'POST', body: formData });
        const data = await response.json();
        
        if (data.success) {
            showNotification(data.message, 'success');
            location.reload();
        } else {
            showNotification(data.message, 'error');
        }
    } catch (error) {
        showNotification('Error saving supplier', 'error');
    }
});

async function deleteSupplier(id) {
    if (!confirm('Delete this supplier?')) return;
    
    try {
        const response = await fetch('../ajax/delete_supplier.php?id=' + id);
        const data = await response.json();
        
        if (data.success) {
            showNotification(data.message, 'success');
            location.reload();
        } else {
            showNotification(data.message, 'error');
        }
    } catch (error) {
        showNotification('Error deleting supplier', 'error');
    }
}
</script>
SCRIPT;

require_once '../includes/footer.php';
?>
