<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

// Check if required parameters are provided
if (!isset($_POST['product_id'], $_POST['size'])) {
    echo json_encode(['success' => false, 'message' => 'Product ID and size are required']);
    exit();
}

$product_id = (int)$_POST['product_id'];
$size = $_POST['size'];
$qty = isset($_POST['qty']) ? (int)$_POST['qty'] : 1;
$session_id = session_id();
$user_id = $_SESSION['user_id'] ?? null;

// Validate product exists
$stmt = $pdo->prepare("SELECT id FROM products WHERE id = ?");
$stmt->execute([$product_id]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Invalid product']);
    exit();
}

// Check if the item already exists in the cart
$stmt = $pdo->prepare("
    SELECT id, qty 
    FROM carts 
    WHERE session_id = ? AND product_id = ? AND size = ? AND (user_id = ? OR user_id IS NULL)
");
$stmt->execute([$session_id, $product_id, $size, $user_id]);
$existingItem = $stmt->fetch();

try {
    if ($existingItem) {
        // Update quantity if item exists
        $newQty = $existingItem['qty'] + $qty;
        $stmt = $pdo->prepare("
            UPDATE carts 
            SET qty = ?, user_id = ?
            WHERE id = ?
        ");
        $stmt->execute([$newQty, $user_id, $existingItem['id']]);
    } else {
        // Add new item to cart
        $stmt = $pdo->prepare("
            INSERT INTO carts (session_id, user_id, product_id, qty, size)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$session_id, $user_id, $product_id, $qty, $size]);
    }

    // Get updated cart count
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM carts 
        WHERE session_id = ? AND (user_id = ? OR user_id IS NULL)
    ");
    $stmt->execute([$session_id, $user_id]);
    $cartCount = $stmt->fetch()['count'];

    echo json_encode([
        'success' => true,
        'message' => 'Product added to cart',
        'cartCount' => $cartCount
    ]);

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error adding to cart. Please try again.'
    ]);
}