<?php
require_once 'includes/config.php';
require_once 'includes/db.php';

// Get products by category
$categories = ['men', 'women', 'kids'];
$productsByCategory = [];

foreach ($categories as $category) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE category = ? ORDER BY sold DESC LIMIT 6");
        $stmt->execute([$category]);
        $productsByCategory[$category] = $stmt->fetchAll();
    } catch (PDOException $e) {
        $productsByCategory[$category] = [];
    }
}

// Get all products for "View All"
try {
    $stmt = $pdo->prepare("SELECT * FROM products ORDER BY sold DESC LIMIT 12");
    $stmt->execute();
    $allProducts = $stmt->fetchAll();
} catch (PDOException $e) {
    $allProducts = [];
}
?>

<style>
    .kategori-popup {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.8);
        z-index: 9999;
        overflow-y: auto;
    }
    
    .kategori-popup.active {
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .kategori-content {
        background: #fff;
        border-radius: 12px;
        padding: 40px;
        max-width: 1200px;
        width: 90%;
        max-height: 90vh;
        overflow-y: auto;
        position: relative;
    }
    
    .kategori-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 2px solid #f0f0f0;
    }
    
    .kategori-header h2 {
        font-family: 'Orbitron', sans-serif;
        font-size: 28px;
        color: #2b2b2b;
        margin: 0;
    }
    
    .close-popup {
        background: none;
        border: none;
        font-size: 24px;
        cursor: pointer;
        color: #ff4444;
        padding: 5px;
        transition: all 0.3s;
    }
    
    .close-popup:hover {
        color: #da190b;
        transform: scale(1.1);
    }
    
    .kategori-tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 30px;
        border-bottom: 1px solid #eee;
    }
    
    .kategori-tab {
        padding: 12px 24px;
        background: none;
        border: none;
        font-family: 'Montserrat', sans-serif;
        font-weight: 600;
        font-size: 14px;
        color: #666;
        cursor: pointer;
        transition: all 0.3s;
        border-bottom: 2px solid transparent;
        text-transform: uppercase;
    }
    
    .kategori-tab:hover {
        color: #2b2b2b;
    }
    
    .kategori-tab.active {
        color: #2b2b2b;
        border-bottom-color: #2b2b2b;
    }
    
    .kategori-content-tab {
        display: none;
    }
    
    .kategori-content-tab.active {
        display: block;
    }
    
    .kategori-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 25px;
    }
    
    .kategori-product-card {
        background: #fff;
        border-radius: 8px;
        overflow: hidden;
        transition: transform 0.3s, box-shadow 0.3s;
        cursor: pointer;
        border: 1px solid #f0f0f0;
    }
    
    .kategori-product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0,0,0,0.15);
    }
    
    .kategori-product-image {
        width: 100%;
        height: 200px;
        object-fit: cover;
        background: #f5f5f5;
    }
    
    .kategori-product-info {
        padding: 15px;
    }
    
    .kategori-product-title {
        font-weight: 600;
        font-size: 14px;
        margin-bottom: 8px;
        color: #2b2b2b;
        line-height: 1.4;
    }
    
    .kategori-product-price {
        font-size: 18px;
        font-weight: 700;
        color: #2b2b2b;
        margin-bottom: 8px;
    }
    
    .kategori-product-sold {
        font-size: 12px;
        color: #999;
    }
    
    .empty-category {
        text-align: center;
        padding: 60px 20px;
        color: #999;
    }
    
    .empty-category i {
        font-size: 48px;
        margin-bottom: 20px;
        color: #ddd;
    }
    
    @media (max-width: 768px) {
        .kategori-content {
            padding: 20px;
            width: 95%;
            margin: 20px;
        }
        
        .kategori-header h2 {
            font-size: 20px;
        }
        
        .kategori-tabs {
            flex-wrap: wrap;
            gap: 5px;
        }
        
        .kategori-tab {
            padding: 8px 16px;
            font-size: 12px;
        }
        
        .kategori-grid {
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
        }
        
        .kategori-product-image {
            height: 150px;
        }
        
        .kategori-product-info {
            padding: 10px;
        }
        
        .kategori-product-title {
            font-size: 12px;
        }
        
        .kategori-product-price {
            font-size: 14px;
        }
    }
</style>

