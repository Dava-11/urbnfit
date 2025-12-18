<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

// Check if order number is provided
if (!isset($_GET['order_number'])) {
    header('Location: index.php');
    exit();
}

$order_number = $_GET['order_number'];

// Get order details
$stmt = $pdo->prepare("
    SELECT o.*, 
           u.name as customer_name, 
           u.email as customer_email
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    WHERE o.order_number = ? AND (o.user_id = ? OR ? IS NULL)
");
$stmt->execute([$order_number, $_SESSION['user_id'] ?? null, $_SESSION['user_id'] ?? null]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: index.php');
    exit();
}

// Get order items
$stmt = $pdo->prepare("
    SELECT oi.*, p.image 
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$stmt->execute([$order['id']]);
$order_items = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="confirmation-page" style="max-width: 1000px; margin: 0 auto; padding: 20px; color: #fff; text-align: center;">
    <div style="background: #1a1a1a; padding: 40px; border-radius: 12px; margin-bottom: 30px;">
        <div style="width: 80px; height: 80px; background: #8ef000; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
            <i class="fas fa-check" style="font-size: 40px; color: #000;"></i>
        </div>
        
        <h1 style="font-family: 'Orbitron'; font-size: 36px; margin-bottom: 15px;">Thank You for Your Order!</h1>
        <p style="font-size: 18px; color: #bbb; margin-bottom: 30px;">
            Your order has been received and is being processed. We'll send you an email with the order details.
        </p>
        
        <div style="background: #2a2a2a; padding: 20px; border-radius: 8px; max-width: 500px; margin: 0 auto 30px;">
            <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                <span style="color: #bbb;">Order Number:</span>
                <span style="font-weight: 600;"><?= htmlspecialchars($order['order_number']) ?></span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                <span style="color: #bbb;">Date:</span>
                <span><?= date('F j, Y', strtotime($order['created_at'])) ?></span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                <span style="color: #bbb;">Total:</span>
                <span style="color: #8ef000; font-weight: 600;">Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></span>
            </div>
            <div style="display: flex; justify-content: space-between;">
                <span style="color: #bbb;">Payment Method:</span>
                <span><?= ucwords(str_replace('_', ' ', $order['payment_method'])) ?></span>
            </div>
        </div>
        
        <div style="display: flex; gap: 15px; justify-content: center; margin-top: 30px;">
            <a href="products.php" class="btn" style="display: inline-block; padding: 12px 24px; background: #333; color: #fff; text-decoration: none; border-radius: 6px; font-weight: 600; font-family: 'Orbitron'; transition: all 0.3s;">
                Continue Shopping
            </a>
            <a href="order_details.php?order_number=<?= $order['order_number'] ?>" class="btn" style="display: inline-block; padding: 12px 24px; background: #8ef000; color: #000; text-decoration: none; border-radius: 6px; font-weight: 600; font-family: 'Orbitron'; transition: all 0.3s;">
                View Order
            </a>
        </div>
    </div>
    
    <div style="background: #1a1a1a; padding: 30px; border-radius: 12px; text-align: left;">
        <h2 style="font-family: 'Orbitron'; font-size: 24px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-box-open" style="color: #8ef000;"></i>
            Order Details
        </h2>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
            <div>
                <h3 style="font-size: 18px; margin-bottom: 15px; color: #8ef000;">Shipping Address</h3>
                <p style="margin: 5px 0;"><?= htmlspecialchars($order['shipping_name']) ?></p>
                <p style="margin: 5px 0; color: #bbb;"><?= htmlspecialchars($order['shipping_phone']) ?></p>
                <p style="margin: 5px 0; color: #bbb;">
                    <?= htmlspecialchars($order['shipping_address']) ?><br>
                    <?= htmlspecialchars($order['shipping_city']) ?>, <?= htmlspecialchars($order['shipping_postal_code']) ?>
                </p>
            </div>
            
            <div>
                <h3 style="font-size: 18px; margin-bottom: 15px; color: #8ef000;">Payment Method</h3>
                <p style="margin: 5px 0; text-transform: capitalize;">
                    <?= str_replace('_', ' ', $order['payment_method']) ?>
                </p>
                <?php if ($order['payment_method'] === 'bank_transfer'): ?>
                <div style="margin-top: 15px; padding: 15px; background: #2a2a2a; border-radius: 6px;">
                    <p style="margin: 0 0 10px 0; font-weight: 600;">Please transfer to:</p>
                    <p style="margin: 5px 0; color: #bbb;">Bank: BCA (Bank Central Asia)</p>
                    <p style="margin: 5px 0; color: #bbb;">Account Number: 1234 5678 9012</p>
                    <p style="margin: 5px 0; color: #bbb;">Account Name: PT Urban Fit Indonesia</p>
                    <p style="margin: 10px 0 0 0; font-size: 14px; color: #ff6b6b;">
                        Please complete your payment within 24 hours to avoid order cancellation.
                    </p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <h3 style="font-size: 18px; margin: 30px 0 15px 0; color: #8ef000;">Order Items</h3>
        <div class="order-items" style="border: 1px solid #333; border-radius: 8px; overflow: hidden;">
            <?php foreach($order_items as $item): ?>
                <div style="display: flex; padding: 15px; border-bottom: 1px solid #333; align-items: center; background: #1f1f1f;">
                    <img src="assets/img/<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['product_name']) ?>" style="width: 80px; height: 80px; object-fit: cover; border-radius: 6px; margin-right: 15px;">
                    <div style="flex: 1;">
                        <div style="font-weight: 500; margin-bottom: 5px;"><?= htmlspecialchars($item['product_name']) ?></div>
                        <div style="display: flex; gap: 15px; font-size: 14px; color: #bbb;">
                            <span>Size: <?= htmlspecialchars($item['size']) ?></span>
                            <span>Qty: <?= $item['qty'] ?></span>
                        </div>
                    </div>
                    <div style="font-weight: 600; color: #8ef000;">
                        Rp <?= number_format($item['subtotal'], 0, ',', '.') ?>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <div style="padding: 15px; background: #2a2a2a; text-align: right;">
                <div style="display: inline-block; text-align: left;">
                    <div style="display: flex; justify-content: space-between; min-width: 200px; margin-bottom: 10px;">
                        <span style="color: #bbb;">Subtotal:</span>
                        <span>Rp <?= number_format($order['total_amount'] - 10000, 0, ',', '.') ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; min-width: 200px; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #444;">
                        <span style="color: #bbb;">Shipping:</span>
                        <span>Rp 10.000</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; min-width: 200px; font-size: 18px; font-weight: 600; margin-top: 10px;">
                        <span>Total:</span>
                        <span style="color: #8ef000;">Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include Font Awesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<style>
    .confirmation-page {
        font-family: 'Montserrat', sans-serif;
    }
    
    .btn {
        transition: all 0.3s ease;
    }
    
    .btn:hover {
        opacity: 0.9;
        transform: translateY(-2px);
    }
    
    @media (max-width: 768px) {
        .confirmation-page {
            padding: 10px;
        }
        
        .order-details-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<?php include 'includes/footer.php'; ?>