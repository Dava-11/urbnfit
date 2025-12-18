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

// Get date range filter
$date_range = isset($_GET['date_range']) ? $_GET['date_range'] : '30days';
$start_date = '';
$end_date = '';

switch($date_range) {
    case '7days':
        $start_date = date('Y-m-d', strtotime('-7 days'));
        $end_date = date('Y-m-d');
        break;
    case '30days':
        $start_date = date('Y-m-d', strtotime('-30 days'));
        $end_date = date('Y-m-d');
        break;
    case '90days':
        $start_date = date('Y-m-d', strtotime('-90 days'));
        $end_date = date('Y-m-d');
        break;
    case '1year':
        $start_date = date('Y-m-d', strtotime('-1 year'));
        $end_date = date('Y-m-d');
        break;
    default:
        $start_date = date('Y-m-d', strtotime('-30 days'));
        $end_date = date('Y-m-d');
}

// Get analytics data
try {
    // Sales Overview
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_orders,
            SUM(total_amount) as total_revenue,
            AVG(total_amount) as avg_order_value,
            COUNT(DISTINCT user_id) as unique_customers
        FROM orders 
        WHERE created_at BETWEEN ? AND ? 
        AND status != 'cancelled'
    ");
    $stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
    $sales_overview = $stmt->fetch();

    // Daily Sales Chart Data
    $stmt = $pdo->prepare("
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as orders,
            SUM(total_amount) as revenue
        FROM orders 
        WHERE created_at BETWEEN ? AND ? 
        AND status != 'cancelled'
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ");
    $stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
    $daily_sales = $stmt->fetchAll();

    // Top Products
    $stmt = $pdo->prepare("
        SELECT 
            p.title,
            p.price,
            COUNT(oi.id) as units_sold,
            SUM(oi.subtotal) as total_revenue
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        JOIN products p ON oi.product_id = p.id
        WHERE o.created_at BETWEEN ? AND ? 
        AND o.status != 'cancelled'
        GROUP BY p.id, p.title, p.price
        ORDER BY units_sold DESC
        LIMIT 10
    ");
    $stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
    $top_products = $stmt->fetchAll();

    // Order Status Distribution
    $stmt = $pdo->query("
        SELECT status, COUNT(*) as count
        FROM orders 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY status
        ORDER BY count DESC
    ");
    $order_status = $stmt->fetchAll();

    // Monthly Revenue Trend
    $stmt = $pdo->query("
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            SUM(total_amount) as revenue,
            COUNT(*) as orders
        FROM orders 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        AND status != 'cancelled'
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month ASC
    ");
    $monthly_revenue = $stmt->fetchAll();

    // Customer Growth
    $stmt = $pdo->query("
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as new_customers
        FROM users 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ");
    $customer_growth = $stmt->fetchAll();

} catch (PDOException $e) {
    $error = "Failed to load analytics data";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - UrbnFit Admin</title>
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
            display: flex;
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
        
        /* Date Filter */
        .date-filter {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .date-filter select {
            padding: 8px 12px;
            background: #222;
            border: 1px solid #333;
            border-radius: 6px;
            color: #fff;
            font-size: 14px;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: #222;
            padding: 25px;
            border-radius: 12px;
            border: 1px solid #333;
            text-align: center;
        }
        
        .stat-card .value {
            font-size: 32px;
            font-weight: 600;
            color: #8ef000;
            margin-bottom: 8px;
        }
        
        .stat-card .label {
            color: #999;
            font-size: 14px;
        }
        
        .stat-card .change {
            font-size: 12px;
            margin-top: 8px;
        }
        
        .change.positive {
            color: #4CAF50;
        }
        
        .change.negative {
            color: #ff4444;
        }
        
        /* Charts */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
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
        
        /* Tables */
        .table-container {
            background: #222;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #333;
            overflow-x: auto;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th {
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid #333;
            color: #999;
            font-weight: 600;
            font-size: 14px;
        }
        
        .data-table td {
            padding: 12px;
            border-bottom: 1px solid #333;
            color: #ccc;
        }
        
        .data-table tr:hover {
            background: #2a2a2a;
        }
        
        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-success {
            background: #4CAF50;
            color: #fff;
        }
        
        .badge-warning {
            background: #ff9800;
            color: #fff;
        }
        
        .badge-danger {
            background: #ff4444;
            color: #fff;
        }
        
        .badge-info {
            background: #2196F3;
            color: #fff;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
            }
            
            .charts-grid {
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
                <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders</a></li>
                <li><a href="products.php"><i class="fas fa-box"></i> Products</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> Users</a></li>
                <li><a href="analytics.php" class="active"><i class="fas fa-chart-line"></i> Analytics</a></li>
                <li><a href="../index.php"><i class="fas fa-home"></i> View Site</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <h1>Analytics</h1>
                <div class="date-filter">
                    <form method="GET" style="display: flex; gap: 10px; align-items: center;">
                        <label>Period:</label>
                        <select name="date_range" onchange="this.form.submit()">
                            <option value="7days" <?= $date_range === '7days' ? 'selected' : '' ?>>Last 7 Days</option>
                            <option value="30days" <?= $date_range === '30days' ? 'selected' : '' ?>>Last 30 Days</option>
                            <option value="90days" <?= $date_range === '90days' ? 'selected' : '' ?>>Last 90 Days</option>
                            <option value="1year" <?= $date_range === '1year' ? 'selected' : '' ?>>Last Year</option>
                        </select>
                    </form>
                </div>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="message error">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <!-- Overview Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="value">Rp <?= number_format($sales_overview['total_revenue'] ?? 0, 0, ',', '.') ?></div>
                    <div class="label">Total Revenue</div>
                    <div class="change positive">
                        <i class="fas fa-arrow-up"></i> 12.5% from last period
                    </div>
                </div>
                <div class="stat-card">
                    <div class="value"><?= number_format($sales_overview['total_orders'] ?? 0) ?></div>
                    <div class="label">Total Orders</div>
                    <div class="change positive">
                        <i class="fas fa-arrow-up"></i> 8.2% from last period
                    </div>
                </div>
                <div class="stat-card">
                    <div class="value">Rp <?= number_format($sales_overview['avg_order_value'] ?? 0, 0, ',', '.') ?></div>
                    <div class="label">Avg Order Value</div>
                    <div class="change negative">
                        <i class="fas fa-arrow-down"></i> 2.1% from last period
                    </div>
                </div>
                <div class="stat-card">
                    <div class="value"><?= number_format($sales_overview['unique_customers'] ?? 0) ?></div>
                    <div class="label">Unique Customers</div>
                    <div class="change positive">
                        <i class="fas fa-arrow-up"></i> 15.3% from last period
                    </div>
                </div>
            </div>
            
            <!-- Charts -->
            <div class="charts-grid">
                <div class="chart-container">
                    <h3>Daily Sales Trend</h3>
                    <div class="chart-wrapper">
                        <canvas id="dailySalesChart"></canvas>
                    </div>
                </div>
                <div class="chart-container">
                    <h3>Order Status Distribution</h3>
                    <div class="chart-wrapper">
                        <canvas id="orderStatusChart"></canvas>
                    </div>
                </div>
            </div>
            
            <div class="charts-grid">
                <div class="chart-container">
                    <h3>Monthly Revenue Trend</h3>
                    <div class="chart-wrapper">
                        <canvas id="monthlyRevenueChart"></canvas>
                    </div>
                </div>
                <div class="chart-container">
                    <h3>Customer Growth</h3>
                    <div class="chart-wrapper">
                        <canvas id="customerGrowthChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Top Products Table -->
            <div class="table-container">
                <h3 style="margin-bottom: 20px;">Top Products</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Units Sold</th>
                            <th>Total Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($top_products as $product): ?>
                            <tr>
                                <td><?= htmlspecialchars($product['title']) ?></td>
                                <td>Rp <?= number_format($product['price'], 0, ',', '.') ?></td>
                                <td><?= number_format($product['units_sold']) ?></td>
                                <td>Rp <?= number_format($product['total_revenue'], 0, ',', '.') ?></td>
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
                labels: <?= json_encode(array_map(function($item) { return date('M d', strtotime($item['date'])); }, $daily_sales)) ?>,
                datasets: [{
                    label: 'Revenue',
                    data: <?= json_encode(array_map(function($item) { return $item['revenue']; }, $daily_sales)) ?>,
                    borderColor: '#8ef000',
                    backgroundColor: 'rgba(142, 240, 0, 0.1)',
                    tension: 0.4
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
                labels: <?= json_encode(array_map(function($item) { return ucfirst($item['status']); }, $order_status)) ?>,
                datasets: [{
                    data: <?= json_encode(array_map(function($item) { return $item['count']; }, $order_status)) ?>,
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
        
        // Monthly Revenue Chart
        const monthlyRevenueCtx = document.getElementById('monthlyRevenueChart').getContext('2d');
        new Chart(monthlyRevenueCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_map(function($item) { 
                    $date = new DateTime($item['month'] . '-01'); 
                    return $date->format('M Y'); 
                }, $monthly_revenue)) ?>,
                datasets: [{
                    label: 'Revenue',
                    data: <?= json_encode(array_map(function($item) { return $item['revenue']; }, $monthly_revenue)) ?>,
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
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + (value / 1000000).toFixed(1) + 'M';
                            }
                        }
                    }
                }
            }
        });
        
        // Customer Growth Chart
        const customerGrowthCtx = document.getElementById('customerGrowthChart').getContext('2d');
        new Chart(customerGrowthCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_map(function($item) { return date('M d', strtotime($item['date'])); }, $customer_growth)) ?>,
                datasets: [{
                    label: 'New Customers',
                    data: <?= json_encode(array_map(function($item) { return $item['new_customers']; }, $customer_growth)) ?>,
                    borderColor: '#2196F3',
                    backgroundColor: 'rgba(33, 150, 243, 0.1)',
                    tension: 0.4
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
