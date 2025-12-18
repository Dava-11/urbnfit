// Update main.js with this code
function handleAddToCart(e) {
    const btn = e.target.closest('.add-to-cart-btn');
    if (!btn) return;
    e.preventDefault();
    e.stopPropagation();

    // If button is already processing, ignore additional clicks
    if (btn.classList.contains('processing')) {
        return;
    }
    
    btn.classList.add('processing');
    const form = btn.closest('form');
    const productId = btn.dataset.id || (form ? form.querySelector('[name="product_id"]')?.value : null);
    const qty = btn.dataset.qty || (form ? form.querySelector('[name="qty"]')?.value : 1);

    // Resolve size
    let size = '';
    const activeSize = document.querySelector('.size-btn.active');
    if (activeSize) size = activeSize.dataset.size;
    if (!size && form) {
        const sizeInput = form.querySelector('[name="size"],[name="size_selected"]');
        if (sizeInput && sizeInput.value) size = sizeInput.value;
    }
    if (!size && btn.dataset.size) size = btn.dataset.size;

    // Validate size is selected
    if (!size) {
        showToast('Silakan pilih ukuran terlebih dahulu', true);
        btn.classList.remove('processing');
        return;
    }

    const payload = new FormData();
    payload.append('product_id', productId);
    payload.append('qty', qty);
    payload.append('size', size);

    // Show loading state
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menambahkan...';
    btn.disabled = true;

    fetch('add_to_cart.php', { 
        method: 'POST', 
        body: payload 
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Produk ditambahkan ke keranjang');
            // Update cart count if element exists
            const cartCountEl = document.querySelector('.cart-count');
            if (cartCountEl && data.cartCount !== undefined) {
                cartCountEl.textContent = data.cartCount;
            }
        } else {
            showToast(data.message || 'Gagal menambahkan', true);
        }
    })
    .catch(err => {
        console.error('Error:', err);
        showToast('Terjadi kesalahan koneksi', true);
    })
    .finally(() => {
        // Reset button state
        btn.innerHTML = originalText;
        btn.disabled = false;
        btn.classList.remove('processing');
    });
}

// Remove any existing event listeners first
document.removeEventListener('click', handleAddToCart);
// Add the event listener once
document.addEventListener('click', handleAddToCart);