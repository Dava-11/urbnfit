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

// Handle product actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_product') {
        $title = $_POST['name'];
        $description = $_POST['description'];
        $price = $_POST['price'];
        $category = $_POST['category'];
        $image = $_POST['image'] ?? '';
        $sizes = $_POST['sizes'] ?? [];
        $stocks = $_POST['stocks'] ?? [];
        
        // Handle file upload
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['product_image'];
            $fileName = time() . '_' . basename($file['name']);
            $targetPath = '../assets/img/' . $fileName;
            
            // Check file size (max 5MB)
            if ($file['size'] > 5 * 1024 * 1024) {
                $_SESSION['error'] = "File size must be less than 5MB";
                header("Location: products.php");
                exit();
            }
            
            // Check file type
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($file['type'], $allowedTypes)) {
                $_SESSION['error'] = "Only JPG, PNG, GIF, and WebP files are allowed";
                header("Location: products.php");
                exit();
            }
            
            // Upload file
            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $image = $fileName;
            }
        }
        
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("INSERT INTO products (title, description, price, image, category) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$title, $description, $price, $image, $category]);
            $productId = $pdo->lastInsertId();
            
            // Insert sizes
            if (!empty($sizes)) {
                $sizeStmt = $pdo->prepare("INSERT INTO product_sizes (product_id, size_label, stock) VALUES (?, ?, ?)");
                foreach ($sizes as $index => $size) {
                    if (!empty($size) && isset($stocks[$index])) {
                        $sizeStmt->execute([$productId, $size, $stocks[$index] ?? 0]);
                    }
                }
            }
            
            $pdo->commit();
            $_SESSION['success'] = "Product added successfully";
            header("Location: products.php");
            exit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Database error: " . $e->getMessage());
            $_SESSION['error'] = "Failed to add product";
            header("Location: products.php");
            exit();
        }
    }
    
    if ($_POST['action'] === 'update_product') {
        $productId = $_POST['product_id'];
        $title = $_POST['name'];
        $description = $_POST['description'];
        $price = $_POST['price'];
        $category = $_POST['category'];
        $image = $_POST['image'] ?? '';
        $sizes = $_POST['sizes'] ?? [];
        $stocks = $_POST['stocks'] ?? [];
        
        // Handle file upload
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['product_image'];
            $fileName = time() . '_' . basename($file['name']);
            $targetPath = '../assets/img/' . $fileName;
            
            // Check file size (max 5MB)
            if ($file['size'] > 5 * 1024 * 1024) {
                $_SESSION['error'] = "File size must be less than 5MB";
                header("Location: products.php");
                exit();
            }
            
            // Check file type
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($file['type'], $allowedTypes)) {
                $_SESSION['error'] = "Only JPG, PNG, GIF, and WebP files are allowed";
                header("Location: products.php");
                exit();
            }
            
            // Upload file
            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $image = $fileName;
            }
        }
        
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("UPDATE products SET title = ?, description = ?, price = ?, image = ?, category = ? WHERE id = ?");
            $stmt->execute([$title, $description, $price, $image, $category, $productId]);
            
            // Delete existing sizes
            $deleteStmt = $pdo->prepare("DELETE FROM product_sizes WHERE product_id = ?");
            $deleteStmt->execute([$productId]);
            
            // Insert new sizes
            if (!empty($sizes)) {
                $sizeStmt = $pdo->prepare("INSERT INTO product_sizes (product_id, size_label, stock) VALUES (?, ?, ?)");
                foreach ($sizes as $index => $size) {
                    if (!empty($size) && isset($stocks[$index])) {
                        $sizeStmt->execute([$productId, $size, $stocks[$index] ?? 0]);
                    }
                }
            }
            
            $pdo->commit();
            $_SESSION['success'] = "Product updated successfully";
            header("Location: products.php");
            exit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Database error: " . $e->getMessage());
            $_SESSION['error'] = "Failed to update product";
            header("Location: products.php");
            exit();
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $productId = $_GET['id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        
        $_SESSION['success'] = "Product deleted successfully";
        header("Location: products.php");
        exit();
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        $_SESSION['error'] = "Failed to delete product";
        header("Location: products.php");
        exit();
    }
}

// Get products with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search
$search = isset($_GET['search']) ? $_GET['search'] : '';

$where_conditions = ["1=1"];
$params = [];

