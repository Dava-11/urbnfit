<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

header('Content-Type: application/json');

$session_id = session_id();
$count = 0;

// Get cart count for the current session
$stmt = $pdo->prepare("SELECT SUM(qty) as total FROM carts WHERE session_id = ?");
$stmt->execute([$session_id]);
$result = $stmt->fetch();

$count = $result['total'] ? (int)$result['total'] : 0;

echo json_encode([
    'success' => true,
    'count' => $count
]);
