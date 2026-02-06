<?php
/**
 * Categories Management Page
 * QuickPOS - Point of Sale System
 */

$pageTitle = 'Categories';
$currentPage = 'categories';
require_once '../includes/header.php';
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-tags me-2"></i>All Categories</span>
        <button class="btn btn-primary btn-sm" onclick="openCategoryModal()">
            <i class="bi bi-plus-circle me-1"></i>Add Category
        </button>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th width="50">#</th>
                    <th>Category Name</th>
                    <th>Description</th>
                    <th class="text-center">Products</th>
                    <th>Status</th>
                    <th width="120">Actions</th>
                </tr>
            </thead>
            <tbody id="categoriesTable">
                <?php
                $categories = $conn->query("SELECT c.*, 
                    (SELECT COUNT(*) FROM products WHERE category_id = c.id) as product_count 
                    FROM categories c ORDER BY c.name");
                
                $i = 0;
                while ($cat = $categories->fetch_assoc()):
                    $i++;
                ?>
                <tr>
                    <td><?php echo $i; ?></td>
                    <td><strong><?php echo htmlspecialchars($cat['name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($cat['description'] ?? '-'); ?></td>
                    <td class="text-center"><span class="badge bg-primary"><?php echo $cat['product_count']; ?></span></td>
                    <td>
                        <span class="badge <?php echo $cat['status'] === 'active' ? 'bg-success' : 'bg-secondary'; ?>">
                            <?php echo ucfirst($cat['status']); ?>
                        </span>
                    </td>
                    <td>
                        <button class="btn btn-action edit" onclick="editCategory(<?php echo $cat['id']; ?>, '<?php echo addslashes($cat['name']); ?>', '<?php echo addslashes($cat['description'] ?? ''); ?>')">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <button class="btn btn-action delete" onclick="deleteCategory(<?php echo $cat['id']; ?>, '<?php echo addslashes($cat['name']); ?>')">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Category Modal -->
<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="categoryModalTitle">Add Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="categoryForm" method="POST" action="../ajax/save_category.php">
                <div class="modal-body">
                    <input type="hidden" id="categoryId" name="id">
                    <div class="mb-3">
                        <label class="form-label">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="categoryName" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" id="categoryDescription" name="description" rows="3"></textarea>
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
const categoryModal = new bootstrap.Modal(document.getElementById('categoryModal'));

function openCategoryModal() {
    document.getElementById('categoryModalTitle').textContent = 'Add Category';
    document.getElementById('categoryForm').reset();
    document.getElementById('categoryId').value = '';
    categoryModal.show();
}

function editCategory(id, name, description) {
    document.getElementById('categoryModalTitle').textContent = 'Edit Category';
    document.getElementById('categoryId').value = id;
    document.getElementById('categoryName').value = name;
    document.getElementById('categoryDescription').value = description;
    categoryModal.show();
}

document.getElementById('categoryForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    try {
        const response = await fetch('../ajax/save_category.php', { method: 'POST', body: formData });
        const data = await response.json();
        
        if (data.success) {
            showNotification(data.message, 'success');
            location.reload();
        } else {
            showNotification(data.message, 'error');
        }
    } catch (error) {
        showNotification('Error saving category', 'error');
    }
});

async function deleteCategory(id, name) {
    if (!confirm(`Delete category "${name}"?`)) return;
    
    try {
        const response = await fetch('../ajax/delete_category.php?id=' + id);
        const data = await response.json();
        
        if (data.success) {
            showNotification(data.message, 'success');
            location.reload();
        } else {
            showNotification(data.message, 'error');
        }
    } catch (error) {
        showNotification('Error deleting category', 'error');
    }
}
</script>
SCRIPT;

require_once '../includes/footer.php';
?>
