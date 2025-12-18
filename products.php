<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
include 'includes/header.php';
?>
<section class="products-wrap">
  <h1 style="text-align:center; font-family:'Orbitron',sans-serif; font-size:48px; margin-top:1px; margin-bottom:30px; color:#2b2b2b;">PRODUCT LIST</h1>
  <div class="products-grid">
    <?php
    $stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
    while($p = $stmt->fetch()):
    ?>
    <div class="card">
      <a href="product.php?id=<?=$p['id']?>"><img src="assets/img/<?=rawurlencode($p['image'])?>" alt="<?=$p['title']?>"></a>
      <div class="meta">
        <h3><?=$p['title']?></h3>
        <div class="price">RP <?=number_format($p['price'],0,',','.')?></div>
      </div>
    </div>
    <?php endwhile; ?>
  </div>
</section>
<?php include 'includes/footer.php'; ?>
