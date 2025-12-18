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

// Get statistics
try {
    // Total orders
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM orders");
    $totalOrders = $stmt->fetch()['total'];
    
    // Total revenue
    $stmt = $pdo->query("SELECT SUM(total_amount) as total FROM orders WHERE status != 'cancelled'");
    $totalRevenue = $stmt->fetch()['total'] ?? 0;
    
    // Total products
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM products");
    $totalProducts = $stmt->fetch()['total'];
    
    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $totalUsers = $stmt->fetch()['total'];
    
    // Recent orders
    $stmt = $pdo->query("
        SELECT o.*, u.name as username 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        ORDER BY o.created_at DESC 
        LIMIT 5
    ");
    $recentOrders = $stmt->fetchAll();
    
    // Order status breakdown
    $stmt = $pdo->query("
        SELECT status, COUNT(*) as count 
        FROM orders 
        GROUP BY status
    ");
    $orderStats = $stmt->fetchAll();
    
    // Daily sales for last 7 days
    $stmt = $pdo->query("
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as orders,
            SUM(total_amount) as revenue
        FROM orders 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        AND status != 'cancelled'
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ");
    $dailySales = $stmt->fetchAll();
    
    // Top products
    $stmt = $pdo->query("
        SELECT 
            p.title,
            COUNT(oi.id) as units_sold
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        JOIN products p ON oi.product_id = p.id
        WHERE o.status != 'cancelled'
        GROUP BY p.id, p.title
        ORDER BY units_sold DESC
        LIMIT 5
    ");
    $topProducts = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $error = "Failed to load dashboard data";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - UrbnFit</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid #333;
        }
        
        .header h1 {
            font-family: 'Orbitron', sans-serif;
            font-size: 32px;
            color: #fff;
        }
        
        .header .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            color: #ccc;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        /* Charts Grid */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .chart-container {
            background: #222;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #333;
        }
        
        .chart-container h3 {
            margin-bottom: 20px;
            color: #fff;
            font-size: 18px;
        }
        
        .chart-wrapper {
            position: relative;
            height: 300px;
        }
        
        .stat-card {
            background: #222;
            padding: 25px;
            border-radius: 12px;
            border: 1px solid #333;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
        }
        
        .stat-card .icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            font-size: 20px;
        }
        
        .stat-card.orders .icon {
            background: rgba(142, 240, 0, 0.2);
            color: #8ef000;
        }
        
        .stat-card.revenue .icon {
            background: rgba(76, 175, 80, 0.2);
            color: #4CAF50;
        }
        
        .stat-card.products .icon {
            background: rgba(33, 150, 243, 0.2);
            color: #2196F3;
        }
        
        .stat-card.users .icon {
            background: rgba(255, 152, 0, 0.2);
            color: #FF9800;
        }
        
        .stat-card h3 {
            font-size: 14px;
            color: #999;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        
        .stat-card .value {
            font-size: 28px;
            font-weight: 600;
            color: #fff;
        }
        
        /* Charts Section */
        .charts-section {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .chart-card {
            background: #222;
            padding: 25px;
            border-radius: 12px;
            border: 1px solid #333;
        }
        
        .chart-card h3 {
            font-size: 18px;
            margin-bottom: 20px;
            color: #fff;
        }
        
        /* Recent Orders */
        .recent-orders {
            background: #222;
            padding: 25px;
            border-radius: 12px;
            border: 1px solid #333;
        }
        
        .recent-orders h3 {
            font-size: 18px;
            margin-bottom: 20px;
            color: #fff;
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
        }
        
        .orders-table td {
            padding: 12px;
            border-bottom: 1px solid #333;
            color: #ccc;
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
            
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .charts-section {
            grid-template-columns: 1fr;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <h2>UrbnFit Admin</h2>
            <ul class="sidebar-menu">
                <li><a href="index.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders</a></li>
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
                <h1>Dashboard</h1>
                <div class="user-info">
                    <span>Welcome, Admin</span>
                    <i class="fas fa-user-circle" style="font-size: 24px;"></i>
                </div>
            </div>
            
            <?php if (isset($error)): ?>
                <div style="background: #ff4444; color: #fff; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card orders">
                    <div class="icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <h3>Total Orders</h3>
                    <div class="value"><?= number_format($totalOrders) ?></div>
                </div>
                
                <div class="stat-card revenue">
                    <div class="icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <h3>Total Revenue</h3>
                    <div class="value">Rp <?= number_format($totalRevenue, 0, ',', '.') ?></div>
                </div>
                
                <div class="stat-card products">
                    <div class="icon">
                        <i class="fas fa-box"></i>
                    </div>
                    <h3>Total Products</h3>
                    <div class="value"><?= number_format($totalProducts) ?></div>
                </div>
                
                <div class="stat-card users">
                    <div class="icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>Total Users</h3>
                    <div class="value"><?= number_format($totalUsers) ?></div>
                </div>
            </div>
            
            <!-- Charts Section -->
            <div class="charts-grid">
                <div class="chart-container">
                    <h3>Daily Sales (7 Days)</h3>
                    <div class="chart-wrapper">
                        <canvas id="dailySalesChart"></canvas>
                    </div>
                </div>
                <div class="chart-container">
                    <h3>Order Status</h3>
                    <div class="chart-wrapper">
                        <canvas id="orderStatusChart"></canvas>
                    </div>
                </div>
            </div>
            
            <div class="charts-grid">
                <div class="chart-container">
                    <h3>Top Products</h3>
                    <div class="chart-wrapper">
                        <canvas id="topProductsChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Recent Orders -->
            <div class="recent-orders">
                <h3>Recent Orders</h3>
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td><?= htmlspecialchars($order['order_number']) ?></td>
                                <td><?= htmlspecialchars($order['username'] ?? 'Guest') ?></td>
                                <td>Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></td>
                                <td>
                                    <span class="status-badge status-<?= $order['status'] ?>">
                                        <?= ucfirst($order['status']) ?>
                                    </span>
                                </td>
                                <td><?= date('d M Y', strtotime($order['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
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
        
        // Chart.js Configuration
        Chart.defaults.color = '#ccc';
        Chart.defaults.borderColor = '#333';
        
        // Daily Sales Chart
        const dailySalesCtx = document.getElementById('dailySalesChart').getContext('2d');
        new Chart(dailySalesCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_map(function($item) { return date('M d', strtotime($item['date'])); }, $dailySales)) ?>,
                datasets: [{
                    label: 'Revenue',
                    data: <?= json_encode(array_map(function($item) { return $item['revenue']; }, $dailySales)) ?>,
                    borderColor: '#8ef000',
                    backgroundColor: 'rgba(142, 240, 0, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + value.toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
        
        // Order Status Chart
        const orderStatusCtx = document.getElementById('orderStatusChart').getContext('2d');
        new Chart(orderStatusCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_map(function($item) { return ucfirst($item['status']); }, $orderStats)) ?>,
                datasets: [{
                    data: <?= json_encode(array_map(function($item) { return $item['count']; }, $orderStats)) ?>,
                    backgroundColor: [
                        '#4CAF50',
                        '#ff9800',
                        '#2196F3',
                        '#ff4444',
                        '#9C27B0'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
        
        // Top Products Chart
        const topProductsCtx = document.getElementById('topProductsChart').getContext('2d');
        new Chart(topProductsCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_map(function($item) { return strlen($item['title']) > 20 ? substr($item['title'], 0, 20) . '...' : $item['title']; }, $topProducts)) ?>,
                datasets: [{
                    label: 'Units Sold',
                    data: <?= json_encode(array_map(function($item) { return $item['units_sold']; }, $topProducts)) ?>,
                    backgroundColor: '#8ef000'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>
