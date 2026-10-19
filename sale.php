<?php
require_once __DIR__ . '/includes/auth.php';
// Browsing and adding to cart is open to everyone; login is only required at checkout.
require_once __DIR__ . '/includes/cart.php';

$products = $pdo->query('SELECT * FROM products ORDER BY category, name')->fetchAll();
$cart = cart_summary($pdo);

// Build the category list (in first-seen order) with a running count per category,
// so the nav bar badges always match what's actually in the grid.
$categories = [];
foreach ($products as $p) {
    $cat = $p['category'] ?: 'General';
    if (!isset($categories[$cat])) { $categories[$cat] = 0; }
    $categories[$cat]++;
}

$logged_in = is_logged_in();
$nav_mode = $logged_in ? 'full' : 'public';
$active_page = 'services';
$page_title = 'Fire Equipment Supply & Sales';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar">
  <div class="container">
    <h1>Purchase</h1>
    <div class="breadcrumb"><a href="<?= $logged_in ? 'home.php' : 'index.php' ?>">Home</a><span class="sep">/</span><a href="product.php">Service</a><span class="sep">/</span>Fire Equipment Supply &amp; Sales</div>
  </div>
</div>

<section class="section" style="padding-bottom:0;">
  <div class="container">
    <!-- Search box: filters by product name as you type -->
    <div class="product-search">
      <input type="text" id="productSearch" placeholder="Search products by name…" autocomplete="off">
      <button type="button" id="productSearchBtn" class="btn btn-outline btn-sm" aria-label="Search">🔍 Search</button>
      <button type="button" id="productSearchClear" class="btn btn-outline btn-sm" style="display:none;">Clear</button>
    </div>

    <!-- Category navigation bar: click a pill to filter the grid below, no page reload -->
    <nav class="category-nav" id="categoryNav" aria-label="Product categories">
      <button type="button" class="cat-btn active" data-cat-target="all">
        All Products <span class="count">(<?= count($products) ?>)</span>
      </button>
      <?php foreach ($categories as $catName => $catCount): ?>
        <button type="button" class="cat-btn" data-cat-target="<?= htmlspecialchars($catName) ?>">
          <?= htmlspecialchars($catName) ?> <span class="count">(<?= $catCount ?>)</span>
        </button>
      <?php endforeach; ?>
    </nav>
  </div>
</section>

