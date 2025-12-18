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

// Handle user actions - simplified for current database structure
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $userId = $_GET['id'];
    
    try {
        // Don't allow deleting admin users
        $stmt = $pdo->prepare("SELECT email FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if ($user['email'] === 'admin@urbnfit.com') {
            $_SESSION['error'] = "Cannot delete admin users";
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $_SESSION['success'] = "User deleted successfully";
        }
        
        header("Location: users.php");
        exit();
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        $_SESSION['error'] = "Failed to delete user";
        header("Location: users.php");
        exit();
    }
}

// Get users with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search
$search = isset($_GET['search']) ? $_GET['search'] : '';

$where_conditions = ["1=1"];
$params = [];

if (isset($search) && $search !== '') {
    $where_conditions[] = "(name LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Get total users for pagination
$count_sql = "SELECT COUNT(*) as total FROM users $where_clause";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$totalUsers = $stmt->fetch()['total'];
$totalPages = ceil($totalUsers / $limit);

// Get users
$sql = "
    SELECT u.*, 
           COUNT(o.id) as order_count,
           COALESCE(SUM(o.total_amount), 0) as total_spent
    FROM users u 
    LEFT JOIN orders o ON u.id = o.user_id 
    $where_clause
    GROUP BY u.id 
    ORDER BY u.created_at DESC 
    LIMIT $limit OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Management - UrbnFit AdminO</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Opel', sans-serif;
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
        
        .btn-danger {
            background: #ff4444;
            color: #fff;
        }
        
        /* Users Table */
        .users-table-container {
            background: #222;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #333;
            overflow-x: auto;
        }
        
        .users-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .users-table th {
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid #333;
            color: #999;
            font-weight: 600;
            font-size: 14px;
            white-space: nowrap;
        }
        
        .users-table td {
            padding: 12px;
            border-bottom: 1px solid #333;
            color: #ccc;
        }
        
        .users-table tr:hover {
            background: #2a2a2a;
        }
        
        .role-badge,
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: capitalize;
        }
        
        .role-admin { background: #ff4444; color: #fff; }
        .role-customer { background: #2196F3; color: #fff; }
        
        .status-active { background: #4CAF50; color: #fff; }
        .status-inactive { background: #999; color: #fff; }
        .status-banned { background: #ff4444; color: #fff; }
        
        .user-select {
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
        }
        
        .btn-sm {
            padding: 4px 8px;
            font-size: 12px;
        }
        
        /* User Stats */
        .user-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: #222;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #333;
            text-align: center;
        }
        
        .stat-card .value {
            font-size: 24px;
            font-weight: 600;
            color: #8ef000;
            margin-bottom: 5px;
        }
        
        .stat-card .label {
            color: #999;
            font-size: 14px;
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
            
            .users-table-container {
                overflow-x: auto;
            }
            
            .filters {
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
                <li><a href="users.php" class="active"><i class="fas fa-users"></i> Users</a></li>
                <li><a href="analytics.php"><i class="fas fa-chart-line"></i> Analytics</a></li>
                <li><a href="../index.php"><i class="fas fa-home"></i> View Site</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <h1>Users Management</h1>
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
            
            <!-- User Stats -->
            <div class="user-stats">
                <div class="stat-card">
                    <div class="value">
                        <?php 
                        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
                        echo number_format($stmt->fetch()['count']);
                        ?>
                    </div>
                    <div class="label">Total Users</div>
                </div>
                <div class="stat-card">
                    <div class="value">
                        <?php 
                        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
                        echo number_format($stmt->fetch()['count']);
                        ?>
                    </div>
                    <div class="label">New Users (30 days)</div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="filters">
                <form method="GET" style="display: flex; gap: 15px; flex-wrap: wrap; width: 100%;">
                    <div class="filter-group">
                        <label>Search:</label>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Name or Email">
                    </div>
                    
                    <button type="submit" class="btn">Filter</button>
                    <a href="users.php" class="btn btn-secondary">Clear</a>
                </form>
            </div>
            
            <!-- Users Table -->
            <div class="users-table-container">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Orders</th>
                            <th>Total Spent</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 40px; color: #999;">
                                    No users found
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <i class="fas fa-user-circle" style="font-size: 24px; color: #666;"></i>
                                            <div>
                                                <div style="font-weight: 600;"><?= htmlspecialchars($user['name']) ?></div>
                                                <div style="font-size: 12px; color: #999;">ID: #<?= $user['id'] ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                    <td><?= number_format($user['order_count']) ?></td>
                                    <td>Rp <?= number_format($user['total_spent'], 0, ',', '.') ?></td>
                                    <td><?= date('d M Y', strtotime($user['created_at'])) ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($user['email'] !== 'admin@urbnfit.com'): ?>
                                                <a href="?action=delete&id=<?= $user['id'] ?>" 
                                                   class="btn btn-danger btn-sm" 
                                                   onclick="return confirm('Are you sure you want to delete this user?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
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