if (isset($search) && $search !== '') {
    $where_conditions[] = "(title LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total products for pagination
$count_sql = "SELECT COUNT(*) as total FROM products $where_clause";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$totalProducts = $stmt->fetch()['total'];
$totalPages = ceil($totalProducts / $limit);

// Get products
$sql = "SELECT * FROM products $where_clause ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get product for editing
$editingProduct = null;
$editingSizes = [];
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $editingProduct = $stmt->fetch();
    
    if ($editingProduct) {
        $sizeStmt = $pdo->prepare("SELECT * FROM product_sizes WHERE product_id = ? ORDER BY size_label");
        $sizeStmt->execute([$editingProduct['id']]);
        $editingSizes = $sizeStmt->fetchAll();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products Management - UrbnFit Admin</title>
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
        
        /* Product Form */
        .product-form {
            background: #222;
            padding: 25px;
            border-radius: 12px;
            border: 1px solid #333;
            margin-bottom: 30px;
        }
        
        .product-form h3 {
            margin-bottom: 20px;
            color: #fff;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            margin-bottom: 8px;
            color: #999;
            font-size: 14px;
        }
        
                        .form-group input,
        .form-group textarea,
        .form-group select {
            padding: 10px;
            background: #1a1a1a;
            border: 1px solid #333;
            border-radius: 6px;
            color: #fff;
            font-size: 14px;
        }
        
        .sizes-section {
            background: #1a1a1a;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .sizes-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .sizes-grid {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .size-item {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .size-item input[type="text"] {
            width: 80px;
        }
        
        .size-item input[type="number"] {
            flex: 1;
        }
        
        .btn-remove-size {
            background: #ff4444;
            color: #fff;
            border: none;
            border-radius: 4px;
            padding: 5px 8px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .btn-remove-size:hover {
            background: #cc0000;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 10px 20px;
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
        
        /* Search */
        .search-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .search-bar input {
            flex: 1;
            padding: 10px;
            background: #222;
            border: 1px solid #333;
            border-radius: 6px;
            color: #fff;
        }
        
        /* Products Grid */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            align-items: start;
        }
        
        .product-card {
            background: #222;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #333;
            transition: transform 0.3s;
            height: 450px;
            width: 100%;
            display: flex;
            flex-direction: column;
            box-sizing: border-box;
        }
        
        .product-card:hover {
            transform: translateY(-2px);
        }
        
        .product-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: #333;
        }
        
        .product-info {
            padding: 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .product-name {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #fff;
        }
        
        .product-description {
            color: #999;
            font-size: 14px;
            margin-bottom: 12px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            flex: 1;
        }
        
        .product-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .product-price {
            font-size: 20px;
            font-weight: 600;
            color: #8ef000;
        }
        
        .product-category {
            background: #333;
            color: #ccc;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
        }
        
        .product-actions {
            display: flex;
            gap: 8px;
            margin-top: auto;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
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
        
        /* Empty State */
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
            
            .products-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .form-grid {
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
                <li><a href="products.php" class="active"><i class="fas fa-box"></i> Products</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> Users</a></li>
                <li><a href="analytics.php"><i class="fas fa-chart-line"></i> Analytics</a></li>
                <li><a href="../index.php"><i class="fas fa-home"></i> View Site</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <h1>Products Management</h1>
                <button class="btn" onclick="toggleForm()">
                    <i class="fas fa-plus"></i> Add Product
                </button>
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
            
            <!-- Product Form -->
            <div class="product-form" id="productForm" style="display: <?= $editingProduct ? 'block' : 'none' ?>;">
                <h3><?= $editingProduct ? 'Edit Product' : 'Add New Product' ?></h3>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="<?= $editingProduct ? 'update_product' : 'add_product' ?>">
                    <?php if ($editingProduct): ?>
                        <input type="hidden" name="product_id" value="<?= $editingProduct['id'] ?>">
                    <?php endif; ?>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Product Name</label>
                            <input type="text" name="name" value="<?= $editingProduct['title'] ?? '' ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Price</label>
                            <input type="number" name="price" value="<?= $editingProduct['price'] ?? '' ?>" step="0.01" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Product Image</label>
                            <input type="file" name="product_image" accept="image/*">
                            <small style="color: #999; font-size: 12px;">Max file size: 5MB (JPG, PNG, GIF, WebP)</small>
                            <?php if ($editingProduct && $editingProduct['image']): ?>
                                <div style="margin-top: 10px;">
                                    <img src="../assets/img/<?= htmlspecialchars($editingProduct['image']) ?>" 
                                         alt="<?= htmlspecialchars($editingProduct['title']) ?>" 
                                         style="max-width: 100px; max-height: 100px; border-radius: 4px;">
                                </div>
                                <input type="hidden" name="image" value="<?= $editingProduct['image'] ?>">
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label>Category</label>
                            <select name="category" required>
                                <option value="">Select Category</option>
                                <option value="men" <?= ($editingProduct['category'] ?? '') === 'men' ? 'selected' : '' ?>>Men</option>
                                <option value="women" <?= ($editingProduct['category'] ?? '') === 'women' ? 'selected' : '' ?>>Women</option>
                                <option value="kids" <?= ($editingProduct['category'] ?? '') === 'kids' ? 'selected' : '' ?>>Kids</option>
                                <option value="unisex" <?= ($editingProduct['category'] ?? '') === 'unisex' ? 'selected' : '' ?>>Unisex</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" required><?= $editingProduct['description'] ?? '' ?></textarea>
                    </div>
                    
                    <div class="sizes-section">
                        <div class="sizes-header">
                            <h4>Product Sizes</h4>
                            <button type="button" class="btn btn-secondary" onclick="addSize()">Add Size</button>
                        </div>
                        <div class="sizes-grid" id="sizesContainer">
                            <?php if ($editingProduct && !empty($editingSizes)): ?>
                                <?php foreach ($editingSizes as $index => $size): ?>
                                    <div class="size-item">
                                        <input type="text" name="sizes[]" value="<?= htmlspecialchars($size['size_label']) ?>" placeholder="Size" required>
                                        <input type="number" name="stocks[]" value="<?= htmlspecialchars($size['stock']) ?>" placeholder="Stock" min="0" required>
                                        <button type="button" class="btn-remove-size" onclick="removeSize(this)">×</button>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="size-item">
                                    <input type="text" name="sizes[]" placeholder="Size" required>
                                    <input type="number" name="stocks[]" placeholder="Stock" min="0" required>
                                    <button type="button" class="btn-remove-size" onclick="removeSize(this)">×</button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn">
                            <?= $editingProduct ? 'Update Product' : 'Add Product' ?>
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="toggleForm()">Cancel</button>
                    </div>
                </form>
            </div>
            
            <!-- Search -->
            <div class="search-bar">
                <form method="GET" style="display: flex; gap: 10px; width: 100%;">
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search products...">
                    <button type="submit" class="btn">Search</button>
                    <a href="products.php" class="btn btn-secondary">Clear</a>
                </form>
            </div>
            
            <!-- Products Grid -->
            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <h3>No products found</h3>
                    <p>Start by adding your first product</p>
                </div>
            <?php else: ?>
                <div class="products-grid">
                    <?php foreach ($products as $product): ?>
                        <div class="product-card">
                            <img src="../assets/img/<?= htmlspecialchars($product['image'] ?? 'placeholder.jpg') ?>" 
                                 alt="<?= htmlspecialchars($product['title']) ?>" 
                                 class="product-image">
                            <div class="product-info">
                                <h3 class="product-name"><?= htmlspecialchars($product['title']) ?></h3>
                                <p class="product-description"><?= htmlspecialchars($product['description']) ?></p>
                                <div class="product-meta">
                                    <span class="product-price">Rp <?= number_format($product['price'], 0, ',', '.') ?></span>
                                </div>
                                <div class="product-actions">
                                    <a href="?edit=<?= $product['id'] ?>" class="btn btn-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="?action=delete&id=<?= $product['id'] ?>" 
                                       class="btn btn-danger btn-sm" 
                                       onclick="return confirm('Are you sure you want to delete this product?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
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
        
        function toggleForm() {
            const form = document.getElementById('productForm');
            form.style.display = form.style.display === 'none' ? 'block' : 'none';
            
            // Reset form if hiding
            if (form.style.display === 'none') {
                window.location.href = 'products.php';
            }
        }
        
        function addSize() {
            const container = document.getElementById('sizesContainer');
            const sizeItem = document.createElement('div');
            sizeItem.className = 'size-item';
            sizeItem.innerHTML = `
                <input type="text" name="sizes[]" placeholder="Size" required>
                <input type="number" name="stocks[]" placeholder="Stock" min="0" required>
                <button type="button" class="btn-remove-size" onclick="removeSize(this)">×</button>
            `;
            container.appendChild(sizeItem);
        }
        
        function removeSize(button) {
            const container = document.getElementById('sizesContainer');
            const sizeItems = container.querySelectorAll('.size-item');
            
            // Don't remove the last size item
            if (sizeItems.length > 1) {
                button.parentElement.remove();
            } else {
                alert('At least one size is required');
            }
        }
    </script>
</body>
</html>
