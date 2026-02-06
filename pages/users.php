<?php
/**
 * User Management Page (Admin Only)
 * QuickPOS - Point of Sale System
 */

$pageTitle = 'Users';
$currentPage = 'users';
require_once '../includes/header.php';

// Admin only
if (!isAdmin()) {
    header('Location: dashboard.php');
    exit;
}
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-people me-2"></i>All Users</span>
        <button class="btn btn-primary btn-sm" onclick="openUserModal()">
            <i class="bi bi-plus-circle me-1"></i>Add User
        </button>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th width="50">#</th>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Last Login</th>
                    <th width="120">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $users = $conn->query("SELECT * FROM users ORDER BY id");
                $i = 0;
                while ($u = $users->fetch_assoc()):
                    $i++;
                ?>
                <tr>
                    <td><?php echo $i; ?></td>
                    <td><strong><?php echo htmlspecialchars($u['username']); ?></strong></td>
                    <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($u['email'] ?? '-'); ?></td>
                    <td><span class="badge <?php echo $u['role'] === 'admin' ? 'bg-primary' : 'bg-secondary'; ?>"><?php echo ucfirst($u['role']); ?></span></td>
                    <td><span class="badge <?php echo $u['status'] === 'active' ? 'bg-success' : 'bg-danger'; ?>"><?php echo ucfirst($u['status']); ?></span></td>
                    <td><?php echo $u['last_login'] ? formatDateTime($u['last_login']) : 'Never'; ?></td>
                    <td>
                        <button class="btn btn-action edit" onclick='editUser(<?php echo json_encode($u); ?>)'><i class="bi bi-pencil"></i></button>
                        <?php if ($u['id'] != getCurrentUserId()): ?>
                        <button class="btn btn-action delete" onclick="toggleUser(<?php echo $u['id']; ?>, '<?php echo $u['status']; ?>')">
                            <i class="bi bi-<?php echo $u['status'] === 'active' ? 'x-circle' : 'check-circle'; ?>"></i>
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- User Modal -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="userModalTitle">Add User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="userForm">
                <div class="modal-body">
                    <input type="hidden" id="userId" name="id">
                    <div class="mb-3">
                        <label class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="username" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="fullName" name="full_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" id="userEmail" name="email">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password <span class="text-danger" id="pwdRequired">*</span></label>
                        <input type="password" class="form-control" id="password" name="password">
                        <small class="text-muted" id="pwdHint" style="display:none;">Leave blank to keep current password</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select class="form-select" id="role" name="role" required>
                            <option value="cashier">Cashier</option>
                            <option value="admin">Admin</option>
                        </select>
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
const userModal = new bootstrap.Modal(document.getElementById('userModal'));

function openUserModal() {
    document.getElementById('userModalTitle').textContent = 'Add User';
    document.getElementById('userForm').reset();
    document.getElementById('userId').value = '';
    document.getElementById('password').required = true;
    document.getElementById('pwdRequired').style.display = '';
    document.getElementById('pwdHint').style.display = 'none';
    userModal.show();
}

function editUser(u) {
    document.getElementById('userModalTitle').textContent = 'Edit User';
    document.getElementById('userId').value = u.id;
    document.getElementById('username').value = u.username;
    document.getElementById('fullName').value = u.full_name;
    document.getElementById('userEmail').value = u.email || '';
    document.getElementById('role').value = u.role;
    document.getElementById('password').value = '';
    document.getElementById('password').required = false;
    document.getElementById('pwdRequired').style.display = 'none';
    document.getElementById('pwdHint').style.display = '';
    userModal.show();
}

document.getElementById('userForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    try {
        const response = await fetch('../ajax/save_user.php', { method: 'POST', body: formData });
        const data = await response.json();
        
        if (data.success) {
            showNotification(data.message, 'success');
            location.reload();
        } else {
            showNotification(data.message, 'error');
        }
    } catch (error) {
        showNotification('Error saving user', 'error');
    }
});

async function toggleUser(id, currentStatus) {
    const action = currentStatus === 'active' ? 'deactivate' : 'activate';
    if (!confirm(`${action.charAt(0).toUpperCase() + action.slice(1)} this user?`)) return;
    
    try {
        const response = await fetch('../ajax/toggle_user.php?id=' + id);
        const data = await response.json();
        
        if (data.success) {
            showNotification(data.message, 'success');
            location.reload();
        } else {
            showNotification(data.message, 'error');
        }
    } catch (error) {
        showNotification('Error updating user', 'error');
    }
}
</script>
SCRIPT;

require_once '../includes/footer.php';
?>
