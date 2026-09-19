<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/cart.php';

$products = $pdo->query('SELECT * FROM products ORDER BY id')->fetchAll();
$cart = cart_summary($pdo);

$nav_mode = 'full';
$active_page = 'services';
$page_title = 'Fire Equipment Supply & Sales';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar">
  <div class="container">
    <h1>Purchase</h1>
    <div class="breadcrumb"><a href="home.php">Home</a><span class="sep">/</span><a href="product.php">Service</a><span class="sep">/</span>Fire Equipment Supply &amp; Sales</div>
  </div>
</div>

<section class="section">
  <div class="container sale-layout">
    <div class="product-grid">
      <?php foreach ($products as $p): ?>
        <div class="product-card">
          <div class="img-placeholder card-media"><?= htmlspecialchars($p['name']) ?></div>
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

    <div class="cart-box">
      <h3>🛒 Cart</h3>
      <div class="cart-items" id="cartItems">
        <?php if (empty($cart['items'])): ?>
          <p class="cart-empty" id="cartEmptyMsg">Your cart is empty.</p>
        <?php else: foreach ($cart['items'] as $item): ?>
          <div class="cart-item" data-id="<?= $item['id'] ?>">
            <div class="img-placeholder thumb" style="font-size:8px;">IMG</div>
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
      <form action="stripe/create-checkout-session.php" method="POST">
        <button type="submit" class="btn btn-primary btn-block" id="payBtn" style="margin-top:16px;" <?= empty($cart['items']) ? 'disabled' : '' ?>>Pay with Stripe</button>
      </form>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/main.js"></script>
<script src="assets/js/cart.js"></script>
</body>
</html>
