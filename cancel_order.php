<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

header('Content-Type: application/json');

// Validate request
if (!isset($_POST['order_number'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$order_number = $_POST['order_number'];
$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit();
}

try {
    // Get order details
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ? AND user_id = ?");
    $stmt->execute([$order_number, $user_id]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new Exception('Order not found');
    }

    // Check if order can be cancelled (only pending orders)
    if ($order['status'] !== 'pending' || $order['payment_status'] !== 'pending') {
        throw new Exception('Order cannot be cancelled');
    }

    // Update order status to cancelled
    $stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled', updated_at = NOW() WHERE id = ?");
    $stmt->execute([$order['id']]);

    // If payment was made, you might want to handle refund logic here
    // For now, just mark as cancelled

    echo json_encode(['success' => true, 'message' => 'Order cancelled successfully']);

} catch (Exception $e) {
    error_log("Cancel order error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
