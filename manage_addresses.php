<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_address') {
        $name = $_POST['name'];
        $address = $_POST['address'];
        $city = $_POST['city'];
        $postalCode = $_POST['postal_code'];
        $phone = $_POST['phone'];
        $isDefault = isset($_POST['is_default']) ? 1 : 0;
        
        try {
            // If this is default, unset other default addresses
            if ($isDefault) {
                $stmt = $pdo->prepare("UPDATE user_addresses SET is_default = 0 WHERE user_id = ?");
                $stmt->execute([$userId]);
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO user_addresses (user_id, name, address, city, postal_code, phone, is_default) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $name, $address, $city, $postalCode, $phone, $isDefault]);
            
            $_SESSION['success'] = "Address added successfully";
            header("Location: manage_addresses.php");
            exit();
        } catch (PDOException $e) {
            error_log("Database error: " . $e->getMessage());
            $_SESSION['error'] = "Failed to add address";
            header("Location: manage_addresses.php");
            exit();
        }
    } elseif ($action === 'delete_address') {
        $addressId = $_POST['address_id'];
        
        try {
            $stmt = $pdo->prepare("DELETE FROM user_addresses WHERE id = ? AND user_id = ?");
            $stmt->execute([$addressId, $userId]);
            
            $_SESSION['success'] = "Address deleted successfully";
            header("Location: manage_addresses.php");
            exit();
        } catch (PDOException $e) {
            error_log("Database error: " . $e->getMessage());
            $_SESSION['error'] = "Failed to delete address";
            header("Location: manage_addresses.php");
            exit();
        }
    } elseif ($action === 'set_default') {
        $addressId = $_POST['address_id'];
        
        try {
            // Unset all default addresses
            $stmt = $pdo->prepare("UPDATE user_addresses SET is_default = 0 WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            // Set new default
            $stmt = $pdo->prepare("UPDATE user_addresses SET is_default = 1 WHERE id = ? AND user_id = ?");
            $stmt->execute([$addressId, $userId]);
            
            $_SESSION['success'] = "Default address updated";
            header("Location: manage_addresses.php");
            exit();
        } catch (PDOException $e) {
            error_log("Database error: " . $e->getMessage());
            $_SESSION['error'] = "Failed to update default address";
            header("Location: manage_addresses.php");
            exit();
        }
    }
}

// Get user addresses
try {
    $stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
    $stmt->execute([$userId]);
    $addresses = $stmt->fetchAll();
} catch (PDOException $e) {
    $addresses = [];
}

$pageTitle = 'Manage Addresses - URBNFIT';
include 'includes/header.php';
?>

<div class="manage-addresses-page">
    <div class="manage-addresses-container">
        <div class="manage-addresses-header">
            <a href="settings.php" class="back-btn">
                ←
            </a>
            <h1>Shipping Addresses</h1>
            <div class="header-spacer"></div>
        </div>

        <div class="manage-addresses-content">
            <?php if (isset($_SESSION['error'])): ?>
                <div class="message error">
                    <?= htmlspecialchars($_SESSION['error']) ?>
                    <?php unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="message success">
                    <?= htmlspecialchars($_SESSION['success']) ?>
                    <?php unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <!-- Add New Address Form -->
            <div class="add-address-section">
                <h2>Add New Address</h2>
                <form method="POST" class="address-form">
                    <input type="hidden" name="action" value="add_address">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="name" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="tel" name="phone" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Address</label>
                        <textarea name="address" rows="3" required></textarea>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>City</label>
                            <input type="text" name="city" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Postal Code</label>
                            <input type="text" name="postal_code" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_default">
                            <span>Set as default address</span>
                        </label>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            Add Address
                        </button>
                    </div>
                </form>
            </div>

            <!-- Existing Addresses -->
            <div class="existing-addresses-section">
                <h2>Your Addresses</h2>
                
                <?php if (empty($addresses)): ?>
                    <div class="empty-state">
                        <span>No addresses saved yet</span>
                    </div>
                <?php else: ?>
                    <div class="address-list">
                        <?php foreach ($addresses as $address): ?>
                            <div class="address-card">
                                <div class="address-info">
                                    <div class="address-header">
                                        <h3><?= htmlspecialchars($address['name']) ?></h3>
                                        <?php if ($address['is_default']): ?>
                                            <span class="default-badge">Default</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="address-details">
                                        <p><?= htmlspecialchars($address['address']) ?></p>
                                        <p><?= htmlspecialchars($address['city']) ?>, <?= htmlspecialchars($address['postal_code']) ?></p>
                                        <p><?= htmlspecialchars($address['phone']) ?></p>
                                    </div>
                                </div>
                                
                                <div class="address-actions">
                                    <?php if (!$address['is_default']): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="set_default">
                                            <input type="hidden" name="address_id" value="<?= $address['id'] ?>">
                                            <button type="submit" class="btn btn-secondary btn-sm">
                                                Set Default
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this address?')">
                                        <input type="hidden" name="action" value="delete_address">
                                        <input type="hidden" name="address_id" value="<?= $address['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
