<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Simple admin check - check if email is admin@urbnfit.com
$stmt = $pdo->prepare("SELECT email FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || $user['email'] !== 'admin@urbnfit.com') {
    header('Location: ../login.php');
    exit();
}

$baseQuery = $_GET;
unset($baseQuery['edit']);
$returnQuery = http_build_query($baseQuery);
$returnUrl = 'orders.php' . ($returnQuery ? ('?' . $returnQuery) : '');

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $orderId = $_POST['order_id'];
    $newStatus = $_POST['status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$newStatus, $orderId]);
        
        $_SESSION['success'] = "Order status updated successfully";
        header("Location: $returnUrl");
        exit();
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        $_SESSION['error'] = "Failed to update order status";
        header("Location: $returnUrl");
        exit();
    }
}

// Handle order update (edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_order') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $shippingName = trim($_POST['shipping_name'] ?? '');
    $shippingPhone = trim($_POST['shipping_phone'] ?? '');
    $shippingAddress = trim($_POST['shipping_address'] ?? '');
    $shippingCity = trim($_POST['shipping_city'] ?? '');
    $shippingPostalCode = trim($_POST['shipping_postal_code'] ?? '');
    $paymentStatus = trim($_POST['payment_status'] ?? 'pending');
    $status = trim($_POST['status'] ?? 'pending');

    $allowedStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
    $allowedPaymentStatuses = ['pending', 'paid', 'failed'];

    if ($orderId <= 0) {
        $_SESSION['error'] = 'Invalid order';
        header("Location: $returnUrl");
        exit();
    }

    if (!in_array($status, $allowedStatuses, true) || !in_array($paymentStatus, $allowedPaymentStatuses, true)) {
        $_SESSION['error'] = 'Invalid status values';
        header("Location: $returnUrl");
        exit();
    }

    try {
        $stmt = $pdo->prepare("UPDATE orders SET status = ?, payment_status = ?, shipping_name = ?, shipping_phone = ?, shipping_address = ?, shipping_city = ?, shipping_postal_code = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([
            $status,
            $paymentStatus,
            $shippingName,
            $shippingPhone,
            $shippingAddress,
            $shippingCity,
            $shippingPostalCode,
            $orderId
        ]);

        $_SESSION['success'] = 'Order updated successfully';
        header("Location: $returnUrl");
        exit();
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        $_SESSION['error'] = 'Failed to update order';
        header("Location: $returnUrl");
        exit();
    }
}

// Handle order delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_order') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    if ($orderId <= 0) {
        $_SESSION['error'] = 'Invalid order';
        header("Location: $returnUrl");
        exit();
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
        $stmt->execute([$orderId]);

        $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
        $stmt->execute([$orderId]);

        $pdo->commit();

        $_SESSION['success'] = 'Order deleted successfully';
        header("Location: $returnUrl");
        exit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Database error: " . $e->getMessage());
        $_SESSION['error'] = 'Failed to delete order';
        header("Location: $returnUrl");
        exit();
    }
}

// Get orders with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search and filter
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

$where_conditions = ["1=1"];
$params = [];

