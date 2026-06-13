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
    // Kitchen cares about: 'Accepted' (Queue), 'Preparing' (Cooking), 'Ready' (Finished cooking)
    $stmt = $db->query("SELECT o.*, t.table_number 
                        FROM orders o 
                        JOIN tables t ON o.table_id = t.id 
                        WHERE o.status IN ('Accepted', 'Preparing', 'Ready')
                        ORDER BY o.id ASC"); // Queue layout (oldest first)
    $orders = $stmt->fetchAll();

    $accepted = [];
    $preparing = [];
    $ready = [];

    if (!empty($orders)) {
        $order_ids = array_column($orders, 'id');
        $placeholders = implode(',', array_fill(0, count($order_ids), '?'));
        
        $stmt_items = $db->prepare("SELECT oi.order_id, oi.quantity, mi.name 
                                    FROM order_items oi 
                                    JOIN menu_items mi ON oi.menu_item_id = mi.id 
                                    WHERE oi.order_id IN ($placeholders)");
        $stmt_items->execute($order_ids);
        $items_raw = $stmt_items->fetchAll();

        // Group items
        $items_by_order = [];
        foreach ($items_raw as $item) {
            $items_by_order[$item['order_id']][] = [
                'name' => $item['name'],
                'quantity' => intval($item['quantity'])
            ];
        }

        foreach ($orders as $order) {
            $order_id = intval($order['id']);
            $order['items'] = $items_by_order[$order_id] ?? [];
            $order['time_formatted'] = date('h:i A', strtotime($order['created_at']));
            
            if ($order['status'] === 'Accepted') {
                $accepted[] = $order;
            } elseif ($order['status'] === 'Preparing') {
                $preparing[] = $order;
            } else { // Ready
                $ready[] = $order;
            }
        }
    }

    echo json_encode([
        'success' => true,
        'accepted' => $accepted,
        'preparing' => $preparing,
        'ready' => $ready
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
