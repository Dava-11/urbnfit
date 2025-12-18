<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';
include 'includes/header.php';

$session_id = session_id();
$stmt = $pdo->prepare("
    SELECT c.*, p.title, p.image, p.price, (p.price * c.qty) as subtotal 
    FROM carts c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.session_id = ?
");
$stmt->execute([$session_id]);
$items = $stmt->fetchAll();

// Calculate total
$subtotal = 0;
$shipping = 10000; // Flat shipping fee
foreach ($items as $item) {
    $subtotal += $item['price'] * $item['qty'];
}
$total = $subtotal + $shipping;

$itemCount = 0;
foreach ($items as $item) {
    $itemCount += (int)$item['qty'];
}
?>

<div class="cart-page" style="max-width: 1200px; margin: 0 auto; padding: 20px; color: #fff;">
    <h1 style="font-family: 'Orbitron'; font-size: 48px; margin-bottom: 30px; text-align: center;">Cart</h1>
    
    <?php if(empty($items)): ?>
        <div style="text-align: center; padding: 40px 0;">
            <p style="color: #bbb; font-size: 22px; margin-bottom: 20px;">Your cart is empty</p>
            <a href="products.php" class="btn" style="display: inline-block; padding: 12px 24px; background: #8ef000; color: #000; text-decoration: none; border-radius: 4px; font-weight: 600; font-family: 'Orbitron';">
                Continue Shopping
            </a>
        </div>
    <?php else: ?>
        <div class="cart-container" style="display: flex; gap: 30px; margin-top: 20px;">
            <!-- Left Column - Order Details -->
            <div class="order-details" style="flex: 2; background: #1a1a1a; padding: 25px; border-radius: 12px; display: flex; flex-direction: column; align-items: stretch;">
                <h2 style="font-family: 'Orbitron'; font-size: 24px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-shopping-bag" style="color: #8ef000;"></i>
                    Order Details
                </h2>

                <!-- Cart Items -->
                <div class="cart-items">
                    <?php foreach($items as $item): ?>
                        <div class="cart-item" style="display: flex; gap: 20px; padding: 15px 0; border-bottom: 1px solid #333; align-items: center;">
                            <img src="assets/img/<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px;">
                            <div style="flex: 1;">
                                <h3 style="margin: 0 0 5px 0; font-size: 16px;"><?= htmlspecialchars($item['title']) ?></h3>
                                <p style="margin: 5px 0; color: #8ef000;">Rp <?= number_format($item['price'], 0, ',', '.') ?></p>
                                <div style="display: flex; align-items: center; gap: 15px; margin-top: 10px;">
                                    <span style="color: #bbb;">Size: <?= htmlspecialchars($item['size']) ?></span>
                                    <div class="quantity-controls" style="display: flex; align-items: center; gap: 5px;">
                                        <button class="qty-btn minus" data-cart-id="<?= $item['id'] ?>" data-action="decrease" style="background: #333; border: none; color: #fff; width: 25px; height: 25px; border-radius: 4px; cursor: pointer; display: flex; align-items: center; justify-content: center;">-</button>
                                        <span class="qty-display" style="min-width: 30px; text-align: center;"><?= $item['qty'] ?></span>
                                        <button class="qty-btn plus" data-cart-id="<?= $item['id'] ?>" data-action="increase" style="background: #8ef000; border: none; color: #000; width: 25px; height: 25px; border-radius: 4px; cursor: pointer; display: flex; align-items: center; justify-content: center;">+</button>
                                    </div>
                                    <button class="remove-item" data-cart-id="<?= $item['id'] ?>" style="margin-left: auto; background: none; border: none; color: #ff4d4f; cursor: pointer; font-size: 14px; display: flex; align-items: center; gap: 5px;">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Right Column - Order Summary -->
            <div class="order-summary" style="flex: 1; background: #1a1a1a; padding: 25px; border-radius: 12px; height: fit-content; position: sticky; top: 20px;">
                <h2 style="font-family: 'Orbitron'; font-size: 24px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-receipt" style="color: #8ef000;"></i>
                    Order Summary
                </h2>
                
                <div style="margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span style="color: #bbb;">Items (<span data-item-count><?= $itemCount ?></span>)</span>
                        <span data-subtotal>Rp <?= number_format($subtotal, 0, ',', '.') ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid #333;">
                        <span style="color: #bbb;">Shipping</span>
                        <span>Rp <?= number_format($shipping, 0, ',', '.') ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 18px; font-weight: 600; margin: 20px 0;">
                        <span>Total</span>
                        <span data-total>Rp <?= number_format($total, 0, ',', '.') ?></span>
                    </div>
                </div>

                <a href="checkout.php" class="checkout-btn" style="display: block; width: 100%; padding: 15px; background: #8ef000; color: #000; text-align: center; text-decoration: none; border-radius: 6px; font-weight: 600; font-family: 'Orbitron'; margin-bottom: 15px; transition: background 0.3s;">
                    Proceed to Checkout
                </a>
                
                <a href="products.php" class="continue-shopping" style="display: block; text-align: center; color: #8ef000; text-decoration: none; font-size: 14px;">
                    <i class="fas fa-arrow-left"></i> Continue Shopping
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Include Font Awesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<style>
    .cart-page {
        font-family: 'Montserrat', sans-serif;
    }
    
    .btn {
        transition: all 0.3s ease;
    }
    
    .btn:hover {
        opacity: 0.9;
        transform: translateY(-2px);
    }
    
    .checkout-btn:hover {
        background: #7ad000 !important;
    }
    
    .continue-shopping:hover {
        text-decoration: underline;
    }
    
    @media (max-width: 768px) {
        .cart-container {
            flex-direction: column;
        }
        
        .order-details, .order-summary {
            width: 100%;
        }
    }
</style>

<!-- Include jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Include main.js -->
<script src="assets/js/main.js"></script>

<!-- Initialize cart functionality -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toast notification function
    function showToast(message, isError = false) {
        const toast = document.createElement('div');
        toast.className = 'toast';
        toast.textContent = message;
        toast.style.background = isError ? '#ff4d4f' : '#8ef000';
        document.body.appendChild(toast);
        setTimeout(() => toast.classList.add('show'), 10);
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }, 2000);
    }

    // Handle cart updates
    async function updateCart(action, cartId) {
        try {
            const response = await fetch('update_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=${action}&cart_id=${cartId}`
            });
            
            const data = await response.json();
            
            if (data.success) {
                if (data.removed) {
                    window.location.reload();
                    return;
                }
                
                // Update quantity display
                const qtyDisplay = document.querySelector(`.qty-btn[data-cart-id="${cartId}"]`)
                    .closest('.quantity-controls')
                    .querySelector('.qty-display');
                
                if (qtyDisplay) qtyDisplay.textContent = data.qty;
                
                // Update order summary
                const subtotalEl = document.querySelector('[data-subtotal]');
                const totalEl = document.querySelector('[data-total]');
                const itemCountEl = document.querySelector('[data-item-count]');
                
                if (subtotalEl) subtotalEl.textContent = `Rp ${data.subtotal}`;
                if (totalEl) totalEl.textContent = `Rp ${data.total}`;
                if (itemCountEl) itemCountEl.textContent = data.itemCount;
                
                showToast('Keranjang diperbarui');
            } else {
                throw new Error(data.message || 'Gagal memperbarui keranjang');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast(error.message || 'Terjadi kesalahan', true);
        }
    }

    // Quantity button click handler
    document.addEventListener('click', async (e) => {
        // Handle quantity increase/decrease
        const qtyBtn = e.target.closest('.qty-btn');
        if (qtyBtn) {
            e.preventDefault();
            const cartId = qtyBtn.dataset.cartId;
            const action = qtyBtn.dataset.action;
            await updateCart(action, cartId);
        }
        
        // Handle item removal
        const removeBtn = e.target.closest('.remove-item');
        if (removeBtn) {
            e.preventDefault();
            if (!confirm('Yakin ingin menghapus item ini dari keranjang?')) return;
            const cartId = removeBtn.dataset.cartId;
            await updateCart('remove', cartId);
        }
    });
});
</script>

<!-- Toast notification styles -->
<style>
.toast {
    position: fixed;
    top: 20px;
    left: 50%;
    transform: translateX(-50%) translateY(-50px);
    background: rgba(0, 0, 0, 0.8);
    color: #fff;
    padding: 8px 20px;
    border-radius: 20px;
    font-size: 14px;
    font-weight: 400;
    z-index: 1000;
    opacity: 0;
    transition: all 0.3s ease;
    white-space: nowrap;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
}

.toast.show {
    transform: translateX(-50%) translateY(0);
    opacity: 1;
}
</style>

<?php include 'includes/footer.php'; ?>
