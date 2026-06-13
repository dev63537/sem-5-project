<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Require Admin role
require_role(1);

$error = '';
$success = '';
$uploads_dir = __DIR__ . '/../assets/images/uploads';

// Image compression & resizing helper function
function processAndSaveImage($file, $target_dir) {
    $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($file['type'], $allowed_mimes)) {
        throw new Exception("Invalid file type. Only JPG, PNG, and WEBP files are allowed.");
    }

    $extension = 'webp'; // Force webp conversion for extreme optimization
    $filename = uniqid('dish_', true) . '.' . $extension;
    $target_path = $target_dir . '/' . $filename;

    // Check if GD library is available
    if (!function_exists('imagecreatefromjpeg')) {
        // Fallback: move file directly if GD is missing
        $fallback_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('dish_fb_', true) . '.' . $fallback_ext;
        $target_path = $target_dir . '/' . $filename;
        if (move_uploaded_file($file['tmp_name'], $target_path)) {
            return '/assets/images/uploads/' . $filename;
        } else {
            throw new Exception("Failed to upload file to target directory.");
        }
    }

    // Load original image based on mime type
    switch ($file['type']) {
        case 'image/jpeg':
            $src = imagecreatefromjpeg($file['tmp_name']);
            break;
        case 'image/png':
            $src = imagecreatefrompng($file['tmp_name']);
            break;
        case 'image/webp':
            $src = imagecreatefromwebp($file['tmp_name']);
            break;
        default:
            throw new Exception("Unsupported mime type.");
    }

    if (!$src) {
        throw new Exception("Could not process uploaded image structure.");
    }

    $orig_w = imagesx($src);
    $orig_h = imagesy($src);

    // Limit maximum dimension to 600px for menu thumbnails
    $max_dim = 600;
    if ($orig_w > $max_dim || $orig_h > $max_dim) {
        if ($orig_w > $orig_h) {
            $new_w = $max_dim;
            $new_h = intval(($orig_h / $orig_w) * $max_dim);
        } else {
            $new_h = $max_dim;
            $new_w = intval(($orig_w / $orig_h) * $max_dim);
        }
    } else {
        $new_w = $orig_w;
        $new_h = $orig_h;
    }

    // Create target canvas
    $dst = imagecreatetruecolor($new_w, $new_h);

    // Keep transparency alpha channel for PNG/WEBP
    imagealphablending($dst, false);
    imagesavealpha($dst, true);

    // Resample original image onto new canvas
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $new_w, $new_h, $orig_w, $orig_h);

    // Save as WEBP at 80% compression quality
    if (!imagewebp($dst, $target_path, 80)) {
        throw new Exception("Failed to write compressed WEBP image to folder.");
    }

    // Free resources
    imagedestroy($src);
    imagedestroy($dst);

    return '/assets/images/uploads/' . $filename;
}

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $error = 'Invalid security token.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            $name = clean($_POST['name'] ?? '');
            $category_id = intval($_POST['category_id'] ?? 0);
            $price = floatval($_POST['price'] ?? 0.00);
            $description = clean($_POST['description'] ?? '');
            $is_veg = isset($_POST['is_veg']) ? 1 : 0;
            $is_featured = isset($_POST['is_featured']) ? 1 : 0;
            $is_available = isset($_POST['is_available']) ? 1 : 0;

            if (empty($name) || $category_id <= 0 || $price <= 0) {
                $error = 'Please fill in name, category, and a valid positive price.';
            } elseif (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                $error = 'Image upload is required for menu items.';
            } else {
                try {
                    // Save and compress image
                    $image_path = processAndSaveImage($_FILES['image'], $uploads_dir);

                    // Insert to database
                    $stmt = $db->prepare("INSERT INTO menu_items (category_id, name, description, price, image_path, is_available, is_veg, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$category_id, $name, $description, $price, $image_path, $is_available, $is_veg, $is_featured]);

                    $success = "Menu item '{$name}' created successfully!";
                } catch (Exception $e) {
                    $error = 'Error: ' . $e->getMessage();
                }
            }
        } 
        
        elseif ($action === 'update') {
            $id = intval($_POST['id'] ?? 0);
            $name = clean($_POST['name'] ?? '');
            $category_id = intval($_POST['category_id'] ?? 0);
            $price = floatval($_POST['price'] ?? 0.00);
            $description = clean($_POST['description'] ?? '');
            $is_veg = isset($_POST['is_veg']) ? 1 : 0;
            $is_featured = isset($_POST['is_featured']) ? 1 : 0;
            $is_available = isset($_POST['is_available']) ? 1 : 0;

            if ($id <= 0 || empty($name) || $category_id <= 0 || $price <= 0) {
                $error = 'Invalid inputs provided.';
            } else {
                try {
                    // Fetch existing image path
                    $stmt = $db->prepare("SELECT image_path FROM menu_items WHERE id = ?");
                    $stmt->execute([$id]);
                    $existing_item = $stmt->fetch();
                    $image_path = $existing_item['image_path'] ?? '';

                    // Check if new image uploaded
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        // Delete old file if exists
                        if (!empty($image_path) && file_exists(__DIR__ . '/..' . $image_path) && strpos($image_path, 'placeholder') === false) {
                            @unlink(__DIR__ . '/..' . $image_path);
                        }
                        // Compress new image
                        $image_path = processAndSaveImage($_FILES['image'], $uploads_dir);
                    }

                    // Update query
                    $stmt = $db->prepare("UPDATE menu_items SET category_id = ?, name = ?, description = ?, price = ?, image_path = ?, is_available = ?, is_veg = ?, is_featured = ? WHERE id = ?");
                    $stmt->execute([$category_id, $name, $description, $price, $image_path, $is_available, $is_veg, $is_featured, $id]);

                    $success = "Menu item updated successfully!";
                } catch (Exception $e) {
                    $error = 'Update error: ' . $e->getMessage();
                }
            }
        } 
        
        elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id <= 0) {
                $error = 'Invalid menu item ID.';
            } else {
                try {
                    // Fetch image path to delete file from disk
                    $stmt = $db->prepare("SELECT image_path FROM menu_items WHERE id = ?");
                    $stmt->execute([$id]);
                    $item = $stmt->fetch();
                    
                    if ($item) {
                        $image_path = $item['image_path'];
                        if (!empty($image_path) && file_exists(__DIR__ . '/..' . $image_path) && strpos($image_path, 'placeholder') === false) {
                            @unlink(__DIR__ . '/..' . $image_path);
                        }
                    }

                    $stmt = $db->prepare("DELETE FROM menu_items WHERE id = ?");
                    $stmt->execute([$id]);
                    $success = 'Menu item deleted successfully!';
                } catch (PDOException $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }
        }
    }
}

