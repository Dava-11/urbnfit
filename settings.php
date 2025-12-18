<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get user data
$userId = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$pageTitle = 'Settings - URBNFIT';
include 'includes/header.php';
?>

<div class="settings-page">
    <div class="settings-container">
        <div class="settings-header">
            <a href="account.php" class="back-btn">
                ←
            </a>
            <h1>Settings</h1>
            <div class="header-spacer"></div>
        </div>

        <div class="settings-sections">
            <!-- Profile Section -->
            <div class="settings-section">
                <h2 class="section-title">My Profile Info</h2>
                <a href="edit_profile.php" class="settings-item">
                    <div class="item-icon">
                        <?php if (!empty($user['profile_picture'])): ?>
                            <img src="assets/profile/<?= htmlspecialchars($user['profile_picture']) ?>" alt="Profile" style="width: 100%; height: 100%; border-radius: 999px; object-fit: cover; display: block;" />
                        <?php else: ?>
                            👤
                        <?php endif; ?>
                    </div>
                    <div class="item-content">
                        <h3>Personal Information</h3>
                        <p>Update your name, email, and profile picture</p>
                    </div>
                </a>
            </div>

            <!-- Delivery Info Section -->
            <div class="settings-section">
                <h2 class="section-title">Delivery Info</h2>
                <a href="manage_addresses.php" class="settings-item">
                    <div class="item-icon">
                        🛒
                    </div>
                    <div class="item-content">
                        <h3>Shipping Address</h3>
                        <p>Manage your delivery addresses</p>
                    </div>
                    <div class="item-action">
                        <i class="fas fa-chevron-right"></i>
                    </div>
                </a>
                <a href="edit_phone.php" class="settings-item">
                    <div class="item-icon">
                        ☎️
                    </div>
                    <div class="item-content">
                        <h3>Phone Number</h3>
                        <p><?php echo htmlspecialchars($user['phone'] ?? 'Not set'); ?></p>
                    </div>
                    <div class="item-action">
                        <i class="fas fa-chevron-right"></i>
                    </div>
                </a>
            </div>

            <!-- Account Section -->
            <div class="settings-section">
                <h2 class="section-title">Account</h2>
                <a href="change_password.php" class="settings-item">
                    <div class="item-icon">
                        🔐
                    </div>
                    <div class="item-content">
                        <h3>Change Password</h3>
                        <p>Update your account password</p>
                    </div>
                    <div class="item-action">
                        <i class="fas fa-chevron-right"></i>
                    </div>
                </a>
                <a href="delete_account.php" class="settings-item">
                    <div class="item-icon" style="color: #ff4d4f;">
                        🗑️
                    </div>
                    <div class="item-content">
                        <h3 style="color: #ff4d4f;">Delete Account</h3>
                        <p>Permanently delete your account and data</p>
                    </div>
                    <div class="item-action">
                        <i class="fas fa-chevron-right"></i>
                    </div>
                </a>
            </div>

            <!-- Logout Button -->
            <div class="settings-section">
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </div>
</div>

<style>
/* Settings Page Styles - URBNFIT Theme */
.settings-page {
    padding: 100px 20px 40px;
    max-width: 1200px;
    margin: 0 auto;
    background: #1a1a1a;
    min-height: 100vh;
}

.settings-container {
    background: #222;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
    border: 1px solid #333;
}

/* Ensure header logo is visible */
.site-header .logo img {
    height: 40px;
    width: auto;
    display: block;
}

.settings-header {
    display: flex;
    align-items: center;
    margin-bottom: 30px;
    padding-bottom: 15px;
    border-bottom: 1px solid #333;
    position: relative;
}

.settings-header h1 {
    font-size: 24px;
    font-weight: 700;
    color: #fff;
    margin: 0;
    text-align: center;
    flex: 1;
    font-family: 'Orbitron', sans-serif;
}

.back-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #333;
    color: #8ef000;
    text-decoration: none;
    transition: all 0.3s ease;
    border: 1px solid #444;
}

.back-btn:hover {
    background: #444;
    color: #8ef000;
    transform: translateX(-2px);
}

.back-btn i {
    font-size: 16px;
}

.header-spacer {
    width: 40px; /* Same as back button for balance */
}

.settings-sections {
    margin-top: 20px;
}

.settings-section {
    margin-bottom: 30px;
}

.section-title {
    font-size: 16px;
    font-weight: 600;
    color: #8ef000;
    margin-bottom: 15px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-family: 'Orbitron', sans-serif;
}

.settings-item {
    display: flex;
    align-items: center;
    padding: 16px 0;
    border-bottom: 1px solid #333;
    text-decoration: none;
    color: #fff;
    transition: all 0.3s ease;
    cursor: pointer;
}

.settings-item:last-child {
    border-bottom: none;
}

.settings-item:hover {
    background: #333;
    padding-left: 10px;
    border-radius: 8px;
}

.item-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: #333;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 15px;
    color: #8ef000;
    font-size: 18px;
    transition: all 0.3s ease;
}

.settings-item:hover .item-icon {
    background: #444;
    color: #8ef000;
}

.item-content {
    flex: 1;
}

.item-content h3 {
    margin: 0 0 4px 0;
    font-size: 16px;
    font-weight: 600;
    color: #fff;
}

.item-content p {
    margin: 0;
    font-size: 14px;
    color: #999;
}

.item-action {
    color: #666;
    font-size: 14px;
    transition: color 0.3s ease;
}

.settings-item:hover .item-action {
    color: #8ef000;
}

.logout-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    padding: 16px;
    background: #8ef000;
    color: #1a1a1a;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.3s ease;
    margin-top: 10px;
}

.logout-btn i {
    margin-right: 10px;
}

.logout-btn:hover {
    background: #7acc00;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(142, 240, 0, 0.3);
}

/* Special styling for delete account */
.settings-item .item-icon[style*="color: #ff4d4f"] {
    background: rgba(255, 77, 79, 0.2);
    color: #ff4d4f;
}

.settings-item:hover .item-icon[style*="color: #ff4d4f"] {
    background: rgba(255, 77, 79, 0.3);
}

.item-content h3[style*="color: #ff4d4f"] {
    color: #ff4d4f;
}

/* Responsive Design */
@media (max-width: 768px) {
    .settings-page {
        padding: 80px 15px 30px;
    }
    
    .settings-container {
        padding: 15px;
    }
    
    .settings-header h1 {
        font-size: 20px;
    }
    
    .settings-item {
        padding: 14px 0;
    }
    
    .item-content h3 {
        font-size: 15px;
    }
    
    .item-content p {
        font-size: 13px;
    }
    
    .item-icon {
        width: 35px;
        height: 35px;
        font-size: 16px;
    }
}
</style>

<?php include 'includes/footer.php'; ?>
