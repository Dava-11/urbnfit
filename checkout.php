<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=checkout');
    exit();
}

// Get cart items
$session_id = session_id();
$stmt = $pdo->prepare("
    SELECT c.*, p.title, p.price, p.image 
    FROM carts c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.session_id = ?
");
$stmt->execute([$session_id]);
$cart_items = $stmt->fetchAll();

// If cart is empty, redirect to cart page
if (empty($cart_items)) {
    header('Location: cart.php');
    exit();
}

// Calculate totals
$subtotal = 0;
$shipping = 10000; // Flat rate shipping
foreach ($cart_items as $item) {
    $subtotal += $item['price'] * $item['qty'];
}
$total = $subtotal + $shipping;

// Get user details
$user_stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->execute([$_SESSION['user_id']]);
$user = $user_stmt->fetch();

// Get user addresses
$addr_stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
$addr_stmt->execute([$_SESSION['user_id']]);
$addresses = $addr_stmt->fetchAll();
$defaultAddress = !empty($addresses) ? $addresses[0] : null;

include 'includes/header.php';
?>

<div class="checkout-page" style="max-width: 1200px; margin: 0 auto; padding: 20px; color: #fff;">
    <h1 style="font-family: 'Orbitron'; font-size: 36px; margin-bottom: 30px; text-align: center;">Checkout</h1>
    
    <div class="checkout-container" style="display: flex; gap: 30px; margin-top: 20px;">
        <!-- Left Column - Delivery & Payment -->
        <div class="checkout-form" style="flex: 2; background: #1a1a1a; padding: 25px; border-radius: 12px;">
            <form id="checkoutForm" action="process_checkout.php" method="POST">
                <!-- Delivery Information -->
                <div class="delivery-info" style="margin-bottom: 30px;">
                    <h2 style="font-family: 'Orbitron'; font-size: 24px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-truck" style="color: #8ef000;"></i>
                        Delivery Information
                    </h2>

                    <?php if (!empty($addresses)): ?>
                        <div style="display: grid; gap: 10px;">
                            <label style="display: block; margin-bottom: 5px; color: #bbb;">Select Shipping Address</label>
                            <?php foreach ($addresses as $idx => $addr): ?>
                                <label style="display: flex; align-items: flex-start; gap: 10px; padding: 15px; border: 1px solid #333; border-radius: 8px; cursor: pointer; background: #2a2a2a;">
                                    <input type="radio" name="shipping_address_id" value="<?= (int)$addr['id'] ?>" <?= $idx === 0 ? 'checked' : '' ?> style="accent-color: #8ef000; margin-top: 4px;">
                                    <div>
                                        <div style="font-weight: 600; margin-bottom: 5px; color: #fff;">
                                            <?= htmlspecialchars($addr['name']) ?>
                                            <?php if (!empty($addr['is_default'])): ?>
                                                <span style="margin-left: 8px; font-size: 12px; padding: 2px 8px; border-radius: 999px; background: rgba(142, 240, 0, 0.2); color: #8ef000; border: 1px solid rgba(142, 240, 0, 0.35);">Default</span>
                                            <?php endif; ?>
                                        </div>
                                        <div style="font-size: 14px; color: #bbb; line-height: 1.4;">
                                            <?= htmlspecialchars($addr['phone']) ?><br>
                                            <?= nl2br(htmlspecialchars($addr['address'])) ?><br>
                                            <?= htmlspecialchars($addr['city']) ?>, <?= htmlspecialchars($addr['postal_code']) ?>
                                        </div>
                                    </div>
                                </label>
                            <?php endforeach; ?>

                            <div style="margin-top: 5px;">
                                <a href="manage_addresses.php" style="color: #8ef000; text-decoration: none; font-size: 14px;">Manage addresses</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div style="display: grid; gap: 15px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; color: #bbb;">Full Name</label>
                                <input type="text" name="name" value="<?= htmlspecialchars($user['name'] ?? '') ?>" 
                                       style="width: 100%; padding: 10px; border: 1px solid #333; border-radius: 6px; background: #2a2a2a; color: #fff;" required>
                            </div>
                            
                            <div>
                                <label style="display: block; margin-bottom: 5px; color: #bbb;">Phone Number</label>
                                <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" 
                                       style="width: 100%; padding: 10px; border: 1px solid #333; border-radius: 6px; background: #2a2a2a; color: #fff;" required>
                            </div>
                            
                            <div>
                                <label style="display: block; margin-bottom: 5px; color: #bbb;">Address</label>
                                <textarea name="address" rows="3" style="width: 100%; padding: 10px; border: 1px solid #333; border-radius: 6px; background: #2a2a2a; color: #fff; resize: vertical;" required><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                <div>
                                    <label style="display: block; margin-bottom: 5px; color: #bbb;">City</label>
                                    <input type="text" name="city" value="<?= htmlspecialchars($user['city'] ?? '') ?>" 
                                           style="width: 100%; padding: 10px; border: 1px solid #333; border-radius: 6px; background: #2a2a2a; color: #fff;" required>
                                </div>
                                
                                <div>
                                    <label style="display: block; margin-bottom: 5px; color: #bbb;">Postal Code</label>
                                    <input type="text" name="postal_code" value="<?= htmlspecialchars($user['postal_code'] ?? '') ?>" 
                                           style="width: 100%; padding: 10px; border: 1px solid #333; border-radius: 6px; background: #2a2a2a; color: #fff;" required>
                                </div>
                            </div>

                            <div>
                                <a href="manage_addresses.php" style="color: #8ef000; text-decoration: none; font-size: 14px;">Save this address in Settings</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Payment Method -->
                <div class="payment-method" style="margin-bottom: 30px;">
                    <h2 style="font-family: 'Orbitron'; font-size: 24px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-credit-card" style="color: #8ef000;"></i>
                        Payment Method
                    </h2>
                    
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <label style="display: flex; align-items: center; gap: 10px; padding: 15px; border: 1px solid #333; border-radius: 8px; cursor: pointer;">
                            <input type="radio" name="payment_method" value="bank_transfer" checked style="accent-color: #8ef000;">
                            <div>
                                <div style="font-weight: 600; margin-bottom: 5px;">Bank Transfer</div>
                                <div style="font-size: 14px; color: #bbb;">Transfer to BCA / BNI / BRI / Mandiri</div>
                            </div>
                        </label>
                        
                        <label style="display: flex; align-items: center; gap: 10px; padding: 15px; border: 1px solid #333; border-radius: 8px; cursor: pointer;">
                            <input type="radio" name="payment_method" value="cod" style="accent-color: #8ef000;">
                            <div>
                                <div style="font-weight: 600; margin-bottom: 5px;">Cash on Delivery (COD)</div>
                                <div style="font-size: 14px; color: #bbb;">Pay when you receive the item</div>
                            </div>
                        </label>
                    </div>
                </div>
                
                <!-- Order Notes -->
                <div class="order-notes" style="margin-bottom: 30px;">
                    <h2 style="font-family: 'Orbitron'; font-size: 24px; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-edit" style="color: #8ef000;"></i>
                        Order Notes (Optional)
                    </h2>
                    <textarea name="notes" rows="3" placeholder="Notes about your order, e.g. special delivery instructions" style="width: 100%; padding: 10px; border: 1px solid #333; border-radius: 6px; background: #2a2a2a; color: #fff; resize: vertical;"></textarea>
                </div>
                
                <button type="submit" class="place-order-btn" style="width: 100%; padding: 15px; background: #8ef000; color: #000; border: none; border-radius: 6px; font-family: 'Orbitron'; font-weight: 600; font-size: 16px; cursor: pointer; transition: background 0.3s;">
                    Place Order
                </button>
            </form>
        </div>
        
        <!-- Right Column - Order Summary -->
        <div class="order-summary" style="flex: 1; background: #1a1a1a; padding: 25px; border-radius: 12px; height: fit-content; position: sticky; top: 20px;">
            <h2 style="font-family: 'Orbitron'; font-size: 24px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-receipt" style="color: #8ef000;"></i>
                Order Summary
            </h2>
            
            <div class="order-items" style="margin-bottom: 20px; max-height: 300px; overflow-y: auto;">
                <?php foreach($cart_items as $item): ?>
                    <div style="display: flex; gap: 15px; padding: 10px 0; border-bottom: 1px solid #333; align-items: center;">
                        <img src="assets/img/<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" style="width: 60px; height: 60px; object-fit: cover; border-radius: 6px;">
                        <div style="flex: 1;">
                            <div style="font-weight: 500; margin-bottom: 5px;"><?= htmlspecialchars($item['title']) ?></div>
                            <div style="display: flex; justify-content: space-between; font-size: 14px; color: #bbb;">
                                <span>Qty: <?= $item['qty'] ?></span>
                                <span>Rp <?= number_format($item['price'] * $item['qty'], 0, ',', '.') ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div style="border-top: 1px solid #333; padding-top: 15px; margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                    <span style="color: #bbb;">Subtotal</span>
                    <span>Rp <?= number_format($subtotal, 0, ',', '.') ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid #333;">
                    <span style="color: #bbb;">Shipping</span>
                    <span>Rp <?= number_format($shipping, 0, ',', '.') ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 18px; font-weight: 600; margin: 20px 0;">
                    <span>Total</span>
                    <span>Rp <?= number_format($total, 0, ',', '.') ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include Font Awesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<style>
    .checkout-page {
        font-family: 'Montserrat', sans-serif;
    }
    
    input, textarea {
        transition: all 0.3s ease;
    }
    
    input:focus, textarea:focus {
        outline: none;
        border-color: #8ef000 !important;
        box-shadow: 0 0 0 2px rgba(142, 240, 0, 0.2);
    }
    
    .place-order-btn:hover {
        background: #7ad000 !important;
    }
    
    @media (max-width: 768px) {
        .checkout-container {
            flex-direction: column;
        }
        
        .checkout-form, .order-summary {
            width: 100%;
        }
    }
</style>

<?php include 'includes/footer.php'; ?>