<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';
include 'includes/header.php';

// Check if user is logged in (simple session check)
$isLoggedIn = isset($_SESSION['user_id']);
$userId = $isLoggedIn ? $_SESSION['user_id'] : null;

// Get order count if logged in
$orderCount = 0;
if ($userId) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
        $stmt->execute([$userId]);
        $orderCount = $stmt->fetchColumn();
    } catch (PDOException $e) {
        $orderCount = 0;
    }
}
?>
<section class="account-page">
  <div class="account-container">
    <div class="account-header">
      <h1 class="account-greeting">Hi, <?= htmlspecialchars($_SESSION['user_name'] ?? 'User') ?></h1>
      <a href="settings.php" class="settings-btn">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M12 15C13.6569 15 15 13.6569 15 12C15 10.3431 13.6569 9 12 9C10.3431 9 9 10.3431 9 12C9 13.6569 10.3431 15 12 15Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M19.4 15C19.3 15.3 19.3 15.6 19.4 16C19.5 16.4 19.6 16.8 19.4 17.1L19.5 17.2C19.7 17.6 19.6 18.2 19.2 18.6C19 18.9 18.8 19.1 18.5 19.2L18.4 19.2C18.2 19.4 18 19.7 18 20.1C18 20.4 18.1 20.7 18.3 21C18.5 21.2 18.8 21.4 19.1 21.4H19.2C19.5 21.4 19.8 21.3 20 21.1L20.1 21.1C20.5 21 20.8 20.7 21 20.3C21.2 19.9 21.2 19.5 21.1 19.2C21 18.9 20.8 18.7 20.6 18.5L20.6 18.4C20.9 18.1 21 17.7 20.8 17.3C20.6 16.9 20.2 16.5 19.8 16.3C19.4 16.1 19 16.2 18.7 16.4C18.4 16.6 18.1 16.9 18 17.3C17.9 17.5 17.8 17.7 17.7 17.8C17.5 18 17.2 18.1 16.9 18.1C16.6 18.1 16.3 17.9 16.1 17.7C15.9 17.5 15.8 17.2 15.8 16.9C15.8 16.6 15.9 16.4 16 16.2C16.2 15.9 16.5 15.6 16.9 15.5C17.3 15.4 17.7 15.3 18 15.4C18.3 15.5 18.6 15.4 18.8 15.3C19 15.2 19.2 15 19.4 15Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M18.2 12C18.2 15.5 15.5 18.2 12 18.2C8.5 18.2 5.8 15.5 5.8 12C5.8 8.5 8.5 5.8 12 5.8C15.5 5.8 18.2 8.5 18.2 12Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M12 8.7V12L13.7 13.7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        Setting
      </a>
    </div>
    
    <?php if (!$isLoggedIn): ?>
    <div class="join-member-box">
      <div class="join-member-text">
        <p>Join as a member to get more benefits</p>
      </div>
      <div class="join-member-actions">
        <a href="login.php" class="btn btn-outline">Login</a>
        <a href="signup.php" class="btn btn-primary">Sign Up</a>
      </div>
    </div>
    <?php endif; ?>
    
    <div class="my-orders-box">
      <h2 class="orders-title">My Orders (<?= $orderCount ?>)</h2>
      
      <?php if ($orderCount == 0): ?>
      <div class="orders-empty">
        <svg class="empty-box-icon" width="120" height="120" viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M20 30H100V100H20V30Z" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M40 30V20C40 15.5817 43.5817 12 48 12H72C76.4183 12 80 15.5817 80 20V30" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M30 50H90" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
          <path d="M30 70H90" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
          <path d="M30 90H70" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        </svg>
        <p class="empty-title">No Orders Found</p>
        <p class="empty-subtitle">Place an order to see it listed here.</p>
      </div>
      <?php else: ?>
      <div class="orders-list">
        <?php
        try {
            $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
            $stmt->execute([$userId]);
            while ($order = $stmt->fetch()):
        ?>
        <div class="order-item" style="border: 1px solid #444; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
          <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #444; padding-bottom: 10px; margin-bottom: 10px;">
            <div>
              <div class="order-number" style="font-weight: 600;">Order #<?= htmlspecialchars($order['order_number'] ?? '') ?></div>
              <div class="order-status" style="color: <?= ($order['status'] ?? '') === 'cancelled' ? '#ff4444' : '#8ef000' ?>; margin-top: 4px;"><?= ucfirst($order['status'] ?? '') ?></div>
              <?php if ($order['payment_method'] === 'transfer' && ($order['payment_proof_status'] ?? 'not_uploaded') !== 'verified'): ?>
                <div style="color: #FFC107; font-size: 0.8em; margin-top: 4px;">
                  <i class="fas fa-clock"></i> Payment: <?= ucfirst($order['payment_proof_status'] ?? 'not_uploaded') ?>
                </div>
              <?php endif; ?>
            </div>
            <div style="text-align: right;">
              <div style="font-weight: 600;">RP <?= number_format($order['total_amount'] ?? 0, 0, ',', '.') ?></div>
              <div style="color: #bbb; font-size: 0.9em;"><?= date('d M Y', strtotime($order['created_at'] ?? '')) ?></div>
            </div>
          </div>
          <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 10px;">
            <a href="order_details.php?order_number=<?= urlencode($order['order_number'] ?? '') ?>" class="btn btn-outline btn-sm">Lihat Detail</a>
            <?php if ($order['payment_method'] === 'transfer' && ($order['payment_proof_status'] ?? 'not_uploaded') === 'not_uploaded'): ?>
              <a href="upload_payment.php?order_number=<?= urlencode($order['order_number'] ?? '') ?>" class="btn btn-primary btn-sm">
                <i class="fas fa-upload"></i> Upload Payment
              </a>
            <?php elseif ($order['payment_method'] === 'transfer' && ($order['payment_proof_status'] ?? 'not_uploaded') === 'uploaded'): ?>
              <a href="upload_payment.php?order_number=<?= urlencode($order['order_number'] ?? '') ?>" class="btn btn-secondary btn-sm">
                <i class="fas fa-eye"></i> View Payment
              </a>
            <?php endif; ?>
          </div>
        </div>
        <?php 
            endwhile;
        } catch (PDOException $e) {
            echo '<p style="color: #ff4444;">Error loading orders. Please try again.</p>';
        }
        ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>

