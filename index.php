<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
include 'includes/header.php';
?>
<section class="hero">
  <div class="hero-left">
    <div class="hero-texture"></div>
    <div class="hero-copy">
      <h1>TEMUKAN JATI DIRIMU SEKARANG !!!</h1>
      <p class="lead">SELAMAT DATANG DI WEBSITE URBNFIT STREETWEAR</p>
      <a class="btn-cta" href="products.php">Lihat Semua Produk</a>
    </div>
  </div>
  <div class="hero-divider"></div>
  <div class="hero-right">
    <img src="assets/img/hero-hoodie.jpg" alt="URBNFIT Hoodie">
  </div>
</section>

<section class="brand-section">
  <div class="brand-left">
    <img src="assets/img/logo.png" alt="logo">
  </div>
  <div class="brand-right">
    <h2>BRAND IDENTITY</h2>
    <p>URBNFIT adalah brand streetwear sporty untuk anak muda urban yang energik dan percaya diri.
      Mengusung desain minimalis dengan aksen petir neon green sebagai simbol kekuatan dan kecepatan,
      URBNFIT hadir untuk mereka yang selalu bergerak dan tak takut menantang batas. Dengan slogan
      <strong style="color:var(--neon)">"Live Fast. Stay Strong."</strong>, URBNFIT bukan sekadar pakaian,
      tetapi mentalitas progresif generasi aktif masa kini.</p>
  </div>
</section>

<section class="products-wrap">
  <h2 style="text-align:center; font-family:'Orbitron',sans-serif; font-size:36px; margin-bottom:24px;">TOP SELLERS 🔥</h2>
  <div class="top-sellers-grid">
    <?php
    $stmt = $pdo->query("SELECT * FROM products ORDER BY sold DESC LIMIT 3");
    while($p = $stmt->fetch()):
    ?>
    <div class="card">
      <img src="assets/img/<?=htmlspecialchars($p['image'])?>" alt="<?=htmlspecialchars($p['title'])?>">
      <div class="meta">
        <h3><?=htmlspecialchars($p['title'])?></h3>
        <div class="price">RP <?=number_format($p['price'],0,',','.')?></div>
      </div>
    </div>
    <?php endwhile; ?>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
