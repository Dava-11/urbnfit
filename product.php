<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
include 'includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$p = $stmt->fetch();

if(!$p){
  echo "<div style='padding:60px 6%;'>Produk tidak ditemukan</div>";
  include 'includes/footer.php';
  exit;
}

$sizes = $pdo->prepare("SELECT * FROM product_sizes WHERE product_id = ?");
$sizes->execute([$id]);
$sizes = $sizes->fetchAll();
?>

<section class="product-detail">
  <div class="left">
    <div class="product-card">
      <img src="assets/img/<?=$p['image']?>" alt="<?=$p['title']?>" style="width:100%;">
    </div>
  </div>
  <div class="right">
    <h1><?=$p['title']?></h1>
    <div class="price">Rp <?=number_format($p['price'],0,',','.')?></div>
    <div class="color">
      <label>Color</label>
      <div style="width:40px;height:40px;background:#fff;border:1px solid #ccc;margin:8px 0;"></div>
    </div>
    <div class="sizes">
      <label>Size</label><br/>
      <?php foreach($sizes as $s): ?>
        <button type="button" class="size-btn" data-size="<?=$s['size_label']?>"><?=$s['size_label']?></button>
      <?php endforeach; ?>
    </div>

    <p style="margin-top:18px; color:#222; line-height:1.6;">
      <?=$p['description']?>
    </p>

    <form class="add-to-cart-form" style="margin-top:20px;">
      <input type="hidden" name="product_id" value="<?=$p['id']?>">
      <input type="hidden" name="size" id="selected-size" value="">
      <input type="hidden" name="qty" value="1">
      <button class="add-to-cart add-to-cart-btn" data-id="<?=$p['id']?>" type="submit">Masukkan Keranjang</button>
    </form>
  </div>
</section>

<!-- Cart Popup -->
<div class="cart-popup-overlay" id="cartPopup">
  <div class="cart-popup">
    <button class="cart-popup-close" id="closeCartPopup">&times;</button>
    <h2 class="cart-popup-title">Detail Pesanan</h2>
    
    <div class="cart-items" id="cartItems">
      <!-- Cart items will be dynamically inserted here -->
    </div>
    
    <div class="cart-summary">
      <div class="subtotal">
        <span>Total Harga</span>
        <span id="cartTotal">Rp 0</span>
      </div>
      
      <div class="cart-buttons">
        <a href="products.php" class="btn-continue">Lanjut Belanja</a>
        <a href="cart.php" class="btn-checkout">Checkout</a>
      </div>
    </div>
  </div>
</div>

<!-- Include cart popup CSS -->
<link rel="stylesheet" href="assets/css/cart-popup.css">

