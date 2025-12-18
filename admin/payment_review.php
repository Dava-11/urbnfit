<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/db.php';

// Check if admin is logged in
$stmt = $pdo->prepare("SELECT email FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || $user['email'] !== 'admin@urbnfit.com') {
    header('Location: ../login.php');
    exit();
}

// Handle payment proof review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $proofId = $_POST['proof_id'];
    $status = $_POST['status'];
    $notes = $_POST['notes'] ?? '';
    
    try {
        // Update payment proof status
        $stmt = $pdo->prepare("
            UPDATE payment_proofs 
            SET status = ?, admin_notes = ?, reviewed_at = NOW(), reviewed_by = ?
            WHERE id = ?
        ");
        $stmt->execute([$status, $notes, $_SESSION['user_id'], $proofId]);
        
        // Get order_id
        $stmt = $pdo->prepare("SELECT order_id FROM payment_proofs WHERE id = ?");
        $stmt->execute([$proofId]);
        $paymentProof = $stmt->fetch();
        
        if ($status === 'approved') {
            // Update order status to shipped and payment status to paid
            $stmt = $pdo->prepare("
                UPDATE orders 
                SET status = 'shipped', payment_status = 'paid', payment_proof_status = 'verified'
                WHERE id = ?
            ");
            $stmt->execute([$paymentProof['order_id']]);
        } elseif ($status === 'rejected') {
            // Reset payment proof status
            $stmt = $pdo->prepare("
                UPDATE orders 
                SET payment_proof_status = 'not_uploaded'
                WHERE id = ?
            ");
            $stmt->execute([$paymentProof['order_id']]);
        }
        
        $_SESSION['success'] = "Payment proof " . ucfirst($status) . " successfully";
        header("Location: payment_review.php");
        exit();
        
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        $_SESSION['error'] = "Failed to update payment proof";
        header("Location: payment_review.php");
        exit();
    }
}

// Get all payment proofs with pending status
try {
    $stmt = $pdo->prepare("
        SELECT pp.*, o.order_number, o.total_amount, o.payment_method, u.name as customer_name
        FROM payment_proofs pp
        JOIN orders o ON pp.order_id = o.id
        LEFT JOIN users u ON o.user_id = u.id
        WHERE pp.status = 'pending'
        ORDER BY pp.uploaded_at DESC
    ");
    $stmt->execute();
    $pendingProofs = $stmt->fetchAll();
    
    // Get all payment proofs for history
    $stmt = $pdo->prepare("
        SELECT pp.*, o.order_number, o.total_amount, o.payment_method, u.name as customer_name
        FROM payment_proofs pp
        JOIN orders o ON pp.order_id = o.id
        LEFT JOIN users u ON o.user_id = u.id
        ORDER BY pp.uploaded_at DESC
    ");
    $stmt->execute();
    $allProofs = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $pendingProofs = [];
    $allProofs = [];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Review - URBNFIT Admin</title>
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
            background: #1a1a1a;
            color: #fff;
        }
        
        .admin-container {
            display: block;
            min-height: 100vh;
            position: relative;
            z-index: 1;
        }
        
        /* Sidebar */
        .sidebar {
            width: 250px;
            background: #222;
            border-right: 1px solid #333;
            padding: 20px;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
        }
        
        .sidebar h2 {
            font-family: 'Orbitron', sans-serif;
            font-size: 24px;
            color: #8ef000;
            margin-bottom: 30px;
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu li {
            margin-bottom: 10px;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            color: #ccc;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: #333;
            color: #8ef000;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            padding: 30px;
            background: #1a1a1a;
            margin-left: 250px;
            min-height: 100vh;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #333;
        }
        
        .header h1 {
            font-family: 'Orbitron', sans-serif;
            font-size: 32px;
            color: #fff;
        }
        
        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .message.success {
            background: rgba(76, 175, 80, 0.2);
            color: #4CAF50;
            border: 1px solid #4CAF50;
        }
        
        .message.error {
            background: rgba(244, 67, 54, 0.2);
            color: #ff4444;
            border: 1px solid #ff4444;
        }
        
        .proofs-container {
            display: grid;
            gap: 30px;
        }
        
        .section-title {
            font-family: 'Orbitron', sans-serif;
            font-size: 20px;
            color: #8ef000;
            margin-bottom: 20px;
        }
        
        .proof-card {
            background: #222;
            border-radius: 12px;
            padding: 25px;
            border: 1px solid #333;
        }
        
        .proof-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
        }
        
        .proof-info h3 {
            font-family: 'Orbitron', sans-serif;
            font-size: 18px;
            color: #8ef000;
            margin-bottom: 10px;
        }
        
        .proof-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .proof-details div {
            display: flex;
            justify-content: space-between;
        }
        
        .proof-details span:first-child {
            color: #999;
        }
        
        .proof-details span:last-child {
            font-weight: 600;
            color: #fff;
        }
        
        .proof-image {
            margin-bottom: 20px;
            text-align: center;
        }
        
        .proof-image img {
            max-width: 100%;
            max-height: 400px;
            border-radius: 8px;
            border: 1px solid #333;
        }
        
        .proof-actions {
            display: flex;
            gap: 15px;
            align-items: flex-end;
        }
        
        .proof-form {
            flex: 1;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #999;
            font-size: 14px;
        }
        
        .form-group textarea {
            width: 100%;
            padding: 10px;
            background: #1a1a1a;
            border: 1px solid #333;
            border-radius: 6px;
            color: #fff;
            font-family: 'Montserrat', sans-serif;
            resize: vertical;
            min-height: 80px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-success {
            background: #4CAF50;
            color: #fff;
        }
        
        .btn-success:hover {
            background: #45a049;
        }
        
        .btn-danger {
            background: #ff4444;
            color: #fff;
        }
        
        .btn-danger:hover {
            background: #da190b;
        }
        
        .btn-secondary {
            background: #333;
            color: #fff;
        }
        
        .btn-secondary:hover {
            background: #444;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: capitalize;
        }
        
        .status-pending { background: #FFC107; color: #000; }
        .status-approved { background: #4CAF50; color: #fff; }
        .status-rejected { background: #ff4444; color: #fff; }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 20px;
            color: #666;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .proof-header {
                flex-direction: column;
                gap: 15px;
            }
            
            .proof-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <h2>UrbnFit Admin</h2>
            <ul class="sidebar-menu">
                <li><a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders</a></li>
                <li><a href="products.php"><i class="fas fa-box"></i> Products</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> Users</a></li>
                <li><a href="analytics.php"><i class="fas fa-chart-line"></i> Analytics</a></li>
                <li><a href="payment_review.php" class="active"><i class="fas fa-money-check-alt"></i> Payment Review</a></li>
                <li><a href="../index.php"><i class="fas fa-home"></i> View Site</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <h1>Payment Review</h1>
            </div>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="message success">
                    <?= htmlspecialchars($_SESSION['success']) ?>
                    <?php unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="message error">
                    <?= htmlspecialchars($_SESSION['error']) ?>
                    <?php unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            
            <!-- Pending Payment Proofs -->
            <div class="proofs-container">
                <div>
                    <h2 class="section-title">Pending Payment Proofs (<?= count($pendingProofs) ?>)</h2>
                    
                    <?php if (empty($pendingProofs)): ?>
                        <div class="empty-state">
                            <i class="fas fa-check-circle"></i>
                            <h3>No pending payment proofs</h3>
                            <p>All payment proofs have been reviewed</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($pendingProofs as $proof): ?>
                            <div class="proof-card">
                                <div class="proof-header">
                                    <div class="proof-info">
                                        <h3>Order #<?= htmlspecialchars($proof['order_number']) ?></h3>
                                        <div class="proof-details">
                                            <div>
                                                <span>Customer:</span>
                                                <span><?= htmlspecialchars($proof['customer_name'] ?? 'Guest') ?></span>
                                            </div>
                                            <div>
                                                <span>Amount:</span>
                                                <span>Rp <?= number_format($proof['total_amount'], 0, ',', '.') ?></span>
                                            </div>
                                            <div>
                                                <span>Method:</span>
                                                <span><?= ucfirst($proof['payment_method']) ?></span>
                                            </div>
                                            <div>
                                                <span>Uploaded:</span>
                                                <span><?= date('d M Y H:i', strtotime($proof['uploaded_at'])) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <span class="status-badge status-<?= $proof['status'] ?>">
                                            <?= ucfirst($proof['status']) ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="proof-image">
                                    <img src="<?= htmlspecialchars($proof['file_path']) ?>" alt="Payment Proof">
                                </div>
                                
                                <div class="proof-actions">
                                    <form class="proof-form" method="POST">
                                        <input type="hidden" name="action" value="review">
                                        <input type="hidden" name="proof_id" value="<?= $proof['id'] ?>">
                                        
                                        <div class="form-group">
                                            <label>Admin Notes (Optional)</label>
                                            <textarea name="notes" placeholder="Add notes about this payment proof..."></textarea>
                                        </div>
                                        
                                        <div style="display: flex; gap: 10px;">
                                            <button type="submit" name="status" value="approved" class="btn btn-success">
                                                <i class="fas fa-check"></i> Approve & Ship
                                            </button>
                                            <button type="submit" name="status" value="rejected" class="btn btn-danger">
                                                <i class="fas fa-times"></i> Reject
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- All Payment Proofs History -->
                <div>
                    <h2 class="section-title">Payment Review History</h2>
                    
                    <?php if (empty($allProofs)): ?>
                        <div class="empty-state">
                            <i class="fas fa-history"></i>
                            <h3>No payment proofs found</h3>
                            <p>No payment proofs have been uploaded yet</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($allProofs as $proof): ?>
                            <?php if ($proof['status'] !== 'pending'): ?>
                                <div class="proof-card">
                                    <div class="proof-header">
                                        <div class="proof-info">
                                            <h3>Order #<?= htmlspecialchars($proof['order_number']) ?></h3>
                                            <div class="proof-details">
                                                <div>
                                                    <span>Customer:</span>
                                                    <span><?= htmlspecialchars($proof['customer_name'] ?? 'Guest') ?></span>
                                                </div>
                                                <div>
                                                    <span>Amount:</span>
                                                    <span>Rp <?= number_format($proof['total_amount'], 0, ',', '.') ?></span>
                                                </div>
                                                <div>
                                                    <span>Method:</span>
                                                    <span><?= ucfirst($proof['payment_method']) ?></span>
                                                </div>
                                                <div>
                                                    <span>Reviewed:</span>
                                                    <span><?= date('d M Y H:i', strtotime($proof['reviewed_at'])) ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <div>
                                            <span class="status-badge status-<?= $proof['status'] ?>">
                                                <?= ucfirst($proof['status']) ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <?php if ($proof['admin_notes']): ?>
                                        <div style="background: #1a1a1a; padding: 10px; border-radius: 6px; margin-bottom: 15px;">
                                            <strong>Admin Notes:</strong> <?= htmlspecialchars($proof['admin_notes']) ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="proof-image">
                                        <img src="<?= htmlspecialchars($proof['file_path']) ?>" alt="Payment Proof">
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
