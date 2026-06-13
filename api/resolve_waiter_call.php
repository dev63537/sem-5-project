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

// Allow Admin (1), Cashier (2), and Kitchen (3)
if (!is_logged_in() || !in_array(intval($_SESSION['role_id']), [1, 2, 3])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$call_id = intval($_POST['call_id'] ?? 0);

if ($call_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid call ID.']);
    exit;
}

try {
    $stmt = $db->prepare("UPDATE waiter_calls SET status = 'Resolved', resolved_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->execute([$call_id]);

    echo json_encode(['success' => true, 'message' => 'Waiter call resolved.']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error.']);
}
