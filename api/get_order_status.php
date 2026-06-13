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

$order_number = $_GET['order_number'] ?? '';

// Fallback to session active order number if none provided in request
if (empty($order_number) && isset($_SESSION['active_order_number'])) {
    $order_number = $_SESSION['active_order_number'];
}

if (empty($order_number)) {
    echo json_encode(['success' => false, 'message' => 'No order identifier provided.']);
    exit;
}

try {
    // 1. Fetch order details
    $stmt = $db->prepare("SELECT o.id, o.order_number, o.status, o.total_amount, o.notes, o.created_at, t.table_number 
                          FROM orders o 
                          JOIN tables t ON o.table_id = t.id 
                          WHERE o.order_number = ?");
    $stmt->execute([$order_number]);
    $order = $stmt->fetch();

    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order not found.']);
        exit;
    }

    $order_id = intval($order['id']);
    $db_status = $order['status'];
    $display_status = $db_status;

    // 2. Fetch config ready delay buffer
    $ready_delay = 15; // default 15s
    $cfg = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'ready_delay'")->fetch();
    if ($cfg) {
        $ready_delay = intval($cfg['setting_value']);
    }

    // 3. Status Masking logic for "Ready" status
    if ($db_status === 'Ready') {
        // Find when the status was changed to Ready in history
        $stmt_hist = $db->prepare("SELECT changed_at FROM order_status_history WHERE order_id = ? AND status = 'Ready' ORDER BY id DESC LIMIT 1");
        $stmt_hist->execute([$order_id]);
        $ready_history = $stmt_hist->fetch();

        if ($ready_history) {
            $changed_time = strtotime($ready_history['changed_at']);
            $current_time = time();
            $elapsed_seconds = $current_time - $changed_time;

            if ($elapsed_seconds < $ready_delay) {
                // Mask status as "Preparing" for the customer during the delay buffer
                $display_status = 'Preparing';
            }
        }
    }

    // 4. Fetch Order items
    $stmt_items = $db->prepare("SELECT mi.name, oi.quantity, oi.price 
                                FROM order_items oi 
                                JOIN menu_items mi ON oi.menu_item_id = mi.id 
                                WHERE oi.order_id = ?");
    $stmt_items->execute([$order_id]);
    $items = $stmt_items->fetchAll();

    // 5. Build full status history timeline (excluding the masked Ready step if still in delay buffer)
    $stmt_timeline = $db->prepare("SELECT status, changed_at FROM order_status_history WHERE order_id = ? ORDER BY id ASC");
    $stmt_timeline->execute([$order_id]);
    $history_raw = $stmt_timeline->fetchAll();
    
    $timeline = [];
    foreach ($history_raw as $hist) {
        $hist_status = $hist['status'];
        
        // Skip adding the "Ready" step to the customer timeline if it's currently masked
        if ($hist_status === 'Ready' && $display_status === 'Preparing') {
            continue;
        }
        
        // Hide internal updates (e.g. Appended updates) from direct UI display
        if (strpos($hist_status, 'Updated') !== false) {
            continue;
        }

        $timeline[] = [
            'status' => $hist_status,
            'time' => date('h:i A', strtotime($hist['changed_at']))
        ];
    }

    echo json_encode([
        'success' => true,
        'order_number' => $order['order_number'],
        'table_number' => $order['table_number'],
        'status' => $display_status, // Masked status
        'actual_status' => $db_status, // Real database status
        'total_amount' => $order['total_amount'],
        'notes' => $order['notes'],
        'created_at' => date('h:i A', strtotime($order['created_at'])),
        'items' => $items,
        'timeline' => $timeline
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
