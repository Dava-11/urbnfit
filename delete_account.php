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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'];
    $confirmation = $_POST['confirmation'] ?? '';
    
    // Validate inputs
    if (empty($password) || $confirmation !== 'DELETE') {
        $_SESSION['error'] = "Password and confirmation are required";
        header("Location: delete_account.php");
        exit();
    }
    
    // Verify password
    if (!password_verify($password, $user['password'])) {
        $_SESSION['error'] = "Incorrect password";
        header("Location: delete_account.php");
        exit();
    }
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // Delete user addresses
        $stmt = $pdo->prepare("DELETE FROM user_addresses WHERE user_id = ?");
        $stmt->execute([$userId]);
        
        // Delete user orders
        $stmt = $pdo->prepare("DELETE FROM orders WHERE user_id = ?");
        $stmt->execute([$userId]);
        
        // Delete user
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        
        // Commit transaction
        $pdo->commit();
        
        // Destroy session
        session_destroy();
        
        $_SESSION['success'] = "Your account has been deleted successfully";
        header("Location: index.php");
        exit();
        
    } catch (PDOException $e) {
        // Rollback transaction
        $pdo->rollback();
        error_log("Database error: " . $e->getMessage());
        $_SESSION['error'] = "Failed to delete account";
        header("Location: delete_account.php");
        exit();
    }
}

$pageTitle = 'Delete Account - URBNFIT';
include 'includes/header.php';
?>

<div class="delete-account-page">
    <div class="delete-account-container">
        <div class="delete-account-header">
            <a href="settings.php" class="back-btn">
                ←
            </a>
            <h1>Delete Account</h1>
            <div class="header-spacer"></div>
        </div>

        <div class="delete-account-content">
            <?php if (isset($_SESSION['error'])): ?>
                <div class="message error">
                    <?= htmlspecialchars($_SESSION['error']) ?>
                    <?php unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <div class="warning-section">
                <div class="warning-icon">⚠️</div>
                <div class="warning-content">
                    <h2>Warning: This action cannot be undone</h2>
                    <p>Deleting your account will permanently remove:</p>
                    <ul>
                        <li>All your personal information</li>
                        <li>Your order history</li>
                        <li>Your shipping addresses</li>
                        <li>Your saved preferences</li>
                    </ul>
                    <p><strong>You will lose access to your account immediately.</strong></p>
                </div>
            </div>

            <form method="POST" class="delete-account-form" onsubmit="return confirm('Are you absolutely sure you want to delete your account? This action cannot be undone.')">
                <div class="form-group">
                    <label>Enter your password to confirm</label>
                    <input type="password" name="password" required>
                </div>
                
                <div class="form-group">
                    <label>Type "DELETE" to confirm</label>
                    <input type="text" name="confirmation" required placeholder="DELETE">
                    <small>This helps prevent accidental account deletion</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-danger">
                        Delete My Account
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
/* Delete Account Page Styles - URBNFIT Theme */
.delete-account-page {
    padding: 100px 20px 40px;
    max-width: 600px;
    margin: 0 auto;
    background: #1a1a1a;
    min-height: 100vh;
}

.delete-account-container {
    background: #222;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
    border: 1px solid #333;
}

.delete-account-header {
    display: flex;
    align-items: center;
    margin-bottom: 30px;
    padding-bottom: 15px;
    border-bottom: 1px solid #333;
}

.delete-account-header h1 {
    font-size: 24px;
    font-weight: 700;
    color: #ff4444;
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

.header-spacer {
    width: 40px;
}

.delete-account-content {
    margin-top: 20px;
}

.warning-section {
    background: rgba(255, 68, 68, 0.1);
    border: 1px solid #ff4444;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 30px;
    display: flex;
    gap: 20px;
    align-items: flex-start;
}

.warning-icon {
    font-size: 48px;
    flex-shrink: 0;
}

.warning-content h2 {
    color: #ff4444;
    margin-bottom: 15px;
    font-family: 'Orbitron', sans-serif;
}

.warning-content p {
    color: #ccc;
    margin-bottom: 15px;
}

.warning-content ul {
    margin: 15px 0;
    padding-left: 20px;
}

.warning-content li {
    color: #ccc;
    margin-bottom: 8px;
}

.delete-account-form {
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

.btn-danger {
    background: #ff4444;
    color: #fff;
}

.btn-danger:hover {
    background: #da190b;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(255, 68, 68, 0.3);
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
    .delete-account-page {
        padding: 80px 15px 30px;
    }
    
    .delete-account-container {
        padding: 15px;
    }
    
    .warning-section {
        flex-direction: column;
        gap: 15px;
    }
    
    .form-actions {
        flex-direction: column;
    }
}
</style>

<?php include 'includes/footer.php'; ?>
