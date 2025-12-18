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
        SELECT o.*, u.name, u.email 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        WHERE o.order_number = ? AND o.user_id = ?
    ");
    $stmt->execute([$orderNumber, $_SESSION['user_id']]);
    $order = $stmt->fetch();
    
    if (!$order) {
        header('Location: account.php');
        exit();
    }
    
    // Check if payment proof already uploaded
    $stmt = $pdo->prepare("SELECT * FROM payment_proofs WHERE order_id = ?");
    $stmt->execute([$order['id']]);
    $paymentProof = $stmt->fetch();
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    header('Location: account.php');
    exit();
}

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['payment_proof'])) {
    $file = $_FILES['payment_proof'];
    
    // Check file size (max 5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        $_SESSION['error'] = "File size must be less than 5MB";
        header("Location: upload_payment.php?order_number=$orderNumber");
        exit();
    }
    
    // Check file type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) {
        $_SESSION['error'] = "Only JPG, PNG, GIF, and WebP files are allowed";
        header("Location: upload_payment.php?order_number=$orderNumber");
        exit();
    }
    
    // Create directory if not exists
    $uploadDir = 'assets/payment_proof/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Generate unique filename
    $fileName = time() . '_' . basename($file['name']);
    $filePath = $uploadDir . $fileName;
    
    // Upload file
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        try {
            // Insert payment proof record
            $stmt = $pdo->prepare("
                INSERT INTO payment_proofs (order_id, file_name, file_path) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$order['id'], $fileName, $filePath]);
            
            // Update order status
            $stmt = $pdo->prepare("
                UPDATE orders SET payment_proof_status = 'uploaded' 
                WHERE id = ?
            ");
            $stmt->execute([$order['id']]);
            
            $_SESSION['success'] = "Payment proof uploaded successfully! We will review it soon.";
            header("Location: account.php");
            exit();
            
        } catch (PDOException $e) {
            error_log("Database error: " . $e->getMessage());
            $_SESSION['error'] = "Failed to save payment proof";
            header("Location: upload_payment.php?order_number=$orderNumber");
            exit();
        }
    } else {
        $_SESSION['error'] = "Failed to upload file";
        header("Location: upload_payment.php?order_number=$orderNumber");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Payment Proof - URBNFIT</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Montserrat:wght@300;400;600&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
        
        .container {
            max-width: 600px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .payment-card {
            background: #fff;
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        
        .header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .header h1 {
            font-family: 'Orbitron', sans-serif;
            font-size: 28px;
            color: #2b2b2b;
            margin-bottom: 10px;
        }
        
        .order-info {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        
        .order-info h3 {
            font-family: 'Orbitron', sans-serif;
            font-size: 16px;
            color: #2b2b2b;
            margin-bottom: 15px;
        }
        
        .order-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .order-details div {
            display: flex;
            justify-content: space-between;
        }
        
        .order-details span:first-child {
            color: #666;
        }
        
        .order-details span:last-child {
            font-weight: 600;
            color: #2b2b2b;
        }
        
        .upload-area {
            border: 2px dashed #ddd;
            border-radius: 8px;
            padding: 40px;
            text-align: center;
            margin-bottom: 20px;
            cursor: pointer;
        }
        
        .upload-area:hover {
            border-color: #2b2b2b;
            background: #f9f9f9;
        }
        
        .upload-area i {
            font-size: 48px;
            color: #2b2b2b;
            margin-bottom: 20px;
        }
        
        .file-input {
            display: none;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #2b2b2b;
            color: #fff;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn:hover {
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
        
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .status-info {
            background: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #ffeaa7;
        }
        
        .actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="payment-card">
            <div class="header">
                <h1>Upload Payment Proof</h1>
                <p>Please upload your payment proof for this order</p>
            </div>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="message error">
                    <?= htmlspecialchars($_SESSION['error']) ?>
                    <?php unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            
            <!-- Order Information -->
            <div class="order-info">
                <h3>Order Information</h3>
                <div class="order-details">
                    <div>
                        <span>Order Number:</span>
                        <span><?= htmlspecialchars($order['order_number']) ?></span>
                    </div>
                    <div>
                        <span>Total Amount:</span>
                        <span>Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></span>
                    </div>
                    <div>
                        <span>Payment Method:</span>
                        <span><?= ucfirst($order['payment_method']) ?></span>
                    </div>
                    <div>
                        <span>Date:</span>
                        <span><?= date('d M Y', strtotime($order['created_at'])) ?></span>
                    </div>
                </div>
            </div>
            
            <?php if ($paymentProof): ?>
                <!-- Payment proof already uploaded -->
                <div class="status-info">
                    <i class="fas fa-clock"></i>
                    <strong>Payment Proof Status:</strong> <?= ucfirst($paymentProof['status']) ?>
                    <br><small>Uploaded on <?= date('d M Y H:i', strtotime($paymentProof['uploaded_at'])) ?></small>
                </div>
                
                <?php if ($paymentProof['status'] === 'pending'): ?>
                    <div class="message">
                        <i class="fas fa-info-circle"></i>
                        Your payment proof is being reviewed. We will notify you once it's verified.
                    </div>
                <?php elseif ($paymentProof['status'] === 'approved'): ?>
                    <div class="message success">
                        <i class="fas fa-check-circle"></i>
                        Your payment has been verified! Your order will be shipped soon.
                    </div>
                <?php elseif ($paymentProof['status'] === 'rejected'): ?>
                    <div class="message error">
                        <i class="fas fa-exclamation-circle"></i>
                        Your payment proof was rejected. Please upload a valid payment proof.
                    </div>
                <?php endif; ?>
                
                <?php if ($paymentProof['status'] === 'rejected'): ?>
                    <div class="upload-area" onclick="document.getElementById('payment_proof').click()">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <h3>Click to upload new payment proof</h3>
                        <p>Max file size: 5MB (JPG, PNG, GIF, WebP)</p>
                    </div>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="file" id="payment_proof" name="payment_proof" class="file-input" accept="image/*">
                        <div class="actions">
                            <button type="submit" class="btn">
                                <i class="fas fa-upload"></i> Upload Payment Proof
                            </button>
                            <a href="account.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Account
                            </a>
                        </div>
                    </form>
                <?php endif; ?>
            <?php else: ?>
                <!-- Upload new payment proof -->
                <div class="upload-area" onclick="document.getElementById('payment_proof').click()">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <h3>Click to upload payment proof</h3>
                    <p>Max file size: 5MB (JPG, PNG, GIF, WebP)</p>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <input type="file" id="payment_proof" name="payment_proof" class="file-input" accept="image/*">
                    <div class="actions">
                        <button type="submit" class="btn">
                            <i class="fas fa-upload"></i> Upload Payment Proof
                        </button>
                        <a href="account.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Account
                        </a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Handle file input click
        document.querySelector('.upload-area').addEventListener('click', function() {
            document.getElementById('payment_proof').click();
        });
    </script>
</body>
</html>
