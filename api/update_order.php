<?php
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!file_exists('../includes/db.php')) {
    echo json_encode(['success' => false, 'message' => 'System configuration missing.']);
    exit;
}

require_once '../includes/db.php';
require_once '../includes/auth.php';

// Check if user is logged in
if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'User not logged in.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$order_id = intval($_POST['order_id'] ?? 0);
$status = trim($_POST['status'] ?? '');
$reason = clean($_POST['reason'] ?? '');

if ($order_id <= 0 || empty($status)) {
    echo json_encode(['success' => false, 'message' => 'Invalid order details.']);
    exit;
}

$allowed_statuses = ['Pending', 'Accepted', 'Preparing', 'Ready', 'Completed', 'Rejected'];
if (!in_array($status, $allowed_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status transition.']);
    exit;
}

$user_role = intval($_SESSION['role_id']);
$user_id = intval($_SESSION['user_id']);

// Role and Permission check for specific status transitions
// Admin (1) can transition anything.
if ($user_role !== 1) {
    if ($status === 'Accepted' || $status === 'Rejected') {
        // Only Cashier (2) can Accept or Reject
        if ($user_role !== 2) {
            echo json_encode(['success' => false, 'message' => 'Only Cashiers can accept or reject new orders.']);
            exit;
        }
    } elseif ($status === 'Preparing' || $status === 'Ready') {
        // Only Kitchen (3) can mark Preparing or Ready
        if ($user_role !== 3) {
            echo json_encode(['success' => false, 'message' => 'Only Kitchen Staff can update preparation status.']);
            exit;
        }
    } elseif ($status === 'Completed') {
        // Only Cashier (2) can mark Completed/Served
        if ($user_role !== 2) {
            echo json_encode(['success' => false, 'message' => 'Only Cashiers/Waiters can complete orders.']);
            exit;
        }
    }
}

try {
    $db->beginTransaction();

    // Fetch current order state to verify it exists
    $stmt = $db->prepare("SELECT status, notes FROM orders WHERE id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new Exception("Order not found.");
    }

    // Prepare update parameters
    $new_notes = $order['notes'];
    if ($status === 'Rejected' && !empty($reason)) {
        $new_notes = empty($new_notes) ? "Rejected: " . $reason : $new_notes . " (Rejected: " . $reason . ")";
    }

    // Update the order status
    $stmt_upd = $db->prepare("UPDATE orders SET status = ?, notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt_upd->execute([$status, $new_notes, $order_id]);

    // Insert history log
    $stmt_hist = $db->prepare("INSERT INTO order_status_history (order_id, status, changed_by) VALUES (?, ?, ?)");
    $stmt_hist->execute([$order_id, $status, $user_id]);

    $db->commit();
    echo json_encode([
        'success' => true,
        'message' => "Order status successfully updated to '{$status}'."
    ]);

} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
