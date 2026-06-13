<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Require Admin role
require_role(1);

$error = '';
$success = '';
$current_admin_id = intval($_SESSION['user_id']);

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $error = 'Security verification failed.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            $name = clean($_POST['name'] ?? '');
            $username = clean($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $role_id = intval($_POST['role_id'] ?? 0);

            if (empty($name) || empty($username) || empty($password) || $role_id <= 0) {
                $error = 'Please fill in all fields.';
            } else {
                try {
                    // Check duplicate username
                    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
                    $stmt->execute([$username]);
                    if ($stmt->fetch()) {
                        $error = 'Username is already taken by another staff member.';
                    } else {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $db->prepare("INSERT INTO users (username, password, role_id, name) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$username, $hash, $role_id, $name]);
                        $success = "User account created successfully!";
                    }
                } catch (PDOException $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }
        } 
        
        elseif ($action === 'update') {
            $id = intval($_POST['id'] ?? 0);
            $name = clean($_POST['name'] ?? '');
            $username = clean($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $role_id = intval($_POST['role_id'] ?? 0);

            if ($id <= 0 || empty($name) || empty($username) || $role_id <= 0) {
                $error = 'Invalid input fields.';
            } else {
                try {
                    // Check duplicate username for other users
                    $stmt = $db->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
                    $stmt->execute([$username, $id]);
                    if ($stmt->fetch()) {
                        $error = 'Another account already uses this username.';
                    } else {
                        // Check if password was provided for update
                        if (!empty($password)) {
                            $hash = password_hash($password, PASSWORD_DEFAULT);
                            $stmt = $db->prepare("UPDATE users SET username = ?, password = ?, role_id = ?, name = ? WHERE id = ?");
                            $stmt->execute([$username, $hash, $role_id, $name, $id]);
                        } else {
                            $stmt = $db->prepare("UPDATE users SET username = ?, role_id = ?, name = ? WHERE id = ?");
                            $stmt->execute([$username, $role_id, $name, $id]);
                        }

                        // Update active session metadata if editing current logged-in user
                        if ($id === $current_admin_id) {
                            $_SESSION['name'] = $name;
                            $_SESSION['username'] = $username;
                            $_SESSION['role_id'] = $role_id;
                        }

                        $success = "User account updated successfully!";
                    }
                } catch (PDOException $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }
        } 
        
        elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id <= 0) {
                $error = 'Invalid user ID.';
            } elseif ($id === $current_admin_id) {
                $error = 'Security block: You cannot delete your own admin account while logged in!';
            } else {
                try {
                    $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$id]);
                    $success = 'User account deleted successfully!';
                } catch (PDOException $e) {
                    $error = 'Cannot delete user: ' . $e->getMessage();
                }
            }
        }
    }
}