<div class="kategori-popup" id="kategoriPopup">
    <div class="kategori-content">
        <div class="kategori-header">
            <h2>Collection</h2>
            <button class="close-popup" onclick="closeKategoriPopup()">
                ×
            </button>
        </div>
        
        <div class="kategori-tabs">
            <button class="kategori-tab active" onclick="showKategoriTab('men')">Men</button>
            <button class="kategori-tab" onclick="showKategoriTab('women')">Women</button>
            <button class="kategori-tab" onclick="showKategoriTab('kids')">Kids</button>
            <button class="kategori-tab" onclick="showKategoriTab('all')">View All</button>
        </div>
        
        <!-- Men Category -->
        <div class="kategori-content-tab active" id="men-tab">
            <?php if (empty($productsByCategory['men'])): ?>
                <div class="empty-category">
                    <i class="fas fa-tshirt"></i>
                    <h3>No products in Men category</h3>
                    <p>Check back later for new arrivals</p>
                </div>
            <?php else: ?>
                <div class="kategori-grid">
                    <?php foreach ($productsByCategory['men'] as $product): ?>
                        <div class="kategori-product-card" onclick="goToProduct(<?= $product['id'] ?>)">
                            <img src="assets/img/<?= htmlspecialchars($product['image'] ?? 'placeholder.jpg') ?>" 
                                 alt="<?= htmlspecialchars($product['title']) ?>" 
                                 class="kategori-product-image">
                            <div class="kategori-product-info">
                                <h3 class="kategori-product-title"><?= htmlspecialchars($product['title']) ?></h3>
                                <div class="kategori-product-price">Rp <?= number_format($product['price'], 0, ',', '.') ?></div>
                                <div class="kategori-product-sold"><?= $product['sold'] ?> sold</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Women Category -->
        <div class="kategori-content-tab" id="women-tab">
            <?php if (empty($productsByCategory['women'])): ?>
                <div class="empty-category">
                    <i class="fas fa-tshirt"></i>
                    <h3>No products in Women category</h3>
                    <p>Check back later for new arrivals</p>
                </div>
            <?php else: ?>
                <div class="kategori-grid">
                    <?php foreach ($productsByCategory['women'] as $product): ?>
                        <div class="kategori-product-card" onclick="goToProduct(<?= $product['id'] ?>)">
                            <img src="assets/img/<?= htmlspecialchars($product['image'] ?? 'placeholder.jpg') ?>" 
                                 alt="<?= htmlspecialchars($product['title']) ?>" 
                                 class="kategori-product-image">
                            <div class="kategori-product-info">
                                <h3 class="kategori-product-title"><?= htmlspecialchars($product['title']) ?></h3>
                                <div class="kategori-product-price">Rp <?= number_format($product['price'], 0, ',', '.') ?></div>
                                <div class="kategori-product-sold"><?= $product['sold'] ?> sold</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Kids Category -->
        <div class="kategori-content-tab" id="kids-tab">
            <?php if (empty($productsByCategory['kids'])): ?>
                <div class="empty-category">
                    <i class="fas fa-tshirt"></i>
                    <h3>No products in Kids category</h3>
                    <p>Check back later for new arrivals</p>
                </div>
            <?php else: ?>
                <div class="kategori-grid">
                    <?php foreach ($productsByCategory['kids'] as $product): ?>
                        <div class="kategori-product-card" onclick="goToProduct(<?= $product['id'] ?>)">
                            <img src="assets/img/<?= htmlspecialchars($product['image'] ?? 'placeholder.jpg') ?>" 
                                 alt="<?= htmlspecialchars($product['title']) ?>" 
                                 class="kategori-product-image">
                            <div class="kategori-product-info">
                                <h3 class="kategori-product-title"><?= htmlspecialchars($product['title']) ?></h3>
                                <div class="kategori-product-price">Rp <?= number_format($product['price'], 0, ',', '.') ?></div>
                                <div class="kategori-product-sold"><?= $product['sold'] ?> sold</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- View All -->
        <div class="kategori-content-tab" id="all-tab">
            <?php if (empty($allProducts)): ?>
                <div class="empty-category">
                    <i class="fas fa-tshirt"></i>
                    <h3>No products available</h3>
                    <p>Check back later for new arrivals</p>
                </div>
            <?php else: ?>
                <div class="kategori-grid">
                    <?php foreach ($allProducts as $product): ?>
                        <div class="kategori-product-card" onclick="goToProduct(<?= $product['id'] ?>)">
                            <img src="assets/img/<?= htmlspecialchars($product['image'] ?? 'placeholder.jpg') ?>" 
                                 alt="<?= htmlspecialchars($product['title']) ?>" 
                                 class="kategori-product-image">
                            <div class="kategori-product-info">
                                <h3 class="kategori-product-title"><?= htmlspecialchars($product['title']) ?></h3>
                                <div class="kategori-product-price">Rp <?= number_format($product['price'], 0, ',', '.') ?></div>
                                <div class="kategori-product-sold"><?= $product['sold'] ?> sold</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function showKategoriPopup() {
    document.getElementById('kategoriPopup').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeKategoriPopup() {
    document.getElementById('kategoriPopup').classList.remove('active');
    document.body.style.overflow = '';
}

function showKategoriTab(tabName) {
    // Hide all tabs
    const tabs = document.querySelectorAll('.kategori-content-tab');
    tabs.forEach(tab => tab.classList.remove('active'));
    
    // Remove active class from all tab buttons
    const tabButtons = document.querySelectorAll('.kategori-tab');
    tabButtons.forEach(btn => btn.classList.remove('active'));
    
    // Show selected tab
    document.getElementById(tabName + '-tab').classList.add('active');
    
    // Add active class to clicked button
    event.target.classList.add('active');
}

function goToProduct(productId) {
    // Redirect to product detail page
    window.location.href = 'product.php?id=' + productId;
}

// Close popup when clicking outside
document.getElementById('kategoriPopup').addEventListener('click', function(e) {
    if (e.target === this) {
        closeKategoriPopup();
    }
});

// Close popup with ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeKategoriPopup();
    }
});
</script>
