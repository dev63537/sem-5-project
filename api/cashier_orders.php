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

// Allow Admin (1) and Cashier (2)
if (!is_logged_in() || !in_array(intval($_SESSION['role_id']), [1, 2])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

try {
    // Fetch all active orders or orders from today (since midnight)
    $today_start = date('Y-m-d') . ' 00:00:00';

    $stmt = $db->prepare("SELECT o.*, t.table_number 
                          FROM orders o 
                          JOIN tables t ON o.table_id = t.id 
                          WHERE o.created_at >= ? OR o.status IN ('Pending', 'Accepted', 'Preparing', 'Ready')
                          ORDER BY o.id DESC");
    $stmt->execute([$today_start]);
    $orders = $stmt->fetchAll();

    // Fetch items for these orders
    $pending = [];
    $active = [];
    $completed = [];

    if (!empty($orders)) {
        $order_ids = array_column($orders, 'id');
        $placeholders = implode(',', array_fill(0, count($order_ids), '?'));
        
        $stmt_items = $db->prepare("SELECT oi.order_id, oi.quantity, oi.price, mi.name 
                                    FROM order_items oi 
                                    JOIN menu_items mi ON oi.menu_item_id = mi.id 
                                    WHERE oi.order_id IN ($placeholders)");
        $stmt_items->execute($order_ids);
        $items_raw = $stmt_items->fetchAll();

        // Group items by order_id
        $items_by_order = [];
        foreach ($items_raw as $item) {
            $items_by_order[$item['order_id']][] = [
                'name' => $item['name'],
                'quantity' => intval($item['quantity']),
                'price' => floatval($item['price'])
            ];
        }

        // Separate orders into categories
        foreach ($orders as $order) {
            $order_id = intval($order['id']);
            $order['items'] = $items_by_order[$order_id] ?? [];
            $order['time_formatted'] = date('h:i A', strtotime($order['created_at']));
            
            if ($order['status'] === 'Pending') {
                $pending[] = $order;
            } elseif (in_array($order['status'], ['Accepted', 'Preparing', 'Ready'])) {
                $active[] = $order;
            } else {
                // Completed / Rejected
                $completed[] = $order;
            }
        }
    }

    echo json_encode([
        'success' => true,
        'pending' => $pending,
        'active' => $active,
        'completed' => $completed
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
