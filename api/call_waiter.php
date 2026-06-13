<?php
header('Content-Type: application/json');

// Ensure database connection
if (!file_exists('../includes/db.php')) {
    echo json_encode(['success' => false, 'message' => 'System not installed.']);
    exit;
}

require_once '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$table_id = intval($_POST['table_id'] ?? 0);

if ($table_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid table ID.']);
    exit;
}

try {
    // 1. Verify table exists and is active
    $stmt = $db->prepare("SELECT id FROM tables WHERE id = ? AND status = 'active'");
    $stmt->execute([$table_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Table is not active or does not exist.']);
        exit;
    }

    // 2. Check if a call is already pending for this table
    $stmt = $db->prepare("SELECT id FROM waiter_calls WHERE table_id = ? AND status = 'Pending'");
    $stmt->execute([$table_id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => true, 'message' => 'Waiter call already pending. Staff will arrive shortly.']);
        exit;
    }

    // 3. Log the waiter call
    $stmt = $db->prepare("INSERT INTO waiter_calls (table_id, status) VALUES (?, 'Pending')");
    $stmt->execute([$table_id]);

    echo json_encode(['success' => true, 'message' => 'Waiter notified.']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Server database error. Please try again.']);
}