if ($search) {
    $where_conditions[] = "(o.order_number LIKE ? OR u.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status_filter) {
    $where_conditions[] = "o.status = ?";
    $params[] = $status_filter;
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Get total orders for pagination
$count_sql = "
    SELECT COUNT(*) as total 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    $where_clause
";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$totalOrders = $stmt->fetch()['total'];
$totalPages = ceil($totalOrders / $limit);

// Get orders
$sql = "
    SELECT o.*, u.name as username 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    $where_clause
    ORDER BY o.created_at DESC 
    LIMIT $limit OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$editOrder = null;
$editOrderId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
if ($editOrderId > 0) {
    $stmt = $pdo->prepare("SELECT o.*, u.name as username FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.id = ?");
    $stmt->execute([$editOrderId]);
    $editOrder = $stmt->fetch();
    if (!$editOrder) {
        $_SESSION['error'] = 'Order not found';
        header("Location: $returnUrl");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Management - UrbnFit Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
            overflow-x: auto;
        }
        
        /* Remove any overlays from parent site */
        body::before,
        body::after {
            display: none !important;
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
        
        /* Filters */
        .filters {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .filter-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .filter-group label {
            color: #999;
            font-size: 14px;
        }
        
        .filter-group input,
        .filter-group select {
            padding: 8px 12px;
            background: #222;
            border: 1px solid #333;
            border-radius: 6px;
            color: #fff;
            font-size: 14px;
        }
        
        .btn {
            padding: 8px 16px;
            background: #8ef000;
            color: #000;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn:hover {
            opacity: 0.9;
        }
        
        .btn-secondary {
            background: #333;
            color: #fff;
        }
        
        /* Orders Table */
        .orders-table-container {
            background: #222;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #333;
            overflow-x: auto;
        }
        
        .orders-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .orders-table th {
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid #333;
            color: #999;
            font-weight: 600;
            font-size: 14px;
            white-space: nowrap;
        }
        
        .orders-table td {
            padding: 12px;
            border-bottom: 1px solid #333;
            color: #ccc;
            vertical-align: middle;
        }

        .orders-table th:last-child,
        .orders-table td:last-child {
            text-align: center;
            white-space: nowrap;
            width: 140px;
        }
        
        .orders-table tr:hover {
            background: #2a2a2a;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: capitalize;
        }
        
        .status-pending { background: #FFC107; color: #000; }
        .status-processing { background: #2196F3; color: #fff; }
        .status-shipped { background: #9C27B0; color: #fff; }
        .status-delivered { background: #4CAF50; color: #fff; }
        .status-cancelled { background: #ff4444; color: #fff; }
        
        .status-select {
            padding: 4px 8px;
            background: #333;
            border: 1px solid #444;
            border-radius: 4px;
            color: #fff;
            font-size: 12px;
            cursor: pointer;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
            justify-content: center;
            align-items: center;
        }
        
        .btn-sm {
            padding: 4px 8px;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }
        
        .btn-view {
            background: #2196F3;
            color: #fff;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
        }
        
        .pagination a,
        .pagination span {
            padding: 8px 12px;
            background: #333;
            color: #ccc;
            text-decoration: none;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .pagination a:hover {
            background: #444;
            color: #fff;
        }
        
        .pagination .current {
            background: #8ef000;
            color: #000;
        }
        
        /* Messages */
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

        .edit-order-card {
            background: #222;
            border: 1px solid #333;
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 20px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 28px rgba(0, 0, 0, 0.35);
        }

        .edit-order-card::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, #8ef000 0%, rgba(142, 240, 0, 0.25) 70%, rgba(142, 240, 0, 0) 100%);
        }

        .edit-order-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 14px;
        }

        .edit-order-title {
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 0;
        }

        .edit-order-title h2 {
            font-family: 'Orbitron', sans-serif;
            font-size: 18px;
            margin: 0;
            color: #fff;
            letter-spacing: 0.2px;
        }

        .edit-order-meta {
            font-size: 13px;
            color: #aaa;
            line-height: 1.4;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .edit-close {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: #1a1a1a;
            border: 1px solid #333;
            color: #ccc;
            text-decoration: none;
            font-size: 18px;
            line-height: 1;
            transition: all 0.2s ease;
            flex: 0 0 auto;
        }

        .edit-close:hover {
            border-color: #8ef000;
            color: #8ef000;
            transform: translateY(-1px);
        }

        .edit-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        .edit-grid .full {
            grid-column: 1 / -1;
        }

        .edit-order-card label {
            display: block;
            font-size: 12px;
            color: #aaa;
            margin-bottom: 6px;
        }

        .edit-order-card input,
        .edit-order-card textarea,
        .edit-order-card select {
            width: 100%;
            padding: 10px 12px;
            background: #1a1a1a;
            border: 1px solid #333;
            border-radius: 10px;
            color: #fff;
            font-size: 14px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .edit-order-card textarea {
            resize: vertical;
            min-height: 92px;
        }

        .edit-order-card input:focus,
        .edit-order-card textarea:focus,
        .edit-order-card select:focus {
            outline: none;
            border-color: #8ef000;
            box-shadow: 0 0 0 3px rgba(142, 240, 0, 0.15);
        }

        .edit-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid #333;
        }

        .edit-order-card .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border-radius: 10px;
        }

        .btn-danger {
            background: #ff4444;
            color: #fff;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .filters {
                flex-direction: column;
            }

            .edit-grid {
                grid-template-columns: 1fr;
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
                <li><a href="orders.php" class="active"><i class="fas fa-shopping-cart"></i> Orders</a></li>
                <li><a href="products.php"><i class="fas fa-box"></i> Products</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> Users</a></li>
                <li><a href="analytics.php"><i class="fas fa-chart-line"></i> Analytics</a></li>
                <li><a href="../index.php"><i class="fas fa-home"></i> View Site</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <h1>Orders Management</h1>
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
            
            <!-- Filters -->
            <div class="filters">
                <form method="GET" style="display: flex; gap: 15px; flex-wrap: wrap; width: 100%;">
                    <div class="filter-group">
                        <label>Search:</label>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Order # or Customer">
                    </div>
                    
                    <div class="filter-group">
                        <label>Status:</label>
                        <select name="status">
                            <option value="">All Status</option>
                            <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="processing" <?= $status_filter === 'processing' ? 'selected' : '' ?>>Processing</option>
                            <option value="shipped" <?= $status_filter === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                            <option value="delivered" <?= $status_filter === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                            <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn">Filter</button>
                    <a href="orders.php" class="btn btn-secondary">Clear</a>
                </form>
            </div>

            <?php if ($editOrder): ?>
                <div class="edit-order-card">
                    <div class="edit-order-header">
                        <div class="edit-order-title">
                            <h2>Update Order</h2>
                            <div class="edit-order-meta">
                                #<?= htmlspecialchars($editOrder['order_number']) ?>
                                <?php if (!empty($editOrder['username'])): ?>
                                    • <?= htmlspecialchars($editOrder['username']) ?>
                                <?php endif; ?>
                                <?php if (!empty($editOrder['created_at'])): ?>
                                    • <?= date('d M Y H:i', strtotime($editOrder['created_at'])) ?>
                                <?php endif; ?>
                                <?php if (isset($editOrder['total_amount'])): ?>
                                    • Rp <?= number_format((float)$editOrder['total_amount'], 0, ',', '.') ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <a class="edit-close" href="<?= htmlspecialchars($returnUrl) ?>" aria-label="Close">&times;</a>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="action" value="update_order">
                        <input type="hidden" name="order_id" value="<?= (int)$editOrder['id'] ?>">

                        <div class="edit-grid">
                            <div>
                                <label>Order Status</label>
                                <select name="status">
                                    <option value="pending" <?= $editOrder['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="processing" <?= $editOrder['status'] === 'processing' ? 'selected' : '' ?>>Processing</option>
                                    <option value="shipped" <?= $editOrder['status'] === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                                    <option value="delivered" <?= $editOrder['status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                                    <option value="cancelled" <?= $editOrder['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                </select>
                            </div>

                            <div>
                                <label>Payment Status</label>
                                <select name="payment_status">
                                    <option value="pending" <?= $editOrder['payment_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="paid" <?= $editOrder['payment_status'] === 'paid' ? 'selected' : '' ?>>Paid</option>
                                    <option value="failed" <?= $editOrder['payment_status'] === 'failed' ? 'selected' : '' ?>>Failed</option>
                                </select>
                            </div>

                            <div>
                                <label>Shipping Name</label>
                                <input type="text" name="shipping_name" value="<?= htmlspecialchars($editOrder['shipping_name'] ?? '') ?>" required>
                            </div>

                            <div>
                                <label>Shipping Phone</label>
                                <input type="text" name="shipping_phone" value="<?= htmlspecialchars($editOrder['shipping_phone'] ?? '') ?>" required>
                            </div>

                            <div class="full">
                                <label>Shipping Address</label>
                                <textarea name="shipping_address" required><?= htmlspecialchars($editOrder['shipping_address'] ?? '') ?></textarea>
                            </div>

                            <div>
                                <label>City</label>
                                <input type="text" name="shipping_city" value="<?= htmlspecialchars($editOrder['shipping_city'] ?? '') ?>" required>
                            </div>

                            <div>
                                <label>Postal Code</label>
                                <input type="text" name="shipping_postal_code" value="<?= htmlspecialchars($editOrder['shipping_postal_code'] ?? '') ?>" required>
                            </div>
                        </div>

                        <div class="edit-actions">
                            <a class="btn btn-secondary" href="<?= htmlspecialchars($returnUrl) ?>">Cancel</a>
                            <button type="submit" class="btn">Save Changes</button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
            
            <!-- Orders Table -->
            <div class="orders-table-container">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 40px; color: #999;">
                                    No orders found
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td><?= htmlspecialchars($order['order_number']) ?></td>
                                    <td><?= htmlspecialchars($order['username'] ?? 'Guest') ?></td>
                                    <td>Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                            <select name="status" class="status-select" onchange="this.form.submit()">
                                                <option value="pending" <?= $order['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="processing" <?= $order['status'] === 'processing' ? 'selected' : '' ?>>Processing</option>
                                                <option value="shipped" <?= $order['status'] === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                                                <option value="delivered" <?= $order['status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                                                <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= $order['payment_status'] ?>">
                                            <?= ucfirst($order['payment_status']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d M Y', strtotime($order['created_at'])) ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="orders.php?<?= htmlspecialchars(http_build_query(array_merge($baseQuery, ['edit' => (int)$order['id']]))) ?>" class="btn btn-sm btn-secondary">
                                                <i class="fas fa-pen"></i> Edit
                                            </a>

                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Hapus pesanan ini? Tindakan ini tidak dapat dibatalkan.');">
                                                <input type="hidden" name="action" value="delete_order">
                                                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="current"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
    
    <script>
        // Clean up any overlays from parent site
        document.addEventListener('DOMContentLoaded', function() {
            // Remove any modal overlays
            const modals = document.querySelectorAll('.modal, .popup, .overlay');
            modals.forEach(modal => modal.remove());
            
            // Remove any backdrop elements
            const backdrops = document.querySelectorAll('.modal-backdrop, .popup-backdrop, [class*="overlay"]');
            backdrops.forEach(backdrop => backdrop.remove());
            
            // Reset body styles
            document.body.style.overflow = '';
            document.body.style.position = '';
            document.body.classList.remove('modal-open', 'popup-open');
            
            // Remove any inline styles that might cause issues
            document.body.removeAttribute('style');
        });
    </script>
</body>
</html>
