<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Require Admin role
require_role(1);

$error = '';
$success = '';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Check
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $error = 'Invalid security verification token.';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'create') {
            $name = clean($_POST['name'] ?? '');
            $sort_order = intval($_POST['sort_order'] ?? 0);
            
            if (empty($name)) {
                $error = 'Category name cannot be empty.';
            } else {
                try {
                    // Check duplicate name
                    $stmt = $db->prepare("SELECT id FROM categories WHERE name = ?");
                    $stmt->execute([$name]);
                    if ($stmt->fetch()) {
                        $error = 'A category with this name already exists.';
                    } else {
                        $stmt = $db->prepare("INSERT INTO categories (name, sort_order) VALUES (?, ?)");
                        $stmt->execute([$name, $sort_order]);
                        $success = "Category '{$name}' created successfully!";
                    }
                } catch (PDOException $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }
        } 
        
        elseif ($action === 'update') {
            $id = intval($_POST['id'] ?? 0);
            $name = clean($_POST['name'] ?? '');
            $sort_order = intval($_POST['sort_order'] ?? 0);
            
            if ($id <= 0 || empty($name)) {
                $error = 'Invalid input parameters.';
            } else {
                try {
                    // Check duplicate name for other categories
                    $stmt = $db->prepare("SELECT id FROM categories WHERE name = ? AND id != ?");
                    $stmt->execute([$name, $id]);
                    if ($stmt->fetch()) {
                        $error = 'Another category with this name already exists.';
                    } else {
                        $stmt = $db->prepare("UPDATE categories SET name = ?, sort_order = ? WHERE id = ?");
                        $stmt->execute([$name, $sort_order, $id]);
                        $success = "Category updated successfully!";
                    }
                } catch (PDOException $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }
        } 
        
        elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id <= 0) {
                $error = 'Invalid category ID.';
            } else {
                try {
                    // Delete category (ON DELETE CASCADE deletes menu items)
                    $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
                    $stmt->execute([$id]);
                    $success = 'Category and all its menu items deleted successfully!';
                } catch (PDOException $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }
        }
    }
}

// Fetch all categories with item counts
try {
    $stmt = $db->query("SELECT c.*, COUNT(m.id) AS item_count 
                        FROM categories c 
                        LEFT JOIN menu_items m ON c.id = m.category_id 
                        GROUP BY c.id 
                        ORDER BY c.sort_order ASC, c.name ASC");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database query failed: " . $e->getMessage());
}

$page_title = "Manage Categories";
$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories | Radhika Restaurant</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar Navigation -->
        <?php include_once 'sidebar.php'; ?>

        <!-- Main Content Area -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom border-secondary">
                <h1 class="h2 text-gold-accent" style="color: var(--gold-accent);">Manage Categories</h1>
            </div>

            <!-- Alerts -->
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show border-danger bg-dark text-light" role="alert">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show border-success bg-dark text-light" role="alert">
                    <i class="fa-solid fa-circle-check me-1"></i> <?php echo htmlspecialchars($success); ?>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Left: Create Category Form -->
                <div class="col-lg-4">
                    <div class="card bg-dark text-white border-secondary p-3">
                        <h5 class="text-gold-accent mb-3" style="color: var(--gold-accent);"><i class="fa-solid fa-plus-circle me-1"></i> Add New Category</h5>
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <input type="hidden" name="action" value="create">
                            
                            <div class="mb-3">
                                <label for="cat_name" class="form-label text-white-50">Category Name</label>
                                <input type="text" class="form-control" id="cat_name" name="name" placeholder="e.g. Gujarati, Fast Food" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="cat_sort" class="form-label text-white-50">Sort Order</label>
                                <input type="number" class="form-control" id="cat_sort" name="sort_order" value="0" min="0">
                                <small class="text-white-50 small">Lower numbers appear first on the menu.</small>
                            </div>
                            
                            <button type="submit" class="btn btn-gold w-100 mt-2">Create Category</button>
                        </form>
                    </div>
                </div>

                <!-- Right: Categories List Table -->
                <div class="col-lg-8">
                    <div class="card bg-dark text-white border-secondary">
                        <div class="card-header border-secondary">
                            <h5 class="m-0"><i class="fa-solid fa-list-ul me-2"></i> Category Catalog</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-dark table-striped table-hover m-0 align-middle">
                                    <thead>
                                        <tr class="border-secondary text-white-50" style="font-size: 0.85rem;">
                                            <th class="ps-3" style="width: 10%;">ID</th>
                                            <th style="width: 45%;">Name</th>
                                            <th style="width: 15%;">Sort Order</th>
                                            <th style="width: 15%;">Menu Items</th>
                                            <th class="text-center" style="width: 15%;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($categories)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-white-50 py-4">No categories configured yet.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($categories as $cat): ?>
                                                <tr>
                                                    <td class="ps-3"><?php echo $cat['id']; ?></td>
                                                    <td class="fw-bold text-white"><?php echo htmlspecialchars($cat['name']); ?></td>
                                                    <td><?php echo $cat['sort_order']; ?></td>
                                                    <td><span class="badge bg-secondary"><?php echo $cat['item_count']; ?> items</span></td>
                                                    <td class="text-center">
                                                        <div class="d-flex justify-content-center gap-2">
                                                            <button class="btn btn-sm btn-outline-info" onclick="openEditModal(<?php echo $cat['id']; ?>, '<?php echo htmlspecialchars($cat['name'], ENT_QUOTES); ?>', <?php echo $cat['sort_order']; ?>)"><i class="fa-solid fa-pen"></i></button>
                                                            <button class="btn btn-sm btn-outline-danger" onclick="confirmDelete(<?php echo $cat['id']; ?>, '<?php echo htmlspecialchars($cat['name'], ENT_QUOTES); ?>', <?php echo $cat['item_count']; ?>)"><i class="fa-solid fa-trash"></i></button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Edit Category Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-gold" id="editModalLabel" style="color: var(--gold-accent);"><i class="fa-solid fa-pen me-2"></i>Edit Category</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" id="edit-id" name="id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit-name" class="form-label text-white-50">Category Name</label>
                        <input type="text" class="form-control" id="edit-name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit-sort" class="form-label text-white-50">Sort Order</label>
                        <input type="number" class="form-control" id="edit-sort" name="sort_order" min="0">
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gold btn-sm">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-danger" id="deleteModalLabel"><i class="fa-solid fa-circle-exclamation me-2"></i>Warning: Delete Category</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" id="delete-id" name="id">
                <div class="modal-body">
                    <p>Are you sure you want to delete category <strong id="delete-name" class="text-warning">Category Name</strong>?</p>
                    <div class="alert alert-danger bg-danger bg-opacity-15 border-danger small text-light mb-0">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i>
                        <strong>CRITICAL WARNING:</strong> This category contains <strong id="delete-count">X</strong> menu items. Deleting it will permanently delete <strong>ALL</strong> associated menu items! This action is irreversible.
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm">Permanently Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
function openEditModal(id, name, sortOrder) {
    document.getElementById('edit-id').value = id;
    document.getElementById('edit-name').value = name;
    document.getElementById('edit-sort').value = sortOrder;
    
    const modal = new bootstrap.Modal(document.getElementById('editModal'));
    modal.show();
}

function confirmDelete(id, name, itemCount) {
    document.getElementById('delete-id').value = id;
    document.getElementById('delete-name').textContent = name;
    document.getElementById('delete-count').textContent = itemCount;
    
    const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
    modal.show();
}
</script>
</body>
</html>
