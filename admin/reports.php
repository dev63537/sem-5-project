<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Require Admin role
require_role(1);

$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

// Build date query filter
$date_filter = "WHERE o.status = 'Completed'";
$params = [];

if (!empty($start_date)) {
    $date_filter .= " AND o.created_at >= ?";
    $params[] = $start_date . ' 00:00:00';
}
if (!empty($end_date)) {
    $date_filter .= " AND o.created_at <= ?";
    $params[] = $end_date . ' 23:59:59';
}

try {
    // 1. General Metrics (All-time completed)
    $total_revenue = floatval($db->query("SELECT SUM(total_amount) FROM orders WHERE status = 'Completed'")->fetchColumn());
    $total_orders = intval($db->query("SELECT COUNT(*) FROM orders WHERE status = 'Completed'")->fetchColumn());
    $avg_order_value = $total_orders > 0 ? ($total_revenue / $total_orders) : 0.00;

    // Monthly revenue
    $month_start = date('Y-m-01') . ' 00:00:00';
    $month_rev_stmt = $db->prepare("SELECT SUM(total_amount) FROM orders WHERE status = 'Completed' AND created_at >= ?");
    $month_rev_stmt->execute([$month_start]);
    $monthly_revenue = floatval($month_rev_stmt->fetchColumn());

    // 2. Fetch filtered orders
    $orders_query = "SELECT o.*, t.table_number 
                     FROM orders o 
                     JOIN tables t ON o.table_id = t.id 
                     $date_filter 
                     ORDER BY o.id DESC";
    $stmt = $db->prepare($orders_query);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();

    // 3. Gather all itemized logs for collapsible views
    $items_by_order = [];
    if (!empty($orders)) {
        $order_ids = array_column($orders, 'id');
        $placeholders = implode(',', array_fill(0, count($order_ids), '?'));
        
        $stmt_items = $db->prepare("SELECT oi.*, mi.name 
                                    FROM order_items oi 
                                    JOIN menu_items mi ON oi.menu_item_id = mi.id 
                                    WHERE oi.order_id IN ($placeholders)");
        $stmt_items->execute($order_ids);
        $items_raw = $stmt_items->fetchAll();

        foreach ($items_raw as $item) {
            $items_by_order[$item['order_id']][] = $item;
        }
    }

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
    <title>Sales Reports | Radhika Restaurant</title>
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
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom border-secondary no-print">
                <h1 class="h2 text-gold-accent" style="color: var(--gold-accent);">Sales & Revenue Analytics</h1>
                <button class="btn btn-outline-gold btn-sm" onclick="window.print()"><i class="fa-solid fa-print me-1"></i> Print Report</button>
            </div>

            <!-- Analytics widgets -->
            <div class="row g-3 mb-4">
                <div class="col-md-6 col-xl-3">
                    <div class="card bg-dark text-white p-3 dashboard-stat h-100" style="border-left-color: var(--success-color);">
                        <span class="text-white-50 small d-block">ALL-TIME REVENUE</span>
                        <h3 class="m-0 fw-bold text-success">₹<?php echo number_format($total_revenue, 2); ?></h3>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3">
                    <div class="card bg-dark text-white p-3 dashboard-stat h-100" style="border-left-color: var(--info-color);">
                        <span class="text-white-50 small d-block">MONTHLY SALES (CURRENT)</span>
                        <h3 class="m-0 fw-bold text-info">₹<?php echo number_format($monthly_revenue, 2); ?></h3>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3">
                    <div class="card bg-dark text-white p-3 dashboard-stat h-100" style="border-left-color: var(--gold-accent);">
                        <span class="text-white-50 small d-block">TOTAL COMPLETED ORDERS</span>
                        <h3 class="m-0 fw-bold text-gold-accent" style="color: var(--gold-accent);"><?php echo $total_orders; ?></h3>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3">
                    <div class="card bg-dark text-white p-3 dashboard-stat h-100" style="border-left-color: var(--warm-orange);">
                        <span class="text-white-50 small d-block">AVERAGE ORDER VALUE</span>
                        <h3 class="m-0 fw-bold" style="color: var(--warm-orange);">₹<?php echo number_format($avg_order_value, 2); ?></h3>
                    </div>
                </div>
            </div>

            <!-- Date Range Filters (No print) -->
            <div class="card bg-dark text-white border-secondary p-3 mb-4 no-print">
                <form method="GET" action="" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="start_date" class="form-label text-white-50">Start Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="end_date" class="form-label text-white-50">End Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>">
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-gold flex-grow-1"><i class="fa-solid fa-filter me-1"></i> Apply Filter</button>
                        <a href="reports.php" class="btn btn-secondary"><i class="fa-solid fa-rotate-left"></i></a>
                    </div>
                </form>
            </div>

            <!-- Orders Log list -->
            <div class="card bg-dark text-white border-secondary">
                <div class="card-header border-secondary">
                    <h5 class="m-0"><i class="fa-solid fa-receipt me-2"></i> Completed Orders Ledger</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-dark table-striped table-hover m-0 align-middle">
                            <thead>
                                <tr class="border-secondary text-white-50" style="font-size: 0.85rem;">
                                    <th class="ps-3" style="width: 15%;">Order Number</th>
                                    <th style="width: 15%;">Table</th>
                                    <th style="width: 25%;">Transaction Date</th>
                                    <th style="width: 15%;">Grand Total</th>
                                    <th style="width: 20%;">Cooking Notes</th>
                                    <th class="text-center" style="width: 10%;">Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($orders)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-white-50 py-4">No completed orders found matching selected dates.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($orders as $ord): ?>
                                        <!-- Header Row -->
                                        <tr>
                                            <td class="ps-3 fw-bold text-warning"><?php echo htmlspecialchars($ord['order_number']); ?></td>
                                            <td><span class="badge bg-secondary"><i class="fa-solid fa-chair"></i> <?php echo htmlspecialchars($ord['table_number']); ?></span></td>
                                            <td><?php echo date('d M Y h:i A', strtotime($ord['created_at'])); ?></td>
                                            <td class="fw-bold">₹<?php echo number_format($ord['total_amount'], 2); ?></td>
                                            <td class="small text-white-50 text-truncate" style="max-width: 180px;"><?php echo htmlspecialchars($ord['notes']); ?></td>
                                            <td class="text-center">
                                                <button class="btn btn-sm btn-outline-gold py-1 px-2 no-print" type="button" data-bs-toggle="collapse" data-bs-target="#items-<?php echo $ord['id']; ?>" aria-expanded="false" aria-controls="items-<?php echo $ord['id']; ?>">
                                                    Items <i class="fa-solid fa-chevron-down ms-1"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <!-- Collapsible details row -->
                                        <tr class="collapse border-secondary no-print" id="items-<?php echo $ord['id']; ?>">
                                            <td colspan="6" class="bg-black bg-opacity-35 p-3">
                                                <h6 class="text-gold-accent fw-bold border-bottom border-secondary pb-1 mb-2" style="color: var(--gold-accent);"><i class="fa-solid fa-utensils me-1"></i> Order Items Breakdown</h6>
                                                <div class="row row-cols-1 row-cols-md-2 g-2">
                                                    <?php 
                                                    $items = $items_by_order[$ord['id']] ?? [];
                                                    foreach ($items as $it): 
                                                    ?>
                                                        <div class="col d-flex justify-content-between small border-bottom border-dark pb-1">
                                                            <span><?php echo htmlspecialchars($it['name']); ?> <strong class="text-warning">x<?php echo $it['quantity']; ?></strong></span>
                                                            <span class="text-white-50">₹<?php echo number_format($it['price'] * $it['quantity'], 2); ?></span>
                                                        </div>
                                                    <?php endforeach; ?>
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

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
