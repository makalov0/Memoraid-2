<?php
// admin/pages/categories.php - Category Management
require_once '../config/database.php';
require_once 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

$message = '';
$message_type = '';

// Handle form submission
if ($_POST) {
    $name = $_POST['name'] ?? '';
    $name_lao = $_POST['name_lao'] ?? '';
    $description = $_POST['description'] ?? '';
    $description_lao = $_POST['description_lao'] ?? '';
    $icon_url = $_POST['icon_url'] ?? '';
    $background_image_url = $_POST['background_image_url'] ?? '';
    $color_code = $_POST['color_code'] ?? '#007bff';
    $display_order = $_POST['display_order'] ?? 1;
    
    if (isset($_POST['add_category'])) {
        try {
            $stmt = $db->prepare("INSERT INTO categories (name, name_lao, description, description_lao, icon_url, background_image_url, color_code, display_order, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())");
            $stmt->execute([$name, $name_lao, $description, $description_lao, $icon_url, $background_image_url, $color_code, $display_order]);
            $message = "Category added successfully!";
            $message_type = "success";
        } catch(PDOException $e) {
            $message = "Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
    
    if (isset($_POST['edit_category'])) {
        $id = $_POST['category_id'];
        try {
            $stmt = $db->prepare("UPDATE categories SET name = ?, name_lao = ?, description = ?, description_lao = ?, icon_url = ?, background_image_url = ?, color_code = ?, display_order = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$name, $name_lao, $description, $description_lao, $icon_url, $background_image_url, $color_code, $display_order, $id]);
            $message = "Category updated successfully!";
            $message_type = "success";
        } catch(PDOException $e) {
            $message = "Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// Handle delete action
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    try {
        // Check if category has flashcards or questions
        $stmt = $db->prepare("SELECT 
            (SELECT COUNT(*) FROM flashcards WHERE category_id = ?) as flashcard_count,
            (SELECT COUNT(*) FROM questions WHERE category_id = ?) as question_count
        ");
        $stmt->execute([$id, $id]);
        $counts = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($counts['flashcard_count'] > 0 || $counts['question_count'] > 0) {
            // Soft delete - just mark as inactive
            $stmt = $db->prepare("UPDATE categories SET is_active = 0, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Category deactivated successfully! (Contains " . ($counts['flashcard_count'] + $counts['question_count']) . " items)";
        } else {
            // Hard delete if no related data
            $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Category deleted successfully!";
        }
        $message_type = "success";
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $message_type = "danger";
    }
}

// Handle activate action
if (isset($_GET['activate']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    try {
        $stmt = $db->prepare("UPDATE categories SET is_active = 1, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Category activated successfully!";
        $message_type = "success";
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $message_type = "danger";
    }
}

// Get categories with counts
$stmt = $db->prepare("
    SELECT c.*, 
           COALESCE(c.total_flashcards, 0) as flashcard_count,
           COALESCE(c.total_questions, 0) as question_count
    FROM categories c 
    ORDER BY c.display_order ASC, c.created_at DESC
");
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Categories</li>
            </ol>
        </nav>
        <h1><i class="fas fa-folder-open"></i> Category Management</h1>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoryModal">
        <i class="fas fa-plus"></i> Add Category
    </button>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $message_type ?> alert-dismissible fade show">
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Categories Grid -->
<div class="row mb-4">
    <?php foreach ($categories as $category): ?>
    <div class="col-md-6 col-lg-4 mb-3">
        <div class="card h-100 <?= $category['is_active'] ? '' : 'border-secondary' ?>">
            <div class="card-header d-flex justify-content-between align-items-center" style="background-color: <?= htmlspecialchars($category['color_code']) ?>15; border-bottom: 2px solid <?= htmlspecialchars($category['color_code']) ?>;">
                <div class="d-flex align-items-center">
                    <?php if ($category['icon_url']): ?>
                        <img src="<?= htmlspecialchars($category['icon_url']) ?>" alt="Icon" style="width: 24px; height: 24px; margin-right: 8px;">
                    <?php else: ?>
                        <i class="fas fa-folder" style="color: <?= htmlspecialchars($category['color_code']) ?>; margin-right: 8px;"></i>
                    <?php endif; ?>
                    <span class="badge" style="background-color: <?= htmlspecialchars($category['color_code']) ?>;">
                        Order: <?= $category['display_order'] ?>
                    </span>
                </div>
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-ellipsis-v"></i>
                    </button>
                    <ul class="dropdown-menu">
                        <!-- FIXED: Use onclick with JavaScript function instead of href -->
                        <li><a class="dropdown-item" href="#" onclick="editCategory(<?= htmlspecialchars(json_encode($category)) ?>)" data-bs-toggle="modal" data-bs-target="#categoryModal"><i class="fas fa-edit"></i> Edit</a></li>
                        <?php if ($category['is_active']): ?>
                            <li><a class="dropdown-item text-warning" href="?delete=1&id=<?= $category['id'] ?>" onclick="return confirm('Are you sure?')"><i class="fas fa-eye-slash"></i> Deactivate</a></li>
                        <?php else: ?>
                            <li><a class="dropdown-item text-success" href="?activate=1&id=<?= $category['id'] ?>"><i class="fas fa-eye"></i> Activate</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="?delete=1&id=<?= $category['id'] ?>" onclick="return confirm('This will permanently delete the category. Are you sure?')"><i class="fas fa-trash"></i> Delete</a></li>
                    </ul>
                </div>
            </div>
            <div class="card-body">
                <h5 class="card-title">
                    <?= htmlspecialchars($category['name']) ?>
                    <?php if (!$category['is_active']): ?>
                        <small class="text-muted">(Inactive)</small>
                    <?php endif; ?>
                </h5>
                <p class="card-text text-muted mb-2"><?= htmlspecialchars($category['name_lao']) ?></p>
                
                <?php if ($category['description']): ?>
                    <p class="card-text small"><?= htmlspecialchars(substr($category['description'], 0, 100)) ?><?= strlen($category['description']) > 100 ? '...' : '' ?></p>
                <?php endif; ?>
                
                <div class="row text-center mt-3">
                    <div class="col-6">
                        <div class="text-primary">
                            <i class="fas fa-clone"></i>
                            <div class="fw-bold"><?= $category['flashcard_count'] ?></div>
                            <small class="text-muted">Flashcards</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="text-success">
                            <i class="fas fa-question-circle"></i>
                            <div class="fw-bold"><?= $category['question_count'] ?></div>
                            <small class="text-muted">Questions</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer text-center">
                <small class="text-muted">
                    Created: <?= date('M j, Y', strtotime($category['created_at'])) ?>
                    <?php if ($category['updated_at'] != $category['created_at']): ?>
                        <br>Updated: <?= date('M j, Y', strtotime($category['updated_at'])) ?>
                    <?php endif; ?>
                </small>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Categories Table (Alternative View) -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0"><i class="fas fa-table"></i> Categories Table View</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Color</th>
                        <th>Items</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $category): ?>
                    <tr class="<?= $category['is_active'] ? '' : 'table-secondary' ?>">
                        <td>
                            <span class="badge bg-primary"><?= $category['display_order'] ?></span>
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <?php if ($category['icon_url']): ?>
                                    <img src="<?= htmlspecialchars($category['icon_url']) ?>" alt="Icon" style="width: 20px; height: 20px; margin-right: 8px;">
                                <?php endif; ?>
                                <div>
                                    <strong><?= htmlspecialchars($category['name']) ?></strong>
                                    <br><small class="text-muted"><?= htmlspecialchars($category['name_lao']) ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php if ($category['description']): ?>
                                <?= htmlspecialchars(substr($category['description'], 0, 50)) ?><?= strlen($category['description']) > 50 ? '...' : '' ?>
                                <?php if ($category['description_lao']): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars(substr($category['description_lao'], 0, 30)) ?>...</small>
                                <?php endif; ?>
                            <?php else: ?>
                                <small class="text-muted">No description</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="color-preview" style="width: 20px; height: 20px; background-color: <?= htmlspecialchars($category['color_code']) ?>; border-radius: 3px; margin-right: 8px;"></div>
                                <code><?= htmlspecialchars($category['color_code']) ?></code>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-info me-1"><?= $category['flashcard_count'] ?> FC</span>
                            <span class="badge bg-success"><?= $category['question_count'] ?> Q</span>
                        </td>
                        <td>
                            <?php if ($category['is_active']): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-info" onclick="editCategory(<?= htmlspecialchars(json_encode($category)) ?>)" data-bs-toggle="modal" data-bs-target="#categoryModal">
                                <i class="fas fa-edit"></i>
                            </button>
                            <?php if ($category['is_active']): ?>
                                <a href="?delete=1&id=<?= $category['id'] ?>" class="btn btn-sm btn-warning" onclick="return confirm('Deactivate this category?')">
                                    <i class="fas fa-eye-slash"></i>
                                </a>
                            <?php else: ?>
                                <a href="?activate=1&id=<?= $category['id'] ?>" class="btn btn-sm btn-success">
                                    <i class="fas fa-eye"></i>
                                </a>
                            <?php endif; ?>
                            <a href="?delete=1&id=<?= $category['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this category permanently?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Category Modal -->
<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" id="categoryForm">
                <input type="hidden" name="category_id" id="category_id">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Add New Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Category Name (English)</label>
                                <input type="text" class="form-control" name="name" id="name" placeholder="Animals" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Category Name (Lao)</label>
                                <input type="text" class="form-control" name="name_lao" id="name_lao" placeholder="ສັດ" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Description (English)</label>
                                <textarea class="form-control" name="description" id="description" rows="3" placeholder="Learn animal names in Lao"></textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Description (Lao)</label>
                                <textarea class="form-control" name="description_lao" id="description_lao" rows="3" placeholder="ຮຽນຊື່ສັດເປັນພາສາລາວ"></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Icon URL</label>
                                <input type="url" class="form-control" name="icon_url" id="icon_url" placeholder="https://example.com/icon.png">
                                <small class="text-muted">Optional category icon</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Color Code</label>
                                <input type="color" class="form-control form-control-color" name="color_code" id="color_code" value="#007bff">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Display Order</label>
                                <input type="number" class="form-control" name="display_order" id="display_order" value="1" min="1" required>
                                <small class="text-muted">Lower numbers appear first</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Background Image URL</label>
                        <input type="url" class="form-control" name="background_image_url" id="background_image_url" placeholder="https://example.com/background.jpg">
                        <small class="text-muted">Optional background image for category</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_category" id="submitBtn" class="btn btn-primary">Add Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editCategory(category) {
    // Populate form fields
    document.getElementById('category_id').value = category.id;
    document.getElementById('name').value = category.name || '';
    document.getElementById('name_lao').value = category.name_lao || '';
    document.getElementById('description').value = category.description || '';
    document.getElementById('description_lao').value = category.description_lao || '';
    document.getElementById('icon_url').value = category.icon_url || '';
    document.getElementById('background_image_url').value = category.background_image_url || '';
    document.getElementById('color_code').value = category.color_code || '#007bff';
    document.getElementById('display_order').value = category.display_order || 1;
    
    // Update modal title and button
    document.getElementById('modalTitle').textContent = 'Edit Category';
    document.getElementById('submitBtn').textContent = 'Update Category';
    document.getElementById('submitBtn').name = 'edit_category';
    
    // Prevent the default link behavior
    return false;
}

// Reset form when modal is closed
document.getElementById('categoryModal').addEventListener('hidden.bs.modal', function () {
    document.getElementById('categoryForm').reset();
    document.getElementById('category_id').value = '';
    document.getElementById('modalTitle').textContent = 'Add New Category';
    document.getElementById('submitBtn').textContent = 'Add Category';
    document.getElementById('submitBtn').name = 'add_category';
    document.getElementById('color_code').value = '#007bff';
    document.getElementById('display_order').value = '1';
});

// Reset form when "Add Category" button is clicked
document.querySelector('[data-bs-target="#categoryModal"]').addEventListener('click', function() {
    // Reset form to add mode
    document.getElementById('categoryForm').reset();
    document.getElementById('category_id').value = '';
    document.getElementById('modalTitle').textContent = 'Add New Category';
    document.getElementById('submitBtn').textContent = 'Add Category';
    document.getElementById('submitBtn').name = 'add_category';
    document.getElementById('color_code').value = '#007bff';
    document.getElementById('display_order').value = '1';
});
</script>

<?php require_once 'includes/footer.php'; ?>