<section class="section" style="padding-top:0;">
  <div class="container sale-layout">
    <div>
      <div class="product-grid" id="productGrid">
      <?php foreach ($products as $p): ?>
        <div class="product-card" data-category="<?= htmlspecialchars($p['category']) ?>" data-name="<?= htmlspecialchars(mb_strtolower($p['name'])) ?>">
          <div class="card-media">
            <img src="assets/images/products/<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
          </div>
          <div class="card-body">
            <h4><?= htmlspecialchars($p['name']) ?></h4>
            <div class="price">RM <?= number_format($p['price'], 2) ?></div>
            <button class="btn btn-outline btn-sm btn-block js-add-cart" data-id="<?= $p['id'] ?>" <?= $p['stock'] < 1 ? 'disabled' : '' ?>>
              <?= $p['stock'] < 1 ? 'Out of Stock' : 'Add' ?>
            </button>
          </div>
        </div>
      <?php endforeach; ?>
      </div>
      <p class="category-empty" id="categoryEmpty">No products in this category yet.</p>
    </div>

    <div class="cart-box" id="cartBox">
      <div class="cart-box-head">
        <h3>🛒 Cart</h3>
        <button type="button" class="cart-close-btn" id="cartCloseBtn" aria-label="Close cart">&times;</button>
      </div>
      <div class="cart-items" id="cartItems">
        <?php if (empty($cart['items'])): ?>
          <p class="cart-empty" id="cartEmptyMsg">Your cart is empty.</p>
        <?php else: foreach ($cart['items'] as $item): ?>
          <div class="cart-item" data-id="<?= $item['id'] ?>">
            <div class="thumb">
              <img src="assets/images/products/<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
            </div>
            <div class="info">
              <div class="name"><?= htmlspecialchars($item['name']) ?></div>
              <div class="qty-controls">
                <button class="js-qty-down" type="button">−</button>
                <span class="js-qty"><?= $item['qty'] ?></span>
                <button class="js-qty-up" type="button">+</button>
              </div>
            </div>
            <div class="line-price">RM <span class="js-line-total"><?= number_format($item['line_total'], 2) ?></span></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
      <div class="cart-totals">
        <div><span>Delivery Fee</span><span>RM <span id="sumDelivery"><?= number_format($cart['delivery'], 2) ?></span></span></div>
        <div><span>Service Tax (SST)</span><span>RM <span id="sumTax"><?= number_format($cart['tax'], 2) ?></span></span></div>
        <div class="grand"><span>Total</span><span>RM <span id="sumTotal"><?= number_format($cart['total'], 2) ?></span></span></div>
      </div>
      <?php if ($logged_in): ?>
      <form action="stripe/create-checkout-session.php" method="POST">
        <button type="submit" class="btn btn-primary btn-block" id="payBtn" style="margin-top:16px;" <?= empty($cart['items']) ? 'disabled' : '' ?>>Pay with Stripe</button>
      </form>
      <?php else: ?>
      <!-- Guests can fill a cart, but must sign in to check out. Cart is kept in the session and survives login. -->
      <a href="login.php?redirect=<?= urlencode('sale.php') ?>" class="btn btn-primary btn-block <?= empty($cart['items']) ? 'is-disabled' : '' ?>" id="loginToPayBtn" style="margin-top:16px;" <?= empty($cart['items']) ? 'aria-disabled="true" tabindex="-1"' : '' ?>>Log in to Pay</a>
      <p class="cart-login-note" style="font-size:12px; text-align:center; margin-top:8px; opacity:.7;">You'll need an account to complete your purchase.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<button type="button" class="cart-reopen-btn" id="cartReopenBtn" aria-label="Open cart" style="display:none;">🛒</button>

<?php include __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/main.js"></script>
<script src="assets/js/cart.js"></script>
<script>
  const saleLayout = document.querySelector('.sale-layout');
  const cartCloseBtn = document.getElementById('cartCloseBtn');
  const cartReopenBtn = document.getElementById('cartReopenBtn');

  cartCloseBtn?.addEventListener('click', () => {
    saleLayout.classList.add('cart-hidden');
    cartReopenBtn.style.display = 'flex';
  });
  cartReopenBtn?.addEventListener('click', () => {
    saleLayout.classList.remove('cart-hidden');
    cartReopenBtn.style.display = 'none';
  });

  // Category nav + search box: filter the product grid client-side, no page reload.
  const catNav = document.getElementById('categoryNav');
  const catButtons = catNav ? catNav.querySelectorAll('.cat-btn') : [];
  const productCards = document.querySelectorAll('#productGrid .product-card');
  const emptyMsg = document.getElementById('categoryEmpty');
  const searchInput = document.getElementById('productSearch');
  const searchBtn = document.getElementById('productSearchBtn');
  const searchClearBtn = document.getElementById('productSearchClear');

  let activeCategory = 'all';

  function applyFilters() {
    const term = searchInput.value.trim().toLowerCase();
    searchClearBtn.style.display = term ? 'inline-flex' : 'none';

    let visibleCount = 0;
    productCards.forEach((card) => {
      const matchesCategory = activeCategory === 'all' || card.dataset.category === activeCategory;
      const matchesSearch = term === '' || card.dataset.name.includes(term);
      const match = matchesCategory && matchesSearch;
      card.classList.toggle('is-hidden', !match);
      if (match) visibleCount++;
    });
    emptyMsg?.classList.toggle('active', visibleCount === 0);
  }

  catButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      catButtons.forEach((b) => b.classList.toggle('active', b === btn));
      activeCategory = btn.dataset.catTarget;
      applyFilters();
    });
  });

  searchInput?.addEventListener('input', applyFilters);
  searchInput?.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });
  searchBtn?.addEventListener('click', applyFilters);
  searchClearBtn?.addEventListener('click', () => {
    searchInput.value = '';
    applyFilters();
    searchInput.focus();
  });
</script>
</body>
</html>