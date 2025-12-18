<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'];
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];
    
    // Validate passwords
    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $_SESSION['error'] = "All fields are required";
        header("Location: change_password.php");
        exit();
    }
    
    if ($newPassword !== $confirmPassword) {
        $_SESSION['error'] = "New passwords do not match";
        header("Location: change_password.php");
        exit();
    }
    
    if (strlen($newPassword) < 6) {
        $_SESSION['error'] = "Password must be at least 6 characters long";
        header("Location: change_password.php");
        exit();
    }
    
    // Get current user password
    $userId = $_SESSION['user_id'];
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    // Verify current password
    if (!password_verify($currentPassword, $user['password'])) {
        $_SESSION['error'] = "Current password is incorrect";
        header("Location: change_password.php");
        exit();
    }
    
    // Update password
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    try {
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashedPassword, $userId]);
        
        $_SESSION['success'] = "Password updated successfully";
        header("Location: settings.php");
        exit();
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        $_SESSION['error'] = "Failed to update password";
        header("Location: change_password.php");
        exit();
    }
}

$pageTitle = 'Change Password - URBNFIT';
include 'includes/header.php';
?>

<div class="change-password-page">
    <div class="change-password-container">
        <div class="change-password-header">
            <a href="settings.php" class="back-btn">
                ←
            </a>
            <h1>Change Password</h1>
            <div class="header-spacer"></div>
        </div>

        <div class="change-password-content">
            <?php if (isset($_SESSION['error'])): ?>
                <div class="message error">
                    <?= htmlspecialchars($_SESSION['error']) ?>
                    <?php unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <div class="password-info">
                <h2>Security Information</h2>
                <ul>
                    <li>Password must be at least 6 characters long</li>
                    <li>Use a combination of letters and numbers</li>
                    <li>Avoid using common passwords</li>
                    <li>Change your password regularly for security</li>
                </ul>
            </div>

            <form method="POST" class="change-password-form">
                <div class="form-group">
                    <label>Current Password</label>
                    <input type="password" name="current_password" required>
                </div>
                
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" required minlength="6">
                    <small>Minimum 6 characters</small>
                </div>
                
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" required minlength="6">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        Update Password
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="window.location.href='settings.php'">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Change Password Page Styles - URBNFIT Theme */
.change-password-page {
    padding: 100px 20px 40px;
    max-width: 600px;
    margin: 0 auto;
    background: #1a1a1a;
    min-height: 100vh;
}

.change-password-container {
    background: #222;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
    border: 1px solid #333;
}

.change-password-header {
    display: flex;
    align-items: center;
    margin-bottom: 30px;
    padding-bottom: 15px;
    border-bottom: 1px solid #333;
}

.change-password-header h1 {
    font-size: 24px;
    font-weight: 700;
    color: #fff;
    margin: 0;
    text-align: center;
    flex: 1;
    font-family: 'Orbitron', fingernail sansexus sans-serif靡
}

 Margin:  Linden
    transform Ahmed: 0;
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

.header-spacer {
    width: 40px;
}

.change-password-content {
    margin-top: 20px;
}

.password-info {
    background: #333;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 30px;
}

.password-info h2 {
    font-size: 16px;
    color: #8ef000;
    margin-bottom: 15px;
    font-family: 'Orbitron', sans-serif;
}

.password-info ul {
    margin: 0;
    padding-left: 20px;
    color: #ccc;
}

.password-info li {
    margin-bottom: 8px;
    font-size: 14px;
}

.change-password-form {
    background: #333;
    padding: 20px;
    border-radius: 8px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #8ef000;
    font-weight: 600;
    font-family: 'Orbitron', sans-serif;
    font-size: 14px;
}

.form-group input {
    width: 100%;
    padding: 12px;
    background: #444;
    border: 1px solid #555;
    border-radius: 8px;
    color: #fff;
    font-family: 'Montserrat', sans-serif;
    font-size: 14px;
    transition: all 0.3s ease;
}

.form-group input:focus {
    outline: none;
    border-color: #8ef000;
    background: #555;
}

.form-group small {
    display: block;
    margin-top: 5px;
    color: #999;
    font-size: 12px;
}

.form-actions {
    display: flex;
    gap: 15px;
    justify-content: flex-end;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #444;
}

.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    font-family: 'Montserrat', sans-serif;
}

.btn-primary {
    background: #8ef000;
    color: #1a1a1a;
}

.btn-primary:hover {
    background: #7acc00;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(142, 240, 0, 0.3);
}

.btn-secondary {
    background: #444;
    color: #fff;
    border: 1px solid #555;
}

.btn-secondary:hover {
    background: #555;
    color: #8ef000;
}

.message {
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.message.error {
    background: rgba(255, 77, 79, 0.2);
    color: #ff4d4f;
    border: 1px solid #ff4d4f;
}

@media (max-width: 768px) {
    .change-password-page {
        padding: 80px 15px 30px;
    }
    
    .change-password-container {
        padding: 15px;
    }
    
    .form-actions {
        flex-direction: column;
    }
}
</style>

<?php include 'includes/footer.php'; ?>