/* Manage Addresses Page Styles - URBNFIT Theme */
.manage-addresses-page {
    padding: 100px 20px 40px;
    max-width: 1000px;
    margin: 0 auto;
    background: #1a1a1a;
    min-height: 100vh;
}

.manage-addresses-container {
    background: #222;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
    border: 1px solid #333;
}

.manage-addresses-header {
    display: flex;
    align-items: center;
    margin-bottom: 30px;
    padding-bottom: 15px;
    border-bottom: 1px solid #333;
}

.manage-addresses-header h1 {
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

.manage-addresses-content {
    margin-top: 20px;
}

.add-address-section, .existing-addresses-section {
    margin-bottom: 40px;
}

.add-address-section h2, .existing-addresses-section h2 {
    font-size: 18px;
    color: #8ef000;
    margin-bottom: 20px;
    font-family: 'Orbitron', sans-serif;
}

.address-form {
    background: #333;
    padding: 20px;
    border-radius: 8px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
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

.form-group input, .form-group textarea {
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

.form-group input:focus, .form-group textarea:focus {
    outline: none;
    border-color: #8ef000;
    background: #555;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
}

.checkbox-label input[type="checkbox"] {
    width: auto;
    margin: 0;
}

.form-actions {
    display: flex;
    gap: 15px;
    justify-content: flex-end;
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
    background: #555;
    color: #fff;
}

.btn-secondary:hover {
    background: #666;
    color: #8ef000;
}

.btn-danger {
    background: #ff4444;
    color: #fff;
}

.btn-danger:hover {
    background: #da190b;
    transform: translateY(-2px);
}

.btn-sm {
    padding: 8px 16px;
    font-size: 12px;
}

.address-list {
    display: grid;
    gap: 20px;
}

.address-card {
    background: #333;
    border-radius: 8px;
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
}

.address-info {
    flex: 1;
}

.address-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 10px;
}

.address-header h3 {
    margin: 0;
    color: #fff;
    font-size: 16px;
    font-weight: 600;
}

.default-badge {
    background: #8ef000;
    color: #1a1a1a;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 600;
}

.address-details p {
    margin: 5px 0;
    color: #ccc;
    font-size: 14px;
}

.address-actions {
    display: flex;
    gap: 10px;
    align-items: flex-start;
}

.empty-state {
    text-align: center;
    padding: 40px;
    color: #999;
    background: #333;
    border-radius: 8px;
}

.message {
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.message.success {
    background: rgba(142, 240, 0, 0.2);
    color: #8ef000;
    border: 1px solid #8ef000;
}

.message.error {
    background: rgba(255, 77, 79, 0.2);
    color: #ff4d4f;
    border: 1px solid #ff4d4f;
}

@media (max-width: 768px) {
    .manage-addresses-page {
        padding: 80px 15px 30px;
    }
    
    .manage-addresses-container {
        padding: 15px;
    }
    
    .form-grid {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .address-card {
        flex-direction: column;
        gap: 15px;
    }
    
    .address-actions {
        width: 100%;
        justify-content: flex-start;
    }
}
</style>

<?php include 'includes/footer.php'; ?>
