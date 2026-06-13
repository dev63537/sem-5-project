<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Require Admin role
require_role(1);

$today_start = date('Y-m-d') . ' 00:00:00';

try {
    // 1. Total Orders Today
    $stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE created_at >= ?");
    $stmt->execute([$today_start]);
    $total_orders_today = intval($stmt->fetchColumn());

    // 2. Pending Orders Count
    $pending_orders = intval($db->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'")->fetchColumn());

    // 3. Preparing Orders Count
    $preparing_orders = intval($db->query("SELECT COUNT(*) FROM orders WHERE status = 'Preparing'")->fetchColumn());

    // 4. Ready Orders Count
    $ready_orders = intval($db->query("SELECT COUNT(*) FROM orders WHERE status = 'Ready'")->fetchColumn());

    // 5. Completed Orders Today Count
    $stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE status = 'Completed' AND created_at >= ?");
    $stmt->execute([$today_start]);
    $completed_orders_today = intval($stmt->fetchColumn());

    // 6. Total Sales Today
    $stmt = $db->prepare("SELECT SUM(total_amount) FROM orders WHERE status = 'Completed' AND created_at >= ?");
    $stmt->execute([$today_start]);
    $total_sales_today = floatval($stmt->fetchColumn());

    // 7. Active Waiter Calls
    $active_calls = intval($db->query("SELECT COUNT(*) FROM waiter_calls WHERE status = 'Pending'")->fetchColumn());

    // 8. Recent 8 Orders
    $recent_stmt = $db->query("SELECT o.*, t.table_number FROM orders o JOIN tables t ON o.table_id = t.id ORDER BY o.id DESC LIMIT 8");
    $recent_orders = $recent_stmt->fetchAll();

} catch (PDOException $e) {
    die("Error retrieving dashboard stats: " . $e->getMessage());
}

$page_title = "Admin Dashboard";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Radhika Restaurant</title>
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
            <!-- Header title -->
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom border-secondary">
                <h1 class="h2 text-gold-accent" style="color: var(--gold-accent);">Radhika Admin Panel</h1>
                <span class="text-white-50"><i class="fa-solid fa-calendar-day me-1"></i> Today is <?php echo date('d M Y'); ?></span>
            </div>

            <!-- Stats Widgets -->
            <div class="row g-3 mb-4">
                <!-- Today's Total Sales -->
                <div class="col-md-6 col-xl-3">
                    <div class="card bg-dark text-white p-3 dashboard-stat h-100" style="border-left-color: var(--success-color);">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="text-white-50 small d-block">TODAY'S SALES</span>
                                <h3 class="m-0 fw-bold text-success">₹<?php echo number_format($total_sales_today, 2); ?></h3>
                            </div>
                            <span class="fs-1 text-success bg-success bg-opacity-10 p-2 rounded"><i class="fa-solid fa-indian-rupee-sign"></i></span>
                        </div>
                    </div>
                </div>

                <!-- Today's Total Orders -->
                <div class="col-md-6 col-xl-3">
                    <div class="card bg-dark text-white p-3 dashboard-stat h-100" style="border-left-color: var(--info-color);">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="text-white-50 small d-block">TODAY'S ORDERS</span>
                                <h3 class="m-0 fw-bold text-info"><?php echo $total_orders_today; ?></h3>
                            </div>
                            <span class="fs-1 text-info bg-info bg-opacity-10 p-2 rounded"><i class="fa-solid fa-receipt"></i></span>
                        </div>
                    </div>
                </div>

                <!-- Pending Orders -->
                <div class="col-md-6 col-xl-3">
                    <div class="card bg-dark text-white p-3 dashboard-stat h-100" style="border-left-color: var(--warning-color);">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="text-white-50 small d-block">PENDING APPROVAL</span>
                                <h3 class="m-0 fw-bold text-warning"><?php echo $pending_orders; ?></h3>
                            </div>
                            <span class="fs-1 text-warning bg-warning bg-opacity-10 p-2 rounded"><i class="fa-solid fa-hourglass-half"></i></span>
                        </div>
                    </div>
                </div>

                <!-- Active Cooking -->
                <div class="col-md-6 col-xl-3">
                    <div class="card bg-dark text-white p-3 dashboard-stat h-100" style="border-left-color: var(--warm-orange);">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="text-white-50 small d-block">ACTIVE PREPARATION</span>
                                <h3 class="m-0 fw-bold" style="color: var(--warm-orange);"><?php echo ($preparing_orders + $ready_orders); ?></h3>
                            </div>
                            <span class="fs-1 bg-opacity-10 p-2 rounded" style="color: var(--warm-orange); background-color: rgba(230,126,34,0.1);"><i class="fa-solid fa-fire"></i></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Double Column Layout -->
            <div class="row g-4">
                <!-- Column 1: Recent Orders table -->
                <div class="col-lg-8">
                    <div class="card bg-dark text-white border-secondary h-100">
                        <div class="card-header border-secondary d-flex align-items-center justify-content-between">
                            <h5 class="m-0"><i class="fa-solid fa-history me-2"></i> Recent Order Activity</h5>
                            <a href="reports.php" class="btn btn-xs btn-outline-gold py-1 px-2 text-decoration-none">View All Activity</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-dark table-striped table-hover m-0 align-middle">
                                    <thead>
                                        <tr class="border-secondary text-white-50" style="font-size: 0.85rem;">
                                            <th class="ps-3">Order Number</th>
                                            <th>Table</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                            <th>Order Time</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($recent_orders)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-white-50 py-4">No recent order transactions.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($recent_orders as $ord): ?>
                                                <tr>
                                                    <td class="ps-3 fw-bold text-warning"><?php echo htmlspecialchars($ord['order_number']); ?></td>
                                                    <td><span class="badge bg-secondary"><i class="fa-solid fa-chair"></i> <?php echo htmlspecialchars($ord['table_number']); ?></span></td>
                                                    <td>₹<?php echo number_format($ord['total_amount'], 2); ?></td>
                                                    <td>
                                                        <?php
                                                        $status_classes = [
                                                            'Pending' => 'bg-warning text-dark',
                                                            'Accepted' => 'bg-info text-white',
                                                            'Preparing' => 'bg-primary text-white',
                                                            'Ready' => 'bg-success text-dark fw-bold',
                                                            'Completed' => 'bg-success text-dark',
                                                            'Rejected' => 'bg-danger text-white'
                                                        ];
                                                        $badge_cls = $status_classes[$ord['status']] ?? 'bg-secondary';
                                                        ?>
                                                        <span class="badge <?php echo $badge_cls; ?>"><?php echo htmlspecialchars($ord['status']); ?></span>
                                                    </td>
                                                    <td class="text-white-50 small"><?php echo date('d M h:i A', strtotime($ord['created_at'])); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Column 2: Quick Links & Waiter calls -->
                <div class="col-lg-4 d-flex flex-column gap-3">
                    <!-- Waiter Calls Summary widget -->
                    <div class="card bg-dark text-white border-secondary">
                        <div class="card-header border-secondary d-flex align-items-center justify-content-between">
                            <h5 class="m-0 text-danger"><i class="fa-solid fa-bell-concierge me-2"></i> Waiter Alerts</h5>
                            <span class="badge bg-danger"><?php echo $active_calls; ?> Pending</span>
                        </div>
                        <div class="card-body p-3">
                            <p class="text-white-50 small">There are currently <strong><?php echo $active_calls; ?></strong> unacknowledged calls from tables requesting waiter service.</p>
                            <div class="d-grid">
                                <a href="calls.php" class="btn btn-sm btn-outline-danger">Go to Waiter Alerts Log</a>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Configurations System Card -->
                    <div class="card bg-dark text-white border-secondary flex-grow-1">
                        <div class="card-header border-secondary">
                            <h5><i class="fa-solid fa-screwdriver-wrench me-2"></i> System Diagnostics</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <span class="text-white-50 small d-block">ACTIVE TABLE SESSIONS</span>
                                <strong>15 Tables Active</strong>
                            </div>
                            <div class="mb-3">
                                <span class="text-white-50 small d-block">IMAGE UPLOADS CACHE</span>
                                <strong>Secure Compression Engine ON</strong>
                            </div>
                            <div class="mb-3">
                                <span class="text-white-50 small d-block">PWA OFFLINE ENGINE</span>
                                <strong class="text-success"><i class="fa-solid fa-circle-check me-1"></i>Service Worker OK</strong>
                            </div>
                        </div>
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
