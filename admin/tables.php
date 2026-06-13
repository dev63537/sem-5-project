<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Require Admin role
require_role(1);

$error = '';
$success = '';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $error = 'Invalid security verification token.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            $table_number = clean($_POST['table_number'] ?? '');
            $status = clean($_POST['status'] ?? 'active');

            if (empty($table_number)) {
                $error = 'Table label/number cannot be empty.';
            } else {
                try {
                    // Check duplicate
                    $stmt = $db->prepare("SELECT id FROM tables WHERE table_number = ?");
                    $stmt->execute([$table_number]);
                    if ($stmt->fetch()) {
                        $error = 'A table with this number already exists.';
                    } else {
                        $stmt = $db->prepare("INSERT INTO tables (table_number, status) VALUES (?, ?)");
                        $stmt->execute([$table_number, $status]);
                        $success = "{$table_number} added successfully!";
                    }
                } catch (PDOException $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }
        } 
        
        elseif ($action === 'update') {
            $id = intval($_POST['id'] ?? 0);
            $table_number = clean($_POST['table_number'] ?? '');
            $status = clean($_POST['status'] ?? 'active');

            if ($id <= 0 || empty($table_number)) {
                $error = 'Invalid input parameters.';
            } else {
                try {
                    // Check duplicate for other tables
                    $stmt = $db->prepare("SELECT id FROM tables WHERE table_number = ? AND id != ?");
                    $stmt->execute([$table_number, $id]);
                    if ($stmt->fetch()) {
                        $error = 'Another table with this label already exists.';
                    } else {
                        $stmt = $db->prepare("UPDATE tables SET table_number = ?, status = ? WHERE id = ?");
                        $stmt->execute([$table_number, $status, $id]);
                        $success = "Table configuration updated!";
                    }
                } catch (PDOException $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }
        } 
        
        elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id <= 0) {
                $error = 'Invalid table ID.';
            } else {
                try {
                    // Check if table has active orders
                    $stmt = $db->prepare("SELECT id FROM orders WHERE table_id = ? AND status NOT IN ('Completed', 'Rejected')");
                    $stmt->execute([$id]);
                    if ($stmt->fetch()) {
                        $error = 'Cannot delete table with active pending/preparing orders. Please complete or reject the orders first.';
                    } else {
                        $stmt = $db->prepare("DELETE FROM tables WHERE id = ?");
                        $stmt->execute([$id]);
                        $success = 'Table deleted successfully!';
                    }
                } catch (PDOException $e) {
                    $error = 'Cannot delete table. It might have historical order logs. Set status to Inactive instead.';
                }
            }
        }
    }
}

// Fetch all tables
try {
    $tables = $db->query("SELECT * FROM tables ORDER BY id ASC")->fetchAll();
} catch (PDOException $e) {
    die("Database query failed: " . $e->getMessage());
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Tables | Radhika Restaurant</title>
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
                <h1 class="h2 text-gold-accent" style="color: var(--gold-accent);">Manage Tables</h1>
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
                <!-- Left: Create Table Form -->
                <div class="col-lg-4">
                    <div class="card bg-dark text-white border-secondary p-3">
                        <h5 class="text-gold-accent mb-3" style="color: var(--gold-accent);"><i class="fa-solid fa-plus-circle me-1"></i> Add New Table</h5>
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <input type="hidden" name="action" value="create">
                            
                            <div class="mb-3">
                                <label for="t_number" class="form-label text-white-50">Table Number / Label</label>
                                <input type="text" class="form-control" id="t_number" name="table_number" placeholder="e.g. Table 16" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="t_status" class="form-label text-white-50">Status</label>
                                <select class="form-select" id="t_status" name="status">
                                    <option value="active">Active (QR scans enabled)</option>
                                    <option value="inactive">Inactive (QR scans disabled)</option>
                                </select>
                            </div>
                            
                            <button type="submit" class="btn btn-gold w-100 mt-2">Create Table</button>
                        </form>
                    </div>
                </div>

                <!-- Right: Tables List -->
                <div class="col-lg-8">
                    <div class="card bg-dark text-white border-secondary">
                        <div class="card-header border-secondary d-flex align-items-center justify-content-between">
                            <h5 class="m-0"><i class="fa-solid fa-table me-2"></i> Table Grid</h5>
                            <a href="qrcodes.php" class="btn btn-xs btn-outline-gold py-1 px-2 text-decoration-none"><i class="fa-solid fa-qrcode me-1"></i> Generate QR Sheet</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-dark table-striped table-hover m-0 align-middle">
                                    <thead>
                                        <tr class="border-secondary text-white-50" style="font-size: 0.85rem;">
                                            <th class="ps-3" style="width: 15%;">ID</th>
                                            <th style="width: 45%;">Table Label</th>
                                            <th style="width: 20%;">Status</th>
                                            <th class="text-center" style="width: 20%;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($tables)): ?>
                                            <tr>
                                                <td colspan="4" class="text-center text-white-50 py-4">No tables configured.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($tables as $t): ?>
                                                <tr>
                                                    <td class="ps-3"><?php echo $t['id']; ?></td>
                                                    <td class="fw-bold text-white"><i class="fa-solid fa-chair me-2 text-white-50"></i><?php echo htmlspecialchars($t['table_number']); ?></td>
                                                    <td>
                                                        <?php if ($t['status'] === 'active'): ?>
                                                            <span class="badge bg-success text-dark">Active</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-danger">Inactive</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <div class="d-flex justify-content-center gap-2">
                                                            <button class="btn btn-sm btn-outline-info" onclick="openEditModal(<?php echo $t['id']; ?>, '<?php echo htmlspecialchars($t['table_number'], ENT_QUOTES); ?>', '<?php echo $t['status']; ?>')"><i class="fa-solid fa-pen"></i></button>
                                                            <button class="btn btn-sm btn-outline-danger" onclick="confirmDelete(<?php echo $t['id']; ?>, '<?php echo htmlspecialchars($t['table_number'], ENT_QUOTES); ?>')"><i class="fa-solid fa-trash"></i></button>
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

<!-- Edit Table Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-gold" id="editModalLabel" style="color: var(--gold-accent);"><i class="fa-solid fa-pen me-2"></i>Edit Table</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" id="edit-id" name="id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit-number" class="form-label text-white-50">Table Number / Label</label>
                        <input type="text" class="form-control" id="edit-number" name="table_number" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit-status" class="form-label text-white-50">Status</label>
                        <select class="form-select" id="edit-status" name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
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
                <h5 class="modal-title text-danger" id="deleteModalLabel"><i class="fa-solid fa-trash me-2"></i>Delete Table</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" id="delete-id" name="id">
                <div class="modal-body">
                    <p>Are you sure you want to permanently delete <strong id="delete-name" class="text-warning">Table Number</strong>?</p>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm">Confirm Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
function openEditModal(id, number, status) {
    document.getElementById('edit-id').value = id;
    document.getElementById('edit-number').value = number;
    document.getElementById('edit-status').value = status;
    
    const modal = new bootstrap.Modal(document.getElementById('editModal'));
    modal.show();
}

function confirmDelete(id, name) {
    document.getElementById('delete-id').value = id;
    document.getElementById('delete-name').textContent = name;
    
    const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
    modal.show();
}
</script>
</body>
</html>
