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
require_once '../includes/auth.php'; // For clean()

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// 1. Verify Table Session
if (empty($_SESSION['table_id'])) {
    echo json_encode(['success' => false, 'message' => 'Table number not detected. Please scan the table QR code to place an order.']);
    exit;
}

$table_id = intval($_SESSION['table_id']);

// 2. Decode and Validate Cart Data
$cart_raw = $_POST['cart'] ?? '';
$cart = json_decode($cart_raw, true);
$notes = clean($_POST['notes'] ?? '');

if (empty($cart) || !is_array($cart)) {
    echo json_encode(['success' => false, 'message' => 'Your cart is empty.']);
    exit;
}

try {
    $db->beginTransaction();

    // Verify all cart items are valid and available
    $validated_items = [];
    $total_amount = 0.00;

    foreach ($cart as $item) {
        $item_id = intval($item['id'] ?? 0);
        $qty = intval($item['qty'] ?? 0);

        if ($item_id <= 0 || $qty <= 0) {
            throw new Exception("Invalid items in cart.");
        }

        $stmt = $db->prepare("SELECT name, price, is_available FROM menu_items WHERE id = ?");
        $stmt->execute([$item_id]);
        $menu_item = $stmt->fetch();

        if (!$menu_item) {
            throw new Exception("One or more dishes in your cart could not be found.");
        }

        if (intval($menu_item['is_available']) !== 1) {
            throw new Exception("Sorry, '{$menu_item['name']}' has run out of stock.");
        }

        $price = floatval($menu_item['price']);
        $total_amount += ($price * $qty);

        $validated_items[] = [
            'id' => $item_id,
            'qty' => $qty,
            'price' => $price
        ];
    }

    // 3. Determine Append vs. Create New Order
    $active_order_id = 0;
    $order_number = '';
    $append_mode = false;

    if (isset($_SESSION['active_order_id'])) {
        $active_id = intval($_SESSION['active_order_id']);
        // Verify order status is still 'Pending' in DB
        $stmt = $db->prepare("SELECT id, order_number, total_amount, notes FROM orders WHERE id = ? AND status = 'Pending' AND table_id = ?");
        $stmt->execute([$active_id, $table_id]);
        $existing_order = $stmt->fetch();

        if ($existing_order) {
            $active_order_id = $existing_order['id'];
            $order_number = $existing_order['order_number'];
            $append_mode = true;
        }
    }

    if ($append_mode) {
        // APPEND MODE: Merge items into existing Pending order
        foreach ($validated_items as $item) {
            // Check if item already exists in the order
            $stmt = $db->prepare("SELECT id, quantity FROM order_items WHERE order_id = ? AND menu_item_id = ?");
            $stmt->execute([$active_order_id, $item['id']]);
            $existing_item = $stmt->fetch();

            if ($existing_item) {
                // Update quantity
                $new_qty = $existing_item['quantity'] + $item['qty'];
                $upd = $db->prepare("UPDATE order_items SET quantity = ? WHERE id = ?");
                $upd->execute([$new_qty, $existing_item['id']]);
            } else {
                // Insert new item
                $ins = $db->prepare("INSERT INTO order_items (order_id, menu_item_id, quantity, price) VALUES (?, ?, ?, ?)");
                $ins->execute([$active_order_id, $item['id'], $item['qty'], $item['price']]);
            }
        }

        // Append order notes (separated by a semicolon)
        $new_notes = $existing_order['notes'];
        if (!empty($notes)) {
            $new_notes = empty($new_notes) ? $notes : $new_notes . "; " . $notes;
        }

        // Calculate new total amount of all order items
        $stmt = $db->prepare("SELECT SUM(quantity * price) AS new_total FROM order_items WHERE order_id = ?");
        $stmt->execute([$active_order_id]);
        $new_total = floatval($stmt->fetch()['new_total']);

        // Update order record
        $stmt = $db->prepare("UPDATE orders SET total_amount = ?, notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$new_total, $new_notes, $active_order_id]);

        // Log history change
        $hist = $db->prepare("INSERT INTO order_status_history (order_id, status, changed_by) VALUES (?, 'Order Updated (Appended)', NULL)");
        $hist->execute([$active_order_id]);

    } else {
        // CREATE NEW ORDER MODE
        // Generate unique order number (RAD-yymmddXXXX)
        do {
            $order_number = 'RAD-' . date('ymd') . str_pad(mt_rand(1000, 9999), 4, '0', STR_PAD_LEFT);
            $chk = $db->prepare("SELECT id FROM orders WHERE order_number = ?");
            $chk->execute([$order_number]);
        } while ($chk->fetch());

        // Insert new order
        $stmt = $db->prepare("INSERT INTO orders (order_number, table_id, status, total_amount, notes) VALUES (?, ?, 'Pending', ?, ?)");
        $stmt->execute([$order_number, $table_id, $total_amount, $notes]);
        $active_order_id = intval($db->lastInsertId());

        // Insert order items
        $stmt = $db->prepare("INSERT INTO order_items (order_id, menu_item_id, quantity, price) VALUES (?, ?, ?, ?)");
        foreach ($validated_items as $item) {
            $stmt->execute([$active_order_id, $item['id'], $item['qty'], $item['price']]);
        }

        // Log order history
        $stmt = $db->prepare("INSERT INTO order_status_history (order_id, status, changed_by) VALUES (?, 'Pending', NULL)");
        $stmt->execute([$active_order_id]);

        // Save in session
        $_SESSION['active_order_id'] = $active_order_id;
        $_SESSION['active_order_number'] = $order_number;
    }

    $db->commit();
    echo json_encode([
        'success' => true,
        'message' => $append_mode ? 'Items added to your pending order successfully!' : 'Order placed successfully!',
        'order_number' => $order_number
    ]);

} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
