<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
include 'includes/header.php';

$q = $_GET['q'] ?? '';
?>
<section style="padding:40px 6%;">
  <h2>Search results for: <?=htmlspecialchars($q)?></h2>
  <div class="products-grid">
  <?php
  if($q){
    $stmt = $pdo->prepare("SELECT * FROM products WHERE title LIKE ? LIMIT 20");
    $stmt->execute(["%$q%"]);
  } else {
    $stmt = $pdo->query("SELECT * FROM products LIMIT 20");
  }
  while($p = $stmt->fetch()):
  ?>
    <div class="card">
      <a href="product.php?id=<?=$p['id']?>"><img src="assets/img/<?=$p['image']?>" alt="<?=$p['title']?>"></a>
      <div class="meta">
        <h3><?=$p['title']?></h3>
        <div class="price">RP <?=number_format($p['price'],0,',','.')?></div>
      </div>
    </div>
  <?php endwhile; ?>
  </div>
</section>
<?php include 'includes/footer.php'; ?>
