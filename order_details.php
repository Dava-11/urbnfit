<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

// Check if order number is provided
if (!isset($_GET['order_number'])) {
    header('Location: orders.php');
    exit();
}

$order_number = $_GET['order_number'];

// Get order details
$stmt = $pdo->prepare("
    SELECT o.*, 
           u.name as customer_name, 
           u.email as customer_email
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    WHERE o.order_number = ? AND (o.user_id = ? OR ? IS NULL)
");
$stmt->execute([$order_number, $_SESSION['user_id'] ?? null, $_SESSION['user_id'] ?? null]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: orders.php');
    exit();
}

// Get order items
$stmt = $pdo->prepare("
    SELECT oi.*, p.image 
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$stmt->execute([$order['id']]);
$order_items = $stmt->fetchAll();

// Format status
$status_classes = [
    'pending' => 'bg-yellow-500',
    'processing' => 'bg-blue-500',
    'shipped' => 'bg-indigo-500',
    'delivered' => 'bg-green-500',
    'cancelled' => 'bg-red-500'
];

$status_texts = [
    'pending' => 'Pending',
    'processing' => 'Processing',
    'shipped' => 'Shipped',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled'
];

include 'includes/header.php';
?>

<div class="order-details-page" style="max-width: 1200px; margin: 0 auto; padding: 20px; color: #fff;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 15px;">
        <h1 style="font-family: 'Orbitron'; font-size: 32px; margin: 0;">Order #<?= htmlspecialchars($order['order_number']) ?></h1>
        <div style="display: flex; gap: 15px;">
            <a href="account.php" class="btn" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; background: #333; color: #fff; text-decoration: none; border-radius: 6px; font-weight: 500; font-family: 'Orbitron'; transition: all 0.3s;">
                <i class="fas fa-arrow-left"></i> Back to Account
            </a>
            <a href="invoice.php?order_number=<?= $order['order_number'] ?>" target="_blank" class="btn" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; background: #8ef000; color: #000; text-decoration: none; border-radius: 6px; font-weight: 600; font-family: 'Orbitron'; transition: all 0.3s;">
                <i class="fas fa-file-invoice"></i> View Invoice
            </a>
        </div>
    </div>
    
    <!-- Order Status -->
    <div class="order-status" style="background: #1a1a1a; padding: 25px; border-radius: 12px; margin-bottom: 30px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
            <div>
                <div style="font-size: 14px; color: #bbb; margin-bottom: 5px;">Order Status</div>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span class="status-badge" style="background: <?= $status_classes[$order['status']] ?? 'bg-gray-500' ?>; color: white; padding: 5px 12px; border-radius: 20px; font-size: 14px; font-weight: 500; text-transform: capitalize;">
                        <?= $status_texts[$order['status']] ?? $order['status'] ?>
                    </span>
                    <span style="color: #bbb; font-size: 14px;">
                        Ordered on <?= date('F j, Y', strtotime($order['created_at'])) ?>
                    </span>
                </div>
            </div>
            
            <?php if ($order['status'] === 'pending' && $order['payment_status'] === 'pending'): ?>
            <div style="display: flex; gap: 10px;">
                <button id="cancelOrderBtn" class="btn" style="display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; background: #ff4444; color: white; border: none; border-radius: 6px; font-weight: 500; cursor: pointer; font-family: 'Montserrat';">
                    <i class="fas fa-times"></i> Cancel Order
                </button>
                <?php if ($order['payment_method'] === 'bank_transfer'): ?>
                <button id="paymentProofBtn" class="btn" style="display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; background: #4CAF50; color: white; border: none; border-radius: 6px; font-weight: 500; cursor: pointer; font-family: 'Montserrat';">
                    <i class="fas fa-upload"></i> Upload Payment Proof
                </button>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Progress Bar -->
        <div style="margin-top: 25px; position: relative; height: 4px; background: #333; border-radius: 2px; overflow: hidden;">
            <?php
            $progress = 0;
            $steps = ['pending', 'processing', 'shipped', 'delivered'];
            $current_step = array_search($order['status'], $steps);
            $progress = $current_step !== false ? (($current_step + 1) / count($steps)) * 100 : 0;
            ?>
            <div style="position: absolute; left: 0; top: 0; bottom: 0; background: #8ef000; width: <?= $progress ?>%; transition: width 0.3s ease;"></div>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); margin-top: 15px; text-align: center;">
            <?php
            $status_icons = [
                'pending' => 'fa-clock',
                'processing' => 'fa-cog fa-spin',
                'shipped' => 'fa-shipping-fast',
                'delivered' => 'fa-check-circle'
            ];
            
            $status_labels = [
                'pending' => 'Order Placed',
                'processing' => 'Processing',
                'shipped' => 'Shipped',
                'delivered' => 'Delivered'
            ];
            
            foreach ($status_icons as $status => $icon):
                $is_active = array_search($status, $steps) <= $current_step;
            ?>
            <div style="position: relative; padding: 0 10px;">
                <div style="width: 40px; height: 40px; margin: 0 auto 10px; border-radius: 50%; background: <?= $is_active ? '#8ef000' : '#333'; ?>; display: flex; align-items: center; justify-content: center; color: <?= $is_active ? '#000' : '#666'; ?>; font-size: 16px;">
                    <i class="fas <?= $icon ?>"></i>
                </div>
                <div style="font-size: 12px; color: <?= $is_active ? '#fff' : '#666'; ?>; font-weight: <?= $is_active ? '600' : '400'; ?>">
                    <?= $status_labels[$status] ?>
                </div>
                <?php if ($is_active && $order['status'] === $status): ?>
                <div style="position: absolute; bottom: -20px; left: 50%; transform: translateX(-50%); font-size: 12px; color: #8ef000; white-space: nowrap;">
                    <?= date('M j, Y', strtotime($order['updated_at'])) ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px; margin-bottom: 30px;">
        <!-- Left Column -->
        <div>
            <!-- Order Items -->
            <div class="order-items-container" style="background: #1a1a1a; padding: 25px; border-radius: 12px; margin-bottom: 20px;">
                <h2 style="font-family: 'Orbitron'; font-size: 20px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-box-open" style="color: #8ef000;"></i>
                    Order Items
                </h2>
                
                <div class="order-items" style="border: 1px solid #333; border-radius: 8px; overflow: hidden;">
                    <?php foreach($order_items as $item): ?>
                    <div style="display: flex; padding: 15px; border-bottom: 1px solid #333; align-items: center; background: #1f1f1f;">
                        <img src="assets/img/<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['product_name']) ?>" style="width: 80px; height: 80px; object-fit: cover; border-radius: 6px; margin-right: 15px;">
                        <div style="flex: 1;">
                            <div style="font-weight: 500; margin-bottom: 5px;"><?= htmlspecialchars($item['product_name']) ?></div>
                            <div style="display: flex; gap: 15px; font-size: 14px; color: #bbb; margin-bottom: 5px;">
                                <span>Size: <?= htmlspecialchars($item['size']) ?></span>
                                <span>Qty: <?= $item['qty'] ?></span>
                            </div>
                            <div style="font-size: 16px; font-weight: 600; color: #8ef000;">
                                Rp <?= number_format($item['price'], 0, ',', '.') ?> x <?= $item['qty'] ?>
                            </div>
                        </div>
                        <div style="font-weight: 600; text-align: right;">
                            <div>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></div>
                            <?php if ($order['status'] === 'delivered'): ?>
                            <a href="#" class="btn" style="display: inline-block; margin-top: 10px; padding: 5px 10px; background: #333; color: #fff; text-decoration: none; border-radius: 4px; font-size: 12px; font-weight: 500;">Write a Review</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <div style="padding: 15px; background: #2a2a2a; text-align: right;">
                        <div style="display: inline-block; text-align: left; width: 100%; max-width: 300px;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                                <span style="color: #bbb;">Subtotal</span>
                                <span>Rp <?= number_format($order['total_amount'] - 10000, 0, ',', '.') ?></span>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #444;">
                                <span style="color: #bbb;">Shipping</span>
                                <span>Rp 10.000</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-size: 18px; font-weight: 600; margin-top: 15px;">
                                <span>Total</span>
                                <span style="color: #8ef000;">Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Shipping Information -->
            <div class="shipping-info" style="background: #1a1a1a; padding: 25px; border-radius: 12px;">
                <h2 style="font-family: 'Orbitron'; font-size: 20px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-truck" style="color: #8ef000;"></i>
                    Shipping Information
                </h2>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <h3 style="font-size: 16px; color: #8ef000; margin-bottom: 10px;">Delivery Address</h3>
                        <p style="margin: 5px 0; color: #fff; font-weight: 500;"><?= htmlspecialchars($order['shipping_name']) ?></p>
                        <p style="margin: 5px 0; color: #bbb;"><?= htmlspecialchars($order['shipping_phone']) ?></p>
                        <p style="margin: 5px 0; color: #bbb; line-height: 1.5;">
                            <?= nl2br(htmlspecialchars($order['shipping_address'])) ?><br>
                            <?= htmlspecialchars($order['shipping_city']) ?>, <?= htmlspecialchars($order['shipping_postal_code']) ?>
                        </p>
                    </div>
                    
                    <div>
                        <h3 style="font-size: 16px; color: #8ef000; margin-bottom: 10px;">Shipping Method</h3>
                        <p style="margin: 5px 0; color: #fff; font-weight: 500;">Standard Delivery</p>
                        <p style="margin: 5px 0; color: #bbb;">Estimated delivery: 3-5 business days</p>
                        
                        <h3 style="font-size: 16px; color: #8ef000; margin: 20px 0 10px 0;">Payment Method</h3>
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 5px;">
                            <div style="width: 40px; height: 25px; background: #fff; border-radius: 4px; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                                <?php if ($order['payment_method'] === 'bank_transfer'): ?>
                                <span style="font-weight: 700; color: #000; font-size: 12px;">BANK</span>
                                <?php else: ?>
                                <span style="font-weight: 700; color: #000; font-size: 12px;">COD</span>
                                <?php endif; ?>
                            </div>
                            <span style="text-transform: capitalize;"><?= str_replace('_', ' ', $order['payment_method']) ?></span>
                        </div>
                        <p style="margin: 5px 0; color: #bbb; font-size: 14px;">
                            <?php if ($order['payment_method'] === 'bank_transfer'): ?>
                            Payment status: 
                            <span style="color: <?= $order['payment_status'] === 'paid' ? '#4CAF50' : ($order['payment_status'] === 'pending' ? '#FFC107' : '#F44336') ?>; font-weight: 500;">
                                <?= ucfirst($order['payment_status']) ?>
                            </span>
                            <?php else: ?>
                            Pay when you receive the order
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Column -->
        <div>
            <!-- Order Summary -->
            <div class="order-summary" style="background: #1a1a1a; padding: 25px; border-radius: 12px; margin-bottom: 20px; position: sticky; top: 20px;">
                <h2 style="font-family: 'Orbitron'; font-size: 20px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-receipt" style="color: #8ef000;"></i>
                    Order Summary
                </h2>
                
                <div style="margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span style="color: #bbb;">Subtotal</span>
                        <span>Rp <?= number_format($order['total_amount'] - 10000, 0, ',', '.') ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #333;">
                        <span style="color: #bbb;">Shipping</span>
                        <span>Rp 10.000</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 18px; font-weight: 600; margin: 20px 0;">
                        <span>Total</span>
                        <span style="color: #8ef000;">Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></span>
                    </div>
                </div>
                
                <?php if ($order['payment_method'] === 'bank_transfer' && $order['payment_status'] === 'pending'): ?>
                <div style="background: rgba(142, 240, 0, 0.1); border: 1px solid #8ef000; border-radius: 6px; padding: 15px; margin-bottom: 20px;">
                    <h3 style="font-size: 16px; color: #8ef000; margin-top: 0; margin-bottom: 10px; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-info-circle"></i> Payment Instructions
                    </h3>
                    <p style="margin: 0; font-size: 14px; color: #bbb; line-height: 1.5;">
                        Please transfer the exact amount to the following account:
                    </p>
                    <div style="margin-top: 10px; padding: 10px; background: rgba(255, 255, 255, 0.05); border-radius: 4px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                            <span style="color: #bbb;">Bank:</span>
                            <span>BCA (Bank Central Asia)</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                            <span style="color: #bbb;">Account Number:</span>
                            <span>1234 5678 9012</span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #bbb;">Account Name:</span>
                            <span>PT Urban Fit Indonesia</span>
                        </div>
                    </div>
                    <p style="margin: 10px 0 0 0; font-size: 13px; color: #ff6b6b; font-style: italic;">
                        Please complete your payment within 24 hours to avoid order cancellation.
                    </p>
                </div>
                
                <button id="uploadPaymentBtn" class="btn" style="width: 100%; padding: 12px; background: #8ef000; color: #000; border: none; border-radius: 6px; font-family: 'Orbitron'; font-weight: 600; font-size: 16px; cursor: pointer; margin-bottom: 15px; display: flex; align-items: center; justify-content: center; gap: 8px;">
                    <i class="fas fa-upload"></i> Upload Payment Proof
                </button>
                <?php endif; ?>
                
                <div style="font-size: 13px; color: #888; line-height: 1.5; margin-top: 20px; padding-top: 15px; border-top: 1px solid #333;">
                    <p style="margin: 0 0 10px 0;">Need help? Contact our customer support at:</p>
                    <p style="margin: 0; display: flex; align-items: center; gap: 8px; color: #8ef000;">
                        <i class="fas fa-envelope"></i> support@urbanfit.com
                    </p>
                    <p style="margin: 5px 0 0 0; display: flex; align-items: center; gap: 8px; color: #8ef000;">
                        <i class="fas fa-phone"></i> +62 123 4567 890
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Upload Payment Proof Modal -->
<div id="paymentProofModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0, 0, 0, 0.8); z-index: 1000; align-items: center; justify-content: center;">
    <div style="background: #1a1a1a; border-radius: 12px; width: 90%; max-width: 500px; padding: 25px; position: relative;">
        <button id="closeModal" style="position: absolute; top: 15px; right: 15px; background: none; border: none; color: #bbb; font-size: 24px; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
        
        <h2 style="font-family: 'Orbitron'; font-size: 24px; margin-top: 0; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-upload" style="color: #8ef000;"></i>
            Upload Payment Proof
        </h2>
        
        <form id="paymentProofForm" enctype="multipart/form-data">
            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
            
            <div style="margin-bottom: 20px;">
                <div style="margin-bottom: 10px; color: #bbb;">Select Payment Method</div>
                <div style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 20px;">
                    <label style="display: flex; align-items: center; gap: 10px; padding: 12px; border: 1px solid #333; border-radius: 6px; cursor: pointer; background: #222;">
                        <input type="radio" name="payment_method" value="bca" checked style="accent-color: #8ef000;">
                        <div>
                            <div style="font-weight: 500; margin-bottom: 3px;">BCA Transfer</div>
                            <div style="font-size: 13px; color: #888;">Bank Central Asia</div>
                        </div>
                    </label>
                </div>
                
                <div style="margin-bottom: 20px;">
                    <div style="margin-bottom: 10px; color: #bbb;">Transfer Amount</div>
                    <div style="padding: 12px; background: #222; border: 1px solid #333; border-radius: 6px; font-family: monospace; font-size: 18px; font-weight: 600; text-align: center; letter-spacing: 1px;">
                        Rp <?= number_format($order['total_amount'], 0, ',', '.') ?>
                    </div>
                </div>
                
                <div style="margin-bottom: 20px;">
                    <div style="margin-bottom: 10px; color: #bbb;">Upload Proof of Payment</div>
                    <div id="fileUpload" style="border: 2px dashed #444; border-radius: 8px; padding: 30px; text-align: center; cursor: pointer; transition: all 0.3s;">
                        <i class="fas fa-cloud-upload-alt" style="font-size: 40px; color: #555; margin-bottom: 10px; display: block;"></i>
                        <div style="font-weight: 500; margin-bottom: 5px;">Click to upload or drag and drop</div>
                        <div style="font-size: 13px; color: #777;">JPG, PNG, or PDF (max 5MB)</div>
                        <input type="file" name="payment_proof" id="payment_proof" accept="image/*,.pdf" style="display: none;" required>
                    </div>
                    <div id="fileName" style="margin-top: 10px; font-size: 13px; color: #8ef000; display: none;"></div>
                </div>
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; color: #bbb;">Transfer Date</label>
                    <input type="date" name="transfer_date" style="width: 100%; padding: 10px; background: #222; border: 1px solid #333; border-radius: 6px; color: #fff;" required>
                </div>
                
                <div>
                    <label style="display: block; margin-bottom: 8px; color: #bbb;">Notes (Optional)</label>
                    <textarea name="notes" rows="3" style="width: 100%; padding: 10px; background: #222; border: 1px solid #333; border-radius: 6px; color: #fff; resize: vertical;"></textarea>
                </div>
            </div>
            
            <button type="submit" id="submitPaymentBtn" style="width: 100%; padding: 12px; background: #8ef000; color: #000; border: none; border-radius: 6px; font-family: 'Orbitron'; font-weight: 600; font-size: 16px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;">
                <i class="fas fa-paper-plane"></i> Submit Payment
            </button>
        </form>
    </div>
</div>

<!-- Include Font Awesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<style>
    .order-details-page {
        font-family: 'Montserrat', sans-serif;
    }
    
    .btn {
        transition: all 0.3s ease;
    }
    
    .btn:hover {
        opacity: 0.9;
        transform: translateY(-1px);
    }
    
    #fileUpload.dragover {
        border-color: #8ef000;
        background: rgba(142, 240, 0, 0.05);
    }
    
    @media (max-width: 768px) {
        .order-details-page {
            padding: 10px;
        }
        
        .order-details-grid {
            grid-template-columns: 1fr;
        }
        
        .order-status-steps {
            grid-template-columns: repeat(4, 1fr);
            gap: 5px;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // File upload handling
    const fileUpload = document.getElementById('fileUpload');
    const fileInput = document.getElementById('payment_proof');
    const fileName = document.getElementById('fileName');
    
    if (fileUpload) {
        fileUpload.addEventListener('click', () => fileInput.click());
        
        fileUpload.addEventListener('dragover', (e) => {
            e.preventDefault();
            fileUpload.classList.add('dragover');
        });
        
        fileUpload.addEventListener('dragleave', () => {
            fileUpload.classList.remove('dragover');
        });
        
        fileUpload.addEventListener('drop', (e) => {
            e.preventDefault();
            fileUpload.classList.remove('dragover');
            if (e.dataTransfer.files.length) {
                fileInput.files = e.dataTransfer.files;
                updateFileName();
            }
        });
    }
    
    if (fileInput) {
        fileInput.addEventListener('change', updateFileName);
    }
    
    function updateFileName() {
        if (fileInput.files.length > 0) {
            fileName.textContent = fileInput.files[0].name;
            fileName.style.display = 'block';
        } else {
            fileName.style.display = 'none';
        }
    }
    
    // Modal handling
    const modal = document.getElementById('paymentProofModal');
    const openModalBtn = document.getElementById('uploadPaymentBtn') || document.getElementById('paymentProofBtn');
    const closeModalBtn = document.getElementById('closeModal');
    
    if (openModalBtn) {
        openModalBtn.addEventListener('click', (e) => {
            e.preventDefault();
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        });
    }
    
    if (closeModalBtn) {
        closeModalBtn.addEventListener('click', () => {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        });
    }
    
    // Close modal when clicking outside
    window.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    });
    
    // Form submission
    const paymentForm = document.getElementById('paymentProofForm');
    if (paymentForm) {
        paymentForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitBtn = document.getElementById('submitPaymentBtn');
            const originalBtnText = submitBtn.innerHTML;
            
            // Show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            
            // Simulate form submission
            setTimeout(() => {
                // Here you would typically send the form data to the server using fetch/XMLHttpRequest
                console.log('Form submitted:', Object.fromEntries(formData));
                
                // Show success message
                alert('Payment proof uploaded successfully! We will verify your payment shortly.');
                
                // Reset form and close modal
                paymentForm.reset();
                fileName.style.display = 'none';
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
                
                // Reset button state
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            }, 1500);
        });
    }
    
    // Cancel order button
    const cancelOrderBtn = document.getElementById('cancelOrderBtn');
    if (cancelOrderBtn) {
        cancelOrderBtn.addEventListener('click', function() {
            if (confirm('Are you sure you want to cancel this order?')) {
                // Disable button to prevent multiple clicks
                this.disabled = true;
                const originalText = this.innerHTML;
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Cancelling...';
                
                // Get order number from the page
                const orderNumber = '<?= htmlspecialchars($order['order_number']) ?>';
                
                fetch('cancel_order.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `order_number=${orderNumber}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Your order has been cancelled successfully.');
                        // Reload the page to reflect the changes
                        window.location.reload();
                    } else {
                        throw new Error(data.message || 'Failed to cancel order');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert(error.message || 'Failed to cancel order. Please try again.');
                    // Reset button state
                    this.disabled = false;
                    this.innerHTML = originalText;
                });
            }
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>