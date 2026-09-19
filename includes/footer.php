<footer class="site-footer" id="footer">
  <div class="container footer-grid">
    <div class="footer-brand">
      <a href="index.php" class="nav-logo" style="color:#fff;">
        <img src="assets/images/logo.png" alt="logo">
        <span><?= htmlspecialchars(SITE_NAME) ?></span>
      </a>
      <p>Total commitment in building industry — complete fire protection & safety engineering, installation, maintenance and equipment supply.</p>
      <div class="footer-social">
        <a href="#" title="Facebook">f</a>
        <a href="#" title="LinkedIn">in</a>
        <a href="#" title="Instagram">◎</a>
      </div>
    </div>

    <div class="footer-services">
      <h4>Services</h4>
      <ul>
        <li><a href="<?= $nav_mode === 'full' ? 'appointment.php?type=installation' : 'login.php?redirect=' . urlencode('product.php?service=installation') ?>">Project Engineering &amp; Installation</a></li>
        <li><a href="<?= $nav_mode === 'full' ? 'appointment.php?type=maintenance' : 'login.php?redirect=' . urlencode('product.php?service=maintenance') ?>">Maintenance &amp; Inspection Service</a></li>
        <li><a href="<?= $nav_mode === 'full' ? 'sale.php' : 'login.php?redirect=' . urlencode('product.php?service=supply') ?>">Fire Equipment Supply &amp; Sales</a></li>
      </ul>
    </div>

    <div class="footer-contact">
      <h4>Contact Us</h4>
      <ul>
        <li>Email: <?= htmlspecialchars(SITE_EMAIL) ?></li>
        <li>Tel: <?= htmlspecialchars(SITE_PHONE) ?></li>
        <li>Fax: <?= htmlspecialchars(SITE_FAX) ?></li>
      </ul>
    </div>

    <div class="footer-location">
      <h4>Location</h4>
      <div class="footer-map">
        <iframe src="<?= htmlspecialchars(MAP_EMBED_URL) ?>" width="100%" height="120" style="border:0;" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade" title="Location map"></iframe>
      </div>
      <p><?= htmlspecialchars(SITE_ADDRESS) ?></p>
    </div>
  </div>
  <div class="footer-bottom">
    &copy; <?= date('Y') ?> <?= htmlspecialchars(SITE_NAME) ?>. All rights reserved.
  </div>
</footer>