<!-- JavaScript for cart functionality -->
<script>
document.addEventListener('DOMContentLoaded', function() {
  // Size selection
  const sizeBtns = document.querySelectorAll('.size-btn');
  const selectedSizeInput = document.getElementById('selected-size');
  
  sizeBtns.forEach(btn => {
    btn.addEventListener('click', function(e) {
      e.preventDefault();
      sizeBtns.forEach(b => b.classList.remove('active'));
      this.classList.add('active');
      selectedSizeInput.value = this.getAttribute('data-size');
    });
  });

  // Cart popup elements
  const cartPopup = document.getElementById('cartPopup');
  const closeCartBtn = document.getElementById('closeCartPopup');
  const addToCartForms = document.querySelectorAll('.add-to-cart-form');
  const cartItemsContainer = document.getElementById('cartItems');
  const cartTotalElement = document.getElementById('cartTotal');

  // Show cart popup
  function showCartPopup() {
    cartPopup.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    updateCartDisplay();
  }

  // Hide cart popup
  function hideCartPopup() {
    cartPopup.style.display = 'none';
    document.body.style.overflow = 'auto';
  }

  // Close popup when clicking outside
  cartPopup.addEventListener('click', function(e) {
    if (e.target === cartPopup) {
      hideCartPopup();
    }
  });

  // Close button
  closeCartBtn.addEventListener('click', hideCartPopup);

  // Add to cart form submission
  addToCartForms.forEach(form => {
    form.addEventListener('submit', function(e) {
      e.preventDefault();
      
      const formData = new FormData(this);
      const productId = formData.get('product_id');
      const size = formData.get('size');
      const qty = parseInt(formData.get('qty')) || 1;

      if (!size) {
        alert('Silakan pilih ukuran terlebih dahulu');
        return;
      }

      // Send AJAX request to add to cart
      fetch('add_to_cart.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}&size=${encodeURIComponent(size)}&qty=${qty}`
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          showCartPopup();
          updateCartCount();
        } else {
          alert(data.message || 'Gagal menambahkan ke keranjang');
        }
      })
      .catch(error => {
        console.error('Error:', error);
        alert('Terjadi kesalahan saat menambahkan ke keranjang');
      });
    });
  });

  // Update cart display
  function updateCartDisplay() {
    fetch('get_cart_items.php')
      .then(response => response.json())
      .then(data => {
        if (data.items && data.items.length > 0) {
          let itemsHtml = '';
          let total = 0;

          data.items.forEach(item => {
            const itemTotal = item.price * item.qty;
            total += itemTotal;

            itemsHtml += `
              <div class="cart-item">
                <img src="assets/img/${item.image}" alt="${item.title}" class="cart-item-image">
                <div class="cart-item-details">
                  <h3 class="cart-item-title">${item.title}</h3>
                  <div class="cart-item-size">Size: ${item.size}</div>
                  <div class="quantity-controls">
                    <button class="quantity-btn minus" data-id="${item.id}">-</button>
                    <input type="number" class="quantity-input" value="${item.qty}" min="1" data-id="${item.id}">
                    <button class="quantity-btn plus" data-id="${item.id}">+</button>
                  </div>
                  <div class="cart-item-price">Rp ${itemTotal.toLocaleString('id-ID')}</div>
                </div>
              </div>
            `;
          });

          cartItemsContainer.innerHTML = itemsHtml;
          cartTotalElement.textContent = `Rp ${total.toLocaleString('id-ID')}`;
          
          // Add event listeners to quantity controls
          setupQuantityControls();
        } else {
          cartItemsContainer.innerHTML = '<p>Keranjang kosong</p>';
          cartTotalElement.textContent = 'Rp 0';
        }
      })
      .catch(error => {
        console.error('Error fetching cart items:', error);
        cartItemsContainer.innerHTML = '<p>Gagal memuat keranjang</p>';
      });
  }

  // Setup quantity controls
  function setupQuantityControls() {
    const quantityInputs = document.querySelectorAll('.quantity-input');
    const plusBtns = document.querySelectorAll('.quantity-btn.plus');
    const minusBtns = document.querySelectorAll('.quantity-btn.minus');

    function updateQuantity(itemId, newQty) {
      if (newQty < 1) return;

      fetch('update_cart_item.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `item_id=${itemId}&qty=${newQty}`
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          updateCartDisplay();
          updateCartCount();
        }
      });
    }

    quantityInputs.forEach(input => {
      input.addEventListener('change', function() {
        const itemId = this.getAttribute('data-id');
        updateQuantity(itemId, parseInt(this.value));
      });
    });

    plusBtns.forEach(btn => {
      btn.addEventListener('click', function() {
        const itemId = this.getAttribute('data-id');
        const input = this.parentElement.querySelector('.quantity-input');
        const newQty = parseInt(input.value) + 1;
        input.value = newQty;
        updateQuantity(itemId, newQty);
      });
    });

    minusBtns.forEach(btn => {
      btn.addEventListener('click', function() {
        const itemId = this.getAttribute('data-id');
        const input = this.parentElement.querySelector('.quantity-input');
        const newQty = Math.max(1, parseInt(input.value) - 1);
        input.value = newQty;
        updateQuantity(itemId, newQty);
      });
    });
  }

  // Update cart count in header
  function updateCartCount() {
    fetch('get_cart_count.php')
      .then(response => response.json())
      .then(data => {
        const cartCount = document.querySelector('.cart-count');
        if (cartCount) {
          cartCount.textContent = data.count;
          cartCount.style.display = data.count > 0 ? 'flex' : 'none';
        }
      });
  }
});
</script>

<script>
const sizeButtons = document.querySelectorAll('.size-btn');
const sizeInput = document.getElementById('selected-size');
if (sizeButtons.length) {
  sizeButtons[0].classList.add('active');
  sizeButtons[0].style.outline = '2px solid #222';
  sizeInput.value = sizeButtons[0].dataset.size;
}
sizeButtons.forEach(b=>{
  b.addEventListener('click',function(e){
    e.preventDefault();
    sizeButtons.forEach(x=>{
      x.style.outline='none';
      x.classList.remove('active');
    });
    this.classList.add('active');
    this.style.outline='2px solid #222';
    sizeInput.value = this.dataset.size;
  });
});
</script>

