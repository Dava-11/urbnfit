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
    $name = $_POST['name'];
    $email = $_POST['email'];
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Invalid email format";
        header("Location: edit_profile.php");
        exit();
    }
    
    // Check if email already exists (except current user)
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $userId]);
    if ($stmt->fetch()) {
        $_SESSION['error'] = "Email already exists";
        header("Location: edit_profile.php");
        exit();
    }
    
    // Handle profile picture upload
    $profilePicture = $user['profile_picture'] ?? '';
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['profile_picture'];
        $fileName = time() . '_' . basename($file['name']);
        $targetPath = 'assets/profile/' . $fileName;
        
        // Create directory if not exists
        if (!file_exists('assets/profile')) {
            mkdir('assets/profile', 0777, true);
        }
        
        // Check file size (max 2MB)
        if ($file['size'] > 2 * 1024 * 1024) {
            $_SESSION['error'] = "File size must be less than 2MB";
            header("Location: edit_profile.php");
            exit();
        }
        
        // Check file type
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file['type'], $allowedTypes)) {
            $_SESSION['error'] = "Only JPG, PNG, GIF, and WebP files are allowed";
            header("Location: edit_profile.php");
            exit();
        }
        
        // Upload file
        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            $profilePicture = $fileName;
        }
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, profile_picture = ? WHERE id = ?");
        $stmt->execute([$name, $email, $profilePicture, $userId]);
        
        $_SESSION['success'] = "Profile updated successfully";
        header("Location: settings.php");
        exit();
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        $_SESSION['error'] = "Failed to update profile";
        header("Location: edit_profile.php");
        exit();
    }
}

$pageTitle = 'Edit Profile - URBNFIT';
include 'includes/header.php';
?>

<div class="edit-profile-page">
    <div class="edit-profile-container">
        <div class="edit-profile-header">
            <a href="settings.php" class="back-btn">
                ←
            </a>
            <h1>Personal Information</h1>
            <div class="header-spacer"></div>
        </div>

        <div class="edit-profile-content">
            <?php if (isset($_SESSION['error'])): ?>
                <div class="message error">
                    <?= htmlspecialchars($_SESSION['error']) ?>
                    <?php unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="edit-profile-form">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" value="<?= htmlspecialchars($user['name'] ?? '') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Profile Picture</label>
                    <div class="profile-picture-section">
                        <div class="current-picture">
                            <?php if ($user['profile_picture']): ?>
                                <img src="assets/profile/<?= htmlspecialchars($user['profile_picture']) ?>" alt="Profile Picture">
                            <?php else: ?>
                                <div class="no-picture">
                                    <span>No profile picture</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="upload-section">
                            <input type="file" name="profile_picture" accept="image/*">
                            <small>Max file size: 2MB (JPG, PNG, GIF, WebP)</small>
                        </div>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <span>Save Changes</span>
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
/* Edit Profile Page Styles - URBNFIT Theme */
.edit-profile-page {
    padding: 100px 20px 40px;
    max-width: 800px;
    margin: 0 auto;
    background: #1a1a1a;
    min-height: 100vh;
}

.edit-profile-container {
    background: #222;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
    border: 1px solid #333;
}

.edit-profile-header {
    display: flex;
    align-items: center;
    margin-bottom: 30px;
    padding-bottom: 15px;
    border-bottom: 1px solid #333;
}

.edit-profile-header h1 {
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

.edit-profile-form {
    margin-top: 20px;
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

.form-group input {
    width: 100%;
    padding: 12px;
    background: #333;
    border: 1px solid #444;
    border-radius: 8px;
    color: #fff;
    font-family: 'Montserrat', sans-serif;
    font-size: 14px;
    transition: all 0.3s ease;
}

.form-group input:focus {
    outline: none;
    border-color: #8ef000;
    background: #444;
}

.profile-picture-section {
    display: flex;
    gap: 20px;
    align-items: flex-start;
}

.current-picture {
    flex-shrink: 0;
}

.current-picture img {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid #333;
}

.no-picture {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: #333;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 3px solid #333;
    color: #999;
    font-size: 12px;
    text-align: center;
}

.upload-section {
    flex: 1;
}

.upload-section input[type="file"] {
    width: 100%;
    padding: 10px;
    background: #333;
    border: 1px solid #444;
    border-radius: 8px;
    color: #fff;
    margin-bottom: 5px;
}

.upload-section small {
    color: #999;
    font-size: 12px;
}

.form-actions {
    display: flex;
    gap: 15px;
    justify-content: flex-end;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #333;
}

.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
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
    background: #333;
    color: #fff;
    border: 1px solid #444;
}

.btn-secondary:hover {
    background: #444;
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
    .edit-profile-page {
        padding: 80px 15px 30px;
    }
    
    .edit-profile-container {
        padding: 15px;
    }
    
    .form-grid {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .profile-picture-section {
        flex-direction: column;
        gap: 15px;
    }
    
    .form-actions {
        flex-direction: column;
    }
}
</style>

<?php include 'includes/footer.php'; ?>
