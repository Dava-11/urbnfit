<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Please login to continue']);
    exit();
}

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get user ID
$user_id = $_SESSION['user_id'];
$session_id = session_id();

// Start transaction
$pdo->beginTransaction();

try {
    // Get cart items
    $stmt = $pdo->prepare("
        SELECT c.*, p.title, p.price 
        FROM carts c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.session_id = ?
    ");
    $stmt->execute([$session_id]);
    $cart_items = $stmt->fetchAll();

    if (empty($cart_items)) {
        throw new Exception('Your cart is empty');
    }

    // Resolve shipping details (use saved address if provided)
    $shippingName = '';
    $shippingPhone = '';
    $shippingAddress = '';
    $shippingCity = '';
    $shippingPostalCode = '';

    if (!empty($_POST['shipping_address_id'])) {
        $addressId = (int)$_POST['shipping_address_id'];
        $addr_stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE id = ? AND user_id = ?");
        $addr_stmt->execute([$addressId, $user_id]);
        $addr = $addr_stmt->fetch();

        if (!$addr) {
            throw new Exception('Selected shipping address is invalid');
        }

        $shippingName = $addr['name'];
        $shippingPhone = $addr['phone'];
        $shippingAddress = $addr['address'];
        $shippingCity = $addr['city'];
        $shippingPostalCode = $addr['postal_code'];
    } else {
        // Validate required fields for manual checkout
        $required_fields = ['name', 'phone', 'address', 'city', 'postal_code', 'payment_method'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Please fill in all required fields");
            }
        }

        $shippingName = $_POST['name'];
        $shippingPhone = $_POST['phone'];
        $shippingAddress = $_POST['address'];
        $shippingCity = $_POST['city'];
        $shippingPostalCode = $_POST['postal_code'];
    }

    // Validate payment method
    if (empty($_POST['payment_method'])) {
        throw new Exception("Please fill in all required fields");
    }

    // Generate order number
    $order_number = 'ORD-' . strtoupper(uniqid());

    // Calculate totals
    $subtotal = 0;
    $shipping = 10000; // Flat rate shipping
    foreach ($cart_items as $item) {
        $subtotal += $item['price'] * $item['qty'];
    }
    $total = $subtotal + $shipping;

    // Insert order
    $stmt = $pdo->prepare("
        INSERT INTO orders (
            user_id, 
            order_number, 
            total_amount, 
            status, 
            shipping_name, 
            shipping_phone, 
            shipping_address, 
            shipping_city, 
            shipping_postal_code, 
            payment_method, 
            payment_status
        ) VALUES (?, ?, ?, 'pending', ?, ?, ?, ?, ?, ?, 'pending')
    ");

    $stmt->execute([
        $user_id,
        $order_number,
        $total,
        $shippingName,
        $shippingPhone,
        $shippingAddress,
        $shippingCity,
        $shippingPostalCode,
        $_POST['payment_method']
    ]);

    $order_id = $pdo->lastInsertId();

    // Insert order items
    $stmt = $pdo->prepare("
        INSERT INTO order_items (
            order_id, 
            product_id, 
            product_name, 
            price, 
            qty, 
            size, 
            subtotal
        ) VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($cart_items as $item) {
        $subtotal = $item['price'] * $item['qty'];
        $stmt->execute([
            $order_id,
            $item['product_id'],
            $item['title'],
            $item['price'],
            $item['qty'],
            $item['size'],
            $subtotal
        ]);
    }

    // Clear cart
    $stmt = $pdo->prepare("DELETE FROM carts WHERE session_id = ?");
    $stmt->execute([$session_id]);

    // Commit transaction
    $pdo->commit();

    // Redirect to order confirmation page
    header('Location: order_confirmation.php?order_number=' . $order_number);
    exit();

} catch (Exception $e) {
    // Rollback transaction on error
    $pdo->rollBack();
    
    // Return error response
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    exit();
}