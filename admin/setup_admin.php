<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

// Create admin user if not exists
$username = 'admin';
$email = 'admin@urbnfit.com';
$password = 'admin123'; // Change this after setup
$name = 'Administrator';

// Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

try {
    // Check if admin already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    
    if ($stmt->rowCount() === 0) {
        // Create admin user (without role and status columns)
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$name, $email, $hashed_password]);
        
        echo "<h2>Admin User Created Successfully!</h2>";
        echo "<p><strong>Username:</strong> admin</p>";
        echo "<p><strong>Password:</strong> admin123</p>";
        echo "<p><strong>Email:</strong> admin@urbnfit.com</p>";
        echo "<p><strong>Login URL:</strong> <a href='../login.php'>../login.php</a></p>";
        echo "<p><strong>Dashboard URL:</strong> <a href='index.php'>index.php</a></p>";
        echo "<p style='color: red;'><strong>Important:</strong> Change the password after first login!</p>";
    } else {
        echo "<h2>Admin user already exists!</h2>";
        echo "<p>Try logging in with existing credentials or delete the admin user first.</p>";
    }
} catch (PDOException $e) {
    echo "<h2>Error:</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>

<p><a href="index.php">Go to Dashboard</a> | <a href="../login.php">Go to Login</a></p>
