<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $email = $_POST['email'] ?? '';
  $password = $_POST['password'] ?? '';
  $confirm_password = $_POST['confirm_password'] ?? '';
  
  if ($email && $password && $confirm_password) {
    if ($password !== $confirm_password) {
      $error = 'Password dan konfirmasi password tidak cocok';
    } else {
      // Check if email already exists
      $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
      $stmt->execute([$email]);
      if ($stmt->fetch()) {
        $error = 'Email sudah terdaftar';
      } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (email, password, name) VALUES (?, ?, ?)");
        try {
          $stmt->execute([$email, $hashedPassword, explode('@', $email)[0]]);
          echo '<script>alert("Akun berhasil dibuat! Silakan login."); window.location.href = "login.php";</script>';
          exit();
        } catch (Exception $e) {
          $error = 'Terjadi kesalahan saat mendaftar';
        }
      }
    }
  } else {
    $error = 'Harap isi semua field';
  }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Register - URBNFIT</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body class="auth-page">
  <div class="auth-header">
    <a href="index.php" class="back-btn">
      <i class="fas fa-arrow-left"></i>
    </a>
    <h1 class="auth-title">Register</h1>
    <div style="width:24px;"></div>
  </div>

  <div class="auth-container">
    <div class="auth-card">
      <div class="auth-logo">
        <span>URBNFIT</span>
      </div>
      
      <?php if ($error): ?>
      <div class="auth-error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      
      <?php if ($success): ?>
      <div class="auth-success"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>
      
      <form method="POST" class="auth-form">
        <div class="form-group">
          <input type="email" id="email" name="email" required placeholder="Email">
        </div>
        
        <div class="form-group" style="position: relative;">
          <input type="password" id="password" name="password" required placeholder="Password" style="padding-right: 40px;">
          <span class="password-toggle" onclick="togglePassword('password')" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #666;">
            <i class="fas fa-eye" id="password-toggle-icon"></i>
          </span>
        </div>
        
        <div class="form-group" style="position: relative;">
          <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirm Password" style="padding-right: 40px;">
          <span class="password-toggle" onclick="togglePassword('confirm_password')" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #666;">
            <i class="fas fa-eye" id="confirm_password-toggle-icon"></i>
          </span>
        </div>
        
        <button type="submit" class="auth-submit-btn">Sign Up</button>
      </form>
      
      <div class="auth-links">
        <a href="login.php" class="auth-link">Sudah punya akun? Login</a>
      </div>
    </div>
  </div>
  
  <script>
    function togglePassword(fieldId) {
      const passwordField = document.getElementById(fieldId);
      const toggleIcon = document.getElementById(fieldId + '-toggle-icon');
      
      if (passwordField.type === 'password') {
        passwordField.type = 'text';
        toggleIcon.classList.remove('fa-eye');
        toggleIcon.classList.add('fa-eye-slash');
      } else {
        passwordField.type = 'password';
        toggleIcon.classList.remove('fa-eye-slash');
        toggleIcon.classList.add('fa-eye');
      }
    }
  </script>
</body>
</html>


