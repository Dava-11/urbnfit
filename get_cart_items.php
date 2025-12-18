<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

header('Content-Type: application/json');

$session_id = session_id();
$items = [];
$total = 0;

// Get cart items for the current session
$stmt = $pdo->prepare("
    SELECT c.*, p.title, p.price, p.image 
    FROM carts c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.session_id = ?
");
$stmt->execute([$session_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total
foreach ($items as $item) {
    $total += $item['price'] * $item['qty'];
}

echo json_encode([
    'success' => true,
    'items' => $items,
    'total' => $total
]);
