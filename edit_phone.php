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
    $phone = $_POST['phone'];
    
    // Validate phone number (basic validation)
    if (!preg_match('/^[0-9+\-\s()]+$/', $phone)) {
        $_SESSION['error'] = "Invalid phone number format";
        header("Location: edit_phone.php");
        exit();
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET phone = ? WHERE id = ?");
        $stmt->execute([$phone, $userId]);
        
        $_SESSION['success'] = "Phone number updated successfully";
        header("Location: settings.php");
        exit();
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        $_SESSION['error'] = "Failed to update phone number";
        header("Location: edit_phone.php");
        exit();
    }
}

$pageTitle = 'Edit Phone - URBNFIT';
include 'includes/header.php';
?>

<div class="edit-phone-page">
    <div class="edit-phone-container">
        <div class="edit-phone-header">
            <a href="settings.php" class="back-btn">
                ←
            </a>
            <h1>Phone Number</h1>
            <div class="header-spacer"></div>
        </div>

        <div class="edit-phone-content">
            <?php if (isset($_SESSION['error'])): ?>
                <div class="message error">
                    <?= htmlspecialchars($_SESSION['error']) ?>
                    <?php unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <div class="current-phone">
                <h2>Current Phone Number</h2>
                <div class="phone-display">
                    <?= htmlspecialchars($user['phone'] ?? 'Not set') ?>
                </div>
            </div>

            <form method="POST" class="edit-phone-form">
                <div class="form-group">
                    <label>New Phone Number</label>
                    <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" 
                           placeholder="Enter your phone number" required>
                    <small>Include country code if needed (e.g., +62 for Indonesia)</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        Update Phone Number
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
/* Edit Phone Page Styles - URBNFIT Theme */
.edit-phone-page {
    padding: 100px 20px 40px;
    max-width: 600px;
    margin: 0 auto;
    background: #1a1a1a;
    min-height: 100vh;
}

.edit-phone-container {
    background: #222;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
    border: 1px solid #333;
}

.edit-phone-header {
    display: flex;
    align-items: center;
    margin-bottom: 30px;
    padding-bottom: 15px;
    border-bottom: 1px solid #333;
}

.edit-phone-header h1 {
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

.header-spacer {
    width: 40px;
}

.edit-phone-content {
    margin-top: 20px;
}

.current-phone {
    background: #333;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 30px;
}

.current-phone h2 {
    font-size: 16px;
    color: #8ef000;
    margin-bottom: 15px;
    font-family: 'Orbitron', sans-serif;
}

.phone-display {
    font-size: 18px;
    color: #fff;
    font-weight: 600;
    padding: 15px;
    background: #444;
    border-radius: 6px;
    border-left: 4px solid #8ef000;
}

.edit-phone-form {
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
    .edit-phone-page {
        padding: 80px 15px 30px;
    }
    
    .edit-phone-container {
        padding: 15px;
    }
    
    .form-actions {
        flex-direction: column;
    }
}
</style>

<?php include 'includes/footer.php'; ?>
