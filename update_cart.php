<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

header('Content-Type: application/json');

// Validate request
if (!isset($_POST['action']) || !isset($_POST['cart_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$action = $_POST['action'];
$cart_id = (int)$_POST['cart_id'];
$session_id = session_id();
$user_id = $_SESSION['user_id'] ?? null;

try {
    // Verify the cart item belongs to the current session/user
    $stmt = $pdo->prepare("
        SELECT id, qty 
        FROM carts 
        WHERE id = ? AND (session_id = ? OR user_id = ?)
    ");
    $stmt->execute([$cart_id, $session_id, $user_id]);
    $item = $stmt->fetch();

    if (!$item) {
        throw new Exception('Item not found in cart');
    }

    $newQty = $item['qty'];
    
    switch ($action) {
        case 'increase':
            $newQty++;
            break;
            
        case 'decrease':
            $newQty = max(1, $item['qty'] - 1);
            break;
            
        case 'remove':
            // Delete the item
            $stmt = $pdo->prepare("DELETE FROM carts WHERE id = ?");
            $stmt->execute([$cart_id]);
            echo json_encode(['success' => true, 'removed' => true]);
            exit();
            
        default:
            throw new Exception('Invalid action');
    }

    // Update quantity
    $stmt = $pdo->prepare("UPDATE carts SET qty = ? WHERE id = ?");
    $stmt->execute([$newQty, $cart_id]);

    // Get updated cart data
    $stmt = $pdo->prepare("
        SELECT 
            c.*, 
            p.price, 
            (c.qty * p.price) as subtotal
        FROM carts c
        JOIN products p ON c.product_id = p.id
        WHERE c.session_id = ? AND (c.user_id = ? OR c.user_id IS NULL)
    ");
    $stmt->execute([$session_id, $user_id]);
    $items = $stmt->fetchAll();

    // Calculate totals
    $subtotal = array_sum(array_column($items, 'subtotal'));
    $shipping = 10000; // Flat shipping fee
    $total = $subtotal + $shipping;
    $itemCount = 0;
    foreach ($items as $cartItem) {
        $itemCount += (int)$cartItem['qty'];
    }

    echo json_encode([
        'success' => true,
        'qty' => $newQty,
        'subtotal' => number_format($subtotal, 0, ',', '.'),
        'total' => number_format($total, 0, ',', '.'),
        'itemCount' => $itemCount
    ]);

} catch (Exception $e) {
    error_log("Cart update error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update cart: ' . $e->getMessage()
    ]);
}
