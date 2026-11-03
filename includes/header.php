<?php
/**
 * Shared site header.
 * Set $nav_mode before including this file:
 *   'public' -> index.php only: Home / About / Service / Job / Contact (all anchors on index.php)
 *   'full'   -> logged-in pages: Home / Services (dropdown) / Product / Job / Contact + cart icon
 *
 * Optionally set $active_page (string) to highlight the current nav item.
 */
$nav_mode = $nav_mode ?? 'public';
$active_page = $active_page ?? '';
$user = current_user();
$cart_count = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) { $cart_count += $item['qty']; }
}
?>
<header class="site-header">
  <div class="container nav">
    <a href="<?= $nav_mode === 'public' ? 'index.php' : 'home.php' ?>" class="nav-logo">
      <img src="assets/images/logo.png" alt="<?= htmlspecialchars(SITE_NAME) ?> logo">
      <span><?= htmlspecialchars(SITE_NAME) ?></span>
    </a>

    <?php if ($nav_mode === 'public'): ?>
      <nav class="nav-links">
        <a href="index.php#home" class="<?= $active_page === 'home' ? 'active' : '' ?>">Home</a>
        <a href="index.php#about">About</a>
        <a href="index.php#services">Service</a>
        <a href="index.php#job">Job</a>
        <a href="index.php#footer">Contact</a>
      </nav>
    <?php else: ?>
      <nav class="nav-links">
        <a href="home.php" class="<?= $active_page === 'home' ? 'active' : '' ?>">Home</a>
        <div class="dropdown">
          <a href="product.php" class="<?= $active_page === 'services' ? 'active' : '' ?>">Services ▾</a>
          <div class="dropdown-menu">
            <a href="appointment.php?type=installation">Project Engineering &amp; Installation</a>
            <a href="appointment.php?type=maintenance">Maintenance &amp; Inspection Service</a>
            <a href="sale.php">Fire Equipment Supply &amp; Sales</a>
          </div>
        </div>
        <a href="product.php" class="<?= $active_page === 'product' ? 'active' : '' ?>">Product</a>
        <a href="job.php" class="<?= $active_page === 'job' ? 'active' : '' ?>">Job</a>
        <a href="index.php#footer">Contact</a>
      </nav>
    <?php endif; ?>

    <div class="nav-right">
      <?php if ($nav_mode === 'full'): ?>
        <a href="sale.php" class="icon-btn" title="Cart">
          🛒
          <?php if ($cart_count > 0): ?><span class="cart-count"><?= $cart_count ?></span><?php endif; ?>
        </a>
      <?php endif; ?>

      <div class="dropdown">
        <div class="icon-btn" title="Account">👤</div>
        <div class="dropdown-menu">
          <?php if ($user): ?>
            <div class="menu-label">Signed in as</div>
            <div style="padding:2px 12px 10px; font-size:13px; font-weight:600;"><?= htmlspecialchars($user['name']) ?></div>
            <div class="divider"></div>
            <a href="home.php">My Home</a>
            <?php if ($nav_mode === 'full'): ?>
              <a href="order-history.php">My Orders</a>
            <?php endif; ?>
            <a href="logout.php">Logout</a>
          <?php else: ?>
            <a href="login.php?mode=register">Register</a>
            <a href="login.php">Login</a>
            <div class="divider"></div>
            <a href="staff-login.php">Staff Login</a>
            <a href="admin-login.php">Admin</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</header>