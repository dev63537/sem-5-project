<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Require Admin role
require_role(1);

$error = '';
$success = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $error = 'Security check failed.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'resolve') {
            $id = intval($_POST['id'] ?? 0);
            if ($id > 0) {
                try {
                    $stmt = $db->prepare("UPDATE waiter_calls SET status = 'Resolved', resolved_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $stmt->execute([$id]);
                    $success = 'Waiter call marked as resolved.';
                } catch (PDOException $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }
        } 
        
        elseif ($action === 'clear_resolved') {
            try {
                $db->exec("DELETE FROM waiter_calls WHERE status = 'Resolved'");
                $success = 'Resolved calls history cleared successfully.';
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Fetch all waiter calls
try {
    $stmt = $db->query("SELECT wc.*, t.table_number 
                        FROM waiter_calls wc 
                        JOIN tables t ON wc.table_id = t.id 
                        ORDER BY wc.status ASC, wc.id DESC");
    $calls = $stmt->fetchAll();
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
    <title>Waiter Calls Log | Radhika Restaurant</title>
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
                <h1 class="h2 text-gold-accent" style="color: var(--gold-accent);">Waiter Assistance Logs</h1>
                <?php if (!empty($calls)): ?>
                    <form method="POST" action="" onsubmit="return confirm('Are you sure you want to delete all historical resolved calls?');">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                        <input type="hidden" name="action" value="clear_resolved">
                        <button type="submit" class="btn btn-outline-danger btn-sm">
                            <i class="fa-solid fa-trash-can me-1"></i> Clear Resolved Logs
                        </button>
                    </form>
                <?php endif; ?>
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

            <!-- Calls Table -->
            <div class="card bg-dark text-white border-secondary">
                <div class="card-header border-secondary">
                    <h5 class="m-0"><i class="fa-solid fa-bell-concierge me-2"></i> Assistance Alerts History</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-dark table-striped table-hover m-0 align-middle">
                            <thead>
                                <tr class="border-secondary text-white-50" style="font-size: 0.85rem;">
                                    <th class="ps-3" style="width: 10%;">ID</th>
                                    <th style="width: 25%;">Table</th>
                                    <th style="width: 20%;">Alert Time</th>
                                    <th style="width: 20%;">Resolved Time</th>
                                    <th style="width: 15%;">Status</th>
                                    <th class="text-center" style="width: 10%;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($calls)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-white-50 py-4">No waiter calls registered in logs.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($calls as $call): ?>
                                        <tr>
                                            <td class="ps-3"><?php echo $call['id']; ?></td>
                                            <td class="fw-bold text-white"><span class="badge bg-gold text-dark"><i class="fa-solid fa-chair me-1"></i><?php echo htmlspecialchars($call['table_number']); ?></span></td>
                                            <td><?php echo date('d M Y h:i A', strtotime($call['created_at'])); ?></td>
                                            <td>
                                                <?php echo $call['resolved_at'] ? date('d M Y h:i A', strtotime($call['resolved_at'])) : '<span class="text-white-50 small">-</span>'; ?>
                                            </td>
                                            <td>
                                                <?php if ($call['status'] === 'Pending'): ?>
                                                    <span class="badge bg-danger animate-pulse">Pending</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success text-dark">Resolved</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($call['status'] === 'Pending'): ?>
                                                    <form method="POST" action="" style="display:inline;">
                                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                                        <input type="hidden" name="action" value="resolve">
                                                        <input type="hidden" name="id" value="<?php echo $call['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-success py-1 px-2 fw-bold">Resolve</button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="text-white-50 small">Resolved</span>
                                                <?php endif; ?>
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

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