// Fetch all users with roles
try {
    $users = $db->query("SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON u.role_id = r.id ORDER BY r.id ASC, u.id ASC")->fetchAll();
    $roles = $db->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll();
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
    <title>Manage Staff Users | Radhika Restaurant</title>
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
                <h1 class="h2 text-gold-accent" style="color: var(--gold-accent);">Manage Staff Users</h1>
                <button class="btn btn-gold btn-sm" data-bs-toggle="modal" data-bs-target="#createModal">
                    <i class="fa-solid fa-user-plus me-1"></i> Add Staff User
                </button>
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

            <!-- Users Catalog Table -->
            <div class="card bg-dark text-white border-secondary">
                <div class="card-header border-secondary">
                    <h5 class="m-0"><i class="fa-solid fa-users-cog me-2"></i> Employee Accounts</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-dark table-striped table-hover m-0 align-middle">
                            <thead>
                                <tr class="border-secondary text-white-50" style="font-size: 0.85rem;">
                                    <th class="ps-3" style="width: 10%;">ID</th>
                                    <th style="width: 35%;">Employee Name</th>
                                    <th style="width: 25%;">Username</th>
                                    <th style="width: 15%;">Role</th>
                                    <th class="text-center" style="width: 15%;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td class="ps-3"><?php echo $user['id']; ?></td>
                                        <td class="fw-bold text-white"><?php echo htmlspecialchars($user['name']); ?></td>
                                        <td class="text-warning"><?php echo htmlspecialchars($user['username']); ?></td>
                                        <td>
                                            <?php
                                            $role_badges = [
                                                'admin' => 'bg-danger text-light',
                                                'cashier' => 'bg-info text-white',
                                                'kitchen' => 'bg-warning text-dark'
                                            ];
                                            $badge_cls = $role_badges[$user['role_name']] ?? 'bg-secondary';
                                            ?>
                                            <span class="badge <?php echo $badge_cls; ?> text-uppercase"><?php echo htmlspecialchars($user['role_name']); ?></span>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex justify-content-center gap-2">
                                                <button class="btn btn-sm btn-outline-info" onclick='openEditModal(<?php echo json_encode($user); ?>)'><i class="fa-solid fa-user-edit"></i></button>
                                                <?php if ($user['id'] !== $current_admin_id): ?>
                                                    <button class="btn btn-sm btn-outline-danger" onclick="confirmDelete(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['name'], ENT_QUOTES); ?>')"><i class="fa-solid fa-user-xmark"></i></button>
                                                <?php else: ?>
                                                    <button class="btn btn-sm btn-outline-secondary" disabled title="Currently Logged In"><i class="fa-solid fa-lock"></i></button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Create User Modal -->
<div class="modal fade" id="createModal" tabindex="-1" aria-labelledby="createModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-gold" id="createModalLabel" style="color: var(--gold-accent);"><i class="fa-solid fa-user-plus me-2"></i>Add Staff Member</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="c_name" class="form-label text-white-50">Employee Full Name</label>
                        <input type="text" class="form-control" id="c_name" name="name" required placeholder="e.g. Ramesh Patel">
                    </div>
                    <div class="mb-3">
                        <label for="c_username" class="form-label text-white-50">Portal Username</label>
                        <input type="text" class="form-control" id="c_username" name="username" required placeholder="e.g. ramesh_patel" autocomplete="username">
                    </div>
                    <div class="mb-3">
                        <label for="c_password" class="form-label text-white-50">Password</label>
                        <input type="password" class="form-control" id="c_password" name="password" required placeholder="Minimum 6 characters" autocomplete="new-password">
                    </div>
                    <div class="mb-3">
                        <label for="c_role" class="form-label text-white-50">System Role</label>
                        <select class="form-select" id="c_role" name="role_id" required>
                            <option value="">Select Role...</option>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?php echo $r['id']; ?>"><?php echo htmlspecialchars(strtoupper($r['name'])); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gold btn-sm">Create Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-gold" id="editModalLabel" style="color: var(--gold-accent);"><i class="fa-solid fa-user-edit me-2"></i>Edit Staff User</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" id="edit-id" name="id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit-name" class="form-label text-white-50">Employee Full Name</label>
                        <input type="text" class="form-control" id="edit-name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit-username" class="form-label text-white-50">Username</label>
                        <input type="text" class="form-control" id="edit-username" name="username" required autocomplete="username">
                    </div>
                    <div class="mb-3">
                        <label for="edit-password" class="form-label text-white-50">New Password (Leave blank to keep current)</label>
                        <input type="password" class="form-control" id="edit-password" name="password" placeholder="Change password..." autocomplete="new-password">
                    </div>
                    <div class="mb-3">
                        <label for="edit-role" class="form-label text-white-50">System Role</label>
                        <select class="form-select" id="edit-role" name="role_id" required>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?php echo $r['id']; ?>"><?php echo htmlspecialchars(strtoupper($r['name'])); ?></option>
                            <?php endforeach; ?>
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

<!-- Delete User Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-danger" id="deleteModalLabel"><i class="fa-solid fa-user-xmark me-2"></i>Delete Staff Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" id="delete-id" name="id">
                <div class="modal-body">
                    <p>Are you sure you want to permanently delete staff account <strong id="delete-name" class="text-warning">Employee Name</strong>?</p>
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
function openEditModal(user) {
    document.getElementById('edit-id').value = user.id;
    document.getElementById('edit-name').value = user.name;
    document.getElementById('edit-username').value = user.username;
    document.getElementById('edit-role').value = user.role_id;
    document.getElementById('edit-password').value = ''; // clear password input field
    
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