// Fetch categories for select dropdown
$categories = $db->query("SELECT * FROM categories ORDER BY sort_order ASC, name ASC")->fetchAll();

// Fetch all menu items
$stmt = $db->query("SELECT m.*, c.name AS category_name FROM menu_items m JOIN categories c ON m.category_id = c.id ORDER BY c.sort_order ASC, m.name ASC");
$menu_items = $stmt->fetchAll();

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Menu Items | Radhika Restaurant</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .menu-thumb {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid rgba(255,255,255,0.1);
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar Navigation -->
        <?php include_once 'sidebar.php'; ?>

        <!-- Main Content Area -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom border-secondary">
                <h1 class="h2 text-gold-accent" style="color: var(--gold-accent);">Manage Menu Items</h1>
                <button class="btn btn-gold btn-sm" data-bs-toggle="modal" data-bs-target="#createModal">
                    <i class="fa-solid fa-plus-circle me-1"></i> Add New Dish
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

            <!-- Menu Table -->
            <div class="card bg-dark text-white border-secondary">
                <div class="card-header border-secondary">
                    <h5 class="m-0"><i class="fa-solid fa-bowl-food me-2"></i> Menu Catalog</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-dark table-striped table-hover m-0 align-middle">
                            <thead>
                                <tr class="border-secondary text-white-50" style="font-size: 0.85rem;">
                                    <th class="ps-3" style="width: 8%;">Photo</th>
                                    <th style="width: 22%;">Name</th>
                                    <th style="width: 15%;">Category</th>
                                    <th style="width: 10%;">Price</th>
                                    <th style="width: 10%;">Type</th>
                                    <th style="width: 10%;">Status</th>
                                    <th style="width: 10%;">Featured</th>
                                    <th class="text-center" style="width: 15%;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($menu_items)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-white-50 py-4">No menu items configured. Click "Add New Dish" to begin seeding your menu.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($menu_items as $item): ?>
                                        <tr>
                                            <td class="ps-3">
                                                <img src="<?php echo htmlspecialchars($item['image_path']); ?>" 
                                                     class="menu-thumb" alt="dish" 
                                                     onerror="this.src='/assets/images/placeholder.jpg';">
                                            </td>
                                            <td>
                                                <strong class="text-white"><?php echo htmlspecialchars($item['name']); ?></strong>
                                                <div class="text-white-50 small text-truncate" style="max-width: 220px;"><?php echo htmlspecialchars($item['description']); ?></div>
                                            </td>
                                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($item['category_name']); ?></span></td>
                                            <td class="fw-bold">₹<?php echo number_format($item['price'], 2); ?></td>
                                            <td>
                                                <?php if ($item['is_veg']): ?>
                                                    <span class="badge-veg">Veg</span>
                                                <?php else: ?>
                                                    <span class="badge-nonveg">Egg/Non-Veg</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($item['is_available']): ?>
                                                    <span class="badge bg-success text-dark">In Stock</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Sold Out</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($item['is_featured']): ?>
                                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-star"></i> Featured</span>
                                                <?php else: ?>
                                                    <span class="text-white-50 small">Regular</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <div class="d-flex justify-content-center gap-2">
                                                    <button class="btn btn-sm btn-outline-info" 
                                                            onclick='openEditModal(<?php echo json_encode($item); ?>)'>
                                                        <i class="fa-solid fa-pen"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger" 
                                                            onclick="confirmDelete(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['name'], ENT_QUOTES); ?>')">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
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
        </main>
    </div>
</div>

<!-- CREATE Menu Item Modal -->
<div class="modal fade" id="createModal" tabindex="-1" aria-labelledby="createModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-gold" id="createModalLabel" style="color: var(--gold-accent);"><i class="fa-solid fa-plus-circle me-2"></i>Add New Menu Item</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="c_name" class="form-label text-white-50">Item Name *</label>
                            <input type="text" class="form-control" id="c_name" name="name" required placeholder="e.g. Gujarati Thali">
                        </div>
                        <div class="col-md-6">
                            <label for="c_category" class="form-label text-white-50">Category *</label>
                            <select class="form-select" id="c_category" name="category_id" required>
                                <option value="">Select Category...</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="c_price" class="form-label text-white-50">Price (INR) *</label>
                            <input type="number" class="form-control" id="c_price" name="price" step="0.01" min="0" required placeholder="e.g. 180.00">
                        </div>
                        <div class="col-md-6">
                            <label for="c_image" class="form-label text-white-50">Image Upload * (Auto compressed)</label>
                            <input type="file" class="form-control" id="c_image" name="image" accept="image/*" required>
                        </div>
                        <div class="col-12">
                            <label for="c_desc" class="form-label text-white-50">Description</label>
                            <textarea class="form-control" id="c_desc" name="description" rows="2" placeholder="Describe the ingredients or serving layout..."></textarea>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" id="c_veg" name="is_veg" checked>
                                <label class="form-check-label fw-bold text-success" for="c_veg">Vegetarian</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" id="c_featured" name="is_featured">
                                <label class="form-check-label fw-bold text-warning" for="c_featured">Chef Recommended</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" id="c_available" name="is_available" checked>
                                <label class="form-check-label fw-bold text-info" for="c_available">In Stock (Available)</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gold btn-sm">Add Item</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- EDIT Menu Item Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-gold" id="editModalLabel" style="color: var(--gold-accent);"><i class="fa-solid fa-pen me-2"></i>Edit Menu Item</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" id="edit-id" name="id">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="edit-name" class="form-label text-white-50">Item Name *</label>
                            <input type="text" class="form-control" id="edit-name" name="name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit-category" class="form-label text-white-50">Category *</label>
                            <select class="form-select" id="edit-category" name="category_id" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="edit-price" class="form-label text-white-50">Price (INR) *</label>
                            <input type="number" class="form-control" id="edit-price" name="price" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit-image" class="form-label text-white-50">Replace Image (Optional)</label>
                            <input type="file" class="form-control" id="edit-image" name="image" accept="image/*">
                        </div>
                        <div class="col-12">
                            <label for="edit-desc" class="form-label text-white-50">Description</label>
                            <textarea class="form-control" id="edit-desc" name="description" rows="2"></textarea>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" id="edit-veg" name="is_veg">
                                <label class="form-check-label fw-bold text-success" for="edit-veg">Vegetarian</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" id="edit-featured" name="is_featured">
                                <label class="form-check-label fw-bold text-warning" for="edit-featured">Chef Recommended</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" id="edit-available" name="is_available">
                                <label class="form-check-label fw-bold text-info" for="edit-available">In Stock (Available)</label>
                            </div>
                        </div>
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

<!-- DELETE Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-danger" id="deleteModalLabel"><i class="fa-solid fa-circle-exclamation me-2"></i>Delete Menu Item</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" id="delete-id" name="id">
                <div class="modal-body">
                    <p>Are you sure you want to permanently delete <strong id="delete-name" class="text-warning">Dish Name</strong> from your menu?</p>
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
function openEditModal(item) {
    document.getElementById('edit-id').value = item.id;
    document.getElementById('edit-name').value = item.name;
    document.getElementById('edit-category').value = item.category_id;
    document.getElementById('edit-price').value = item.price;
    document.getElementById('edit-desc').value = item.description;
    
    // Switches
    document.getElementById('edit-veg').checked = parseInt(item.is_veg) === 1;
    document.getElementById('edit-featured').checked = parseInt(item.is_featured) === 1;
    document.getElementById('edit-available').checked = parseInt(item.is_available) === 1;
    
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
