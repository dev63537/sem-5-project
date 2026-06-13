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

try {
    $stmt = $db->query("SELECT wc.*, t.table_number 
                        FROM waiter_calls wc 
                        JOIN tables t ON wc.table_id = t.id 
                        WHERE wc.status = 'Pending' 
                        ORDER BY wc.id ASC");
    $calls = $stmt->fetchAll();

    foreach ($calls as &$call) {
        $call['time_formatted'] = date('h:i A', strtotime($call['created_at']));
    }

    echo json_encode([
        'success' => true,
        'calls' => $calls
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error.']);
}
