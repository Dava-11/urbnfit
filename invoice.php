<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get order number from URL
$orderNumber = $_GET['order_number'] ?? '';
if (empty($orderNumber)) {
    header('Location: account.php');
    exit();
}

// Get order details
try {
    $stmt = $pdo->prepare("
        SELECT o.*, u.name, u.email, u.phone, u.address 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        WHERE o.order_number = ? AND (o.user_id = ? OR o.user_id IS NULL)
    ");
    $stmt->execute([$orderNumber, $_SESSION['user_id']]);
    $order = $stmt->fetch();
    
    if (!$order) {
        header('Location: account.php');
        exit();
    }
    
    // Get order items
    $stmt = $pdo->prepare("
        SELECT oi.*, p.title, p.image 
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order['id']]);
    $orderItems = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    header('Location: account.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice <?= htmlspecialchars($order['order_number']) ?> - URBNFIT</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Montserrat:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Montserrat', sans-serif;
            background: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }
        
        .invoice-container {
            max-width: 800px;
            margin: 40px auto;
            background: #fff;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid #2b2b2b;
        }
        
        .invoice-logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .invoice-logo img {
            height: 50px;
        }
        
        .invoice-logo h1 {
            font-family: 'Orbitron', sans-serif;
            font-size: 24px;
            color: #2b2b2b;
        }
        
        .invoice-details {
            text-align: right;
        }
        
        .invoice-number {
            font-family: 'Orbitron', sans-serif;
            font-size: 20px;
            font-weight: 700;
            color: #2b2b2b;
            margin-bottom: 5px;
        }
        
        .invoice-date {
            color: #666;
            font-size: 14px;
        }
        
        .invoice-section {
            margin-bottom: 30px;
        }
        
        .section-title {
            font-family: 'Orbitron', sans-serif;
            font-size: 16px;
            font-weight: 600;
            color: #2b2b2b;
            margin-bottom: 15px;
            text-transform: uppercase;
        }
        
        .billing-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
        }
        
        .info-group {
            margin-bottom: 15px;
        }
        
        .info-label {
            font-weight: 600;
            color: #666;
            margin-bottom: 5px;
        }
        
        .info-value {
            color: #333;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        .items-table th {
            background: #2b2b2b;
            color: #fff;
            text-align: left;
            padding: 15px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 12px;
        }
        
        .items-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .items-table tr:last-child td {
            border-bottom: none;
        }
        
        .product-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .product-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 4px;
            background: #f5f5f5;
        }
        
        .product-details h4 {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .product-details p {
            color: #666;
            font-size: 14px;
        }
        
        .quantity {
            text-align: center;
            font-weight: 600;
        }
        
        .price {
            text-align: right;
            font-weight: 600;
        }
        
        .subtotal {
            text-align: right;
            font-weight: 600;
        }
        
        .order-summary {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        
        .summary-row.total {
            font-size: 18px;
            font-weight: 700;
            color: #2b2b2b;
            border-top: 2px solid #2b2b2b;
            padding-top: 10px;
            margin-top: 15px;
        }
        
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-pending { background: #FFC107; color: #000; }
        .status-processing { background: #2196F3; color: #fff; }
        .status-shipped { background: #9C27B0; color: #fff; }
        .status-delivered { background: #4CAF50; color: #fff; }
        .status-cancelled { background: #ff4444; color: #fff; }
        
        .payment-status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .payment-paid { background: #4CAF50; color: #fff; }
        .payment-pending { background: #FF9800; color: #fff; }
        .payment-failed { background: #ff4444; color: #fff; }
        
        .invoice-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            justify-content: center;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: #2b2b2b;
            color: #fff;
        }
        
        .btn-primary:hover {
            background: #000;
        }
        
        .btn-secondary {
            background: #f5f5f5;
            color: #333;
            border: 1px solid #ddd;
        }
        
        .btn-secondary:hover {
            background: #e0e0e0;
        }
        
        .footer-info {
            text-align: center;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            color: #666;
            font-size: 14px;
        }
        
        @media print {
            body {
                background: #fff;
            }
            
            .invoice-container {
                margin: 0;
                padding: 20px;
                box-shadow: none;
                border-radius: 0;
            }
            
            .invoice-actions {
                display: none;
            }
        }
        
        @media (max-width: 768px) {
            .invoice-container {
                margin: 20px;
                padding: 20px;
            }
            
            .invoice-header {
                flex-direction: column;
                text-align: center;
                gap: 20px;
            }
            
            .invoice-details {
                text-align: center;
            }
            
            .billing-info {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .items-table {
                font-size: 14px;
            }
            
            .items-table th,
            .items-table td {
                padding: 10px 5px;
            }
            
            .product-image {
                width: 40px;
                height: 40px;
            }
            
            .invoice-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="invoice-container">
        <!-- Invoice Header -->
        <div class="invoice-header">
            <div class="invoice-logo">
                <img src="assets/img/logo.png" alt="URBNFIT">
                <h1>URBNFIT</h1>
            </div>
            <div class="invoice-details">
                <div class="invoice-number">INVOICE #<?= htmlspecialchars($order['order_number']) ?></div>
                <div class="invoice-date">Date: <?= date('d F Y', strtotime($order['created_at'])) ?></div>
            </div>
        </div>
        
        <!-- Billing Information -->
        <div class="invoice-section">
            <h3 class="section-title">Billing Information</h3>
            <div class="billing-info">
                <div>
                    <div class="info-group">
                        <div class="info-label">Customer Name</div>
                        <div class="info-value"><?= htmlspecialchars($order['shipping_name'] ?? $order['name'] ?? 'Guest') ?></div>
                    </div>
                    <div class="info-group">
                        <div class="info-label">Email</div>
                        <div class="info-value"><?= htmlspecialchars($order['email'] ?? 'N/A') ?></div>
                    </div>
                    <div class="info-group">
                        <div class="info-label">Phone</div>
                        <div class="info-value"><?= htmlspecialchars($order['shipping_phone'] ?? $order['phone'] ?? 'N/A') ?></div>
                    </div>
                </div>
                <div>
                    <div class="info-group">
                        <div class="info-label">Shipping Address</div>
                        <div class="info-value"><?= nl2br(htmlspecialchars($order['shipping_address'] ?? $order['address'] ?? 'N/A')) ?></div>
                    </div>
                    <div class="info-group">
                        <div class="info-label">Order Status</div>
                        <div class="info-value">
                            <span class="status-badge status-<?= $order['status'] ?>">
                                <?= ucfirst($order['status']) ?>
                            </span>
                        </div>
                    </div>
                    <div class="info-group">
                        <div class="info-label">Payment Status</div>
                        <div class="info-value">
                            <span class="payment-status payment-<?= $order['payment_status'] ?>">
                                <?= ucfirst($order['payment_status']) ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Order Items -->
        <div class="invoice-section">
            <h3 class="section-title">Order Items</h3>
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orderItems as $item): ?>
                        <tr>
                            <td>
                                <div class="product-info">
                                    <img src="assets/img/<?= htmlspecialchars($item['image'] ?? 'placeholder.jpg') ?>" 
                                         alt="<?= htmlspecialchars($item['title']) ?>" 
                                         class="product-image">
                                    <div class="product-details">
                                        <h4><?= htmlspecialchars($item['product_name']) ?></h4>
                                        <p>Size: <?= htmlspecialchars($item['size'] ?? 'N/A') ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="price">Rp <?= number_format($item['price'], 0, ',', '.') ?></td>
                            <td class="quantity"><?= $item['qty'] ?></td>
                            <td class="subtotal">Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Order Summary -->
        <div class="order-summary">
            <div class="summary-row">
                <span>Subtotal:</span>
                <span>Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></span>
            </div>
            <div class="summary-row">
                <span>Shipping:</span>
                <span>Rp 0</span>
            </div>
            <?php if (false): ?>
                <div class="summary-row">
                    <span>Discount:</span>
                    <span>-Rp 0</span>
                </div>
            <?php endif; ?>
            <div class="summary-row total">
                <span>Total:</span>
                <span>Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></span>
            </div>
        </div>
        
        <!-- Actions -->
        <div class="invoice-actions">
            <button class="btn btn-primary" onclick="window.print()">
                <i class="fas fa-print"></i> Print Invoice
            </button>
            <a href="order_details.php?order_number=<?= htmlspecialchars($order['order_number']) ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Order Details
            </a>
        </div>
        
        <!-- Footer -->
        <div class="footer-info">
            <p>Thank you for shopping at URBNFIT!</p>
            <p>If you have any questions about your order, please contact our customer service.</p>
        </div>
    </div>
</body>
</html>
