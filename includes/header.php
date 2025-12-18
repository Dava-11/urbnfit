<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// Check if user is admin
$is_admin = isset($_SESSION['user_email']) && $_SESSION['user_email'] === 'admin@urbnfit.com';

$profileImageUrl = '';
if (isset($_SESSION['user_id'])) {
  if (!isset($pdo)) {
    require_once __DIR__ . '/db.php';
  }

  try {
    $stmt = $pdo->prepare('SELECT profile_picture FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $profile = $stmt->fetch();
    if ($profile && !empty($profile['profile_picture'])) {
      $profileImageUrl = 'assets/profile/' . $profile['profile_picture'];
    }
  } catch (Exception $e) {
    $profileImageUrl = '';
  }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>URBNFIT</title>
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Montserrat:wght@300;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
  <div class="topbar">
    <nav class="nav-left">
      <a href="products.php">SHOP</a>
      <a href="about.php">ABOUT</a>
      <a href="#" onclick="showKategoriPopup(); return false;">COLLECTIONS</a>
    </nav>
    <div class="logo">
      <a href="index.php"><img src="assets/img/logo.png" alt="URBNFIT logo"></a>
    </div>
    <div class="nav-right">
      <form action="search.php" method="get" class="search-form">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" style="margin-right:6px;">
          <path d="M7.333 12.667A5.333 5.333 0 1 0 7.333 2a5.333 5.333 0 0 0 0 10.667zM14 14l-2.9-2.9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <input name="q" placeholder="Search" />
      </form>
      <a href="cart.php" class="cart-link" title="Cart">
        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M5 5H15L14 11H6L5 5Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M7 15C7.55228 15 8 14.5523 8 14C8 13.4477 7.55228 13 7 13C6.44772 13 6 13.4477 6 14C6 14.5523 6.44772 15 7 15Z" fill="currentColor"/>
          <path d="M14 15C14.5523 15 15 14.5523 15 14C15 13.4477 14.5523 13 14 13C13.4477 13 13 13.4477 13 14C13 14.5523 13.4477 15 14 15Z" fill="currentColor"/>
        </svg>
      </a>
      <a href="<?php echo $is_admin ? 'admin/index.php' : 'account.php'; ?>" class="user-link" title="Account">
        <?php if (!empty($profileImageUrl)): ?>
          <img
            src="<?= htmlspecialchars($profileImageUrl) ?>"
            alt="Account"
            style="width: 28px; height: 28px; border-radius: 999px; object-fit: cover; display: block; border: 1px solid rgba(142, 240, 0, 0.35);"
          />
        <?php else: ?>
          <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M10 10C12.7614 10 15 7.76142 15 5C15 2.23858 12.7614 0 10 0C7.23858 0 5 2.23858 5 5C5 7.76142 7.23858 10 10 10Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M0 18C0 14.134 3.13401 11 7 11H13C16.866 11 20 14.134 20 18V20H0V18Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        <?php endif; ?>
      </a>
    </div>
  </div>
</header>
<main>

<?php include 'popup_kategori.php'; ?>