<!-- Cart Popup -->
<div class="cart-popup-overlay" id="cartPopup">
  <div class="cart-popup">
    <button class="cart-popup-close" id="closeCartPopup">&times;</button>
    <h3 class="cart-popup-title">Keranjang Saya</h3>
    <div id="cartPopupContent">
      <!-- Cart items will be dynamically inserted here -->
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const cartPopup = document.getElementById('cartPopup');
  const closeCartBtn = document.getElementById('closeCartPopup');
  const addToCartForms = document.querySelectorAll('.add-to-cart-form');
  const cartPopupContent = document.getElementById('cartPopupContent');
  const selectedSizeInput = document.getElementById('selected-size');

  // Handle size selection
  document.querySelectorAll('.size-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
      e.preventDefault();
      document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('active'));
      this.classList.add('active');
      selectedSizeInput.value = this.getAttribute('data-size');
    });
  });

  // Handle add to cart form submission
  addToCartForms.forEach(form => {
    form.addEventListener('submit', function(e) {
      e.preventDefault();
      
      // Check if size is selected
      if (!selectedSizeInput.value) {
        alert('Silakan pilih ukuran terlebih dahulu');
        return;
      }

      const formData = new FormData(this);
      
      // Show loading state
      const submitBtn = this.querySelector('button[type="submit"]');
      const originalText = submitBtn.textContent;
      submitBtn.disabled = true;
      submitBtn.textContent = 'Menambahkan...';

      fetch('add_to_cart.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          updateCartPopup();
          cartPopup.style.display = 'flex';
          updateCartCount();
        } else {
          alert(data.message || 'Terjadi kesalahan saat menambahkan ke keranjang');
        }
      })
      .catch(error => {
        console.error('Error:', error);
        alert('Terjadi kesalahan saat menambahkan ke keranjang');
      })
      .finally(() => {
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
      });
    });
  });

  // Close popup when clicking outside
  cartPopup.addEventListener('click', function(e) {
    if (e.target === cartPopup) {
      cartPopup.style.display = 'none';
    }
  });

  // Close popup when clicking close button
  closeCartBtn.addEventListener('click', function() {
    cartPopup.style.display = 'none';
  });

  // Update cart popup content
  function updateCartPopup() {
    fetch('get_cart_items.php')
      .then(response => response.json())
      .then(data => {
        if (data.items && data.items.length > 0) {
          let html = '';
          let subtotal = 0;

          data.items.forEach(item => {
            const itemTotal = item.price * item.qty;
            subtotal += itemTotal;
            
            html += `
              <div class="cart-item">
                <img src="assets/img/${item.image}" alt="${item.title}" class="cart-item-image">
                <div class="cart-item-details">
                  <div class="cart-item-title">${item.title}</div>
                  <div class="cart-item-size">Size: ${item.size || '-'}</div>
                  <div class="quantity-controls">
                    <button class="quantity-btn minus" data-id="${item.id}">-</button>
                    <input type="number" class="quantity-input" value="${item.qty}" min="1" data-id="${item.id}">
                    <button class="quantity-btn plus" data-id="${item.id}">+</button>
                  </div>
                </div>
                <div class="cart-item-price">Rp ${item.price.toLocaleString('id-ID')}</div>
              </div>
            `;
          });

          html += `
            <div class="cart-summary">
              <div class="subtotal">
                <span>Subtotal</span>
                <span>Rp ${subtotal.toLocaleString('id-ID')}</span>
              </div>
              <div class="cart-buttons">
                <a href="products.php" class="btn-continue">Lanjut Belanja</a>
                <a href="cart.php" class="btn-checkout">Checkout</a>
              </div>
            </div>
          `;

          cartPopupContent.innerHTML = html;
          attachQuantityEventListeners();
        } else {
          cartPopupContent.innerHTML = '<p>Keranjang Anda kosong</p>';
        }
      })
      .catch(error => {
        console.error('Error:', error);
        cartPopupContent.innerHTML = '<p>Terjadi kesalahan saat memuat keranjang</p>';
      });
  }

  // Attach event listeners to quantity controls
  function attachQuantityEventListeners() {
    document.querySelectorAll('.quantity-btn').forEach(btn => {
      btn.addEventListener('click', function() {
        const input = this.parentElement.querySelector('.quantity-input');
        let value = parseInt(input.value);
        
        if (this.classList.contains('plus')) {
          value++;
        } else if (this.classList.contains('minus')) {
          value = Math.max(1, value - 1);
        }
        
        input.value = value;
        updateCartItem(this.getAttribute('data-id'), value);
      });
    });

    document.querySelectorAll('.quantity-input').forEach(input => {
      input.addEventListener('change', function() {
        const value = Math.max(1, parseInt(this.value) || 1);
        this.value = value;
        updateCartItem(this.getAttribute('data-id'), value);
      });
    });
  }

  // Update cart item quantity
  function updateCartItem(itemId, quantity) {
    const formData = new FormData();
    formData.append('item_id', itemId);
    formData.append('quantity', quantity);

    fetch('update_cart_item.php', {
      method: 'POST',
      body: formData
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        updateCartPopup();
        updateCartCount();
      }
    })
    .catch(error => {
      console.error('Error:', error);
    });
  }

  // Update cart count in header
  function updateCartCount() {
    fetch('get_cart_count.php')
      .then(response => response.json())
      .then(data => {
        const cartCount = document.querySelector('.cart-count');
        if (cartCount) {
          cartCount.textContent = data.count;
          cartCount.style.display = data.count > 0 ? 'flex' : 'none';
        }
      });
  }
});
</script>

<?php include 'includes/footer.php'; ?>
