<?php
// WhatsApp link built from SITE_PHONE (digits only, e.g. +6.019.351.0880 -> 60193510880)
$whatsapp_number = preg_replace('/\D/', '', SITE_PHONE);
$whatsapp_link = 'https://wa.me/' . $whatsapp_number . '?text=' . rawurlencode('Hello ' . SITE_NAME . ', I would like to enquire about your services.');

// Gmail compose link built from SITE_EMAIL (opens Gmail in a new tab with subject and message filled in)
$email_link = 'https://mail.google.com/mail/?view=cm&fs=1&to=' . rawurlencode(SITE_EMAIL) . '&su=' . rawurlencode('Enquiry - ' . SITE_NAME) . '&body=' . rawurlencode('Hello ' . SITE_NAME . ', I would like to enquire about your services.');
?>
<footer class="site-footer" id="footer">
  <div class="container footer-grid">
    <div class="footer-brand">
      <a href="index.php" class="nav-logo" style="color:#fff;">
        <img src="assets/images/logo.png" alt="logo">
        <span><?= htmlspecialchars(SITE_NAME) ?></span>
      </a>
      <p>Total commitment in building industry — complete fire protection & safety engineering, installation, maintenance and equipment supply.</p>
    </div>

    <div class="footer-services">
      <h4>Services</h4>
      <ul>
        <li><a href="<?= $nav_mode === 'full' ? 'appointment.php?type=installation' : 'product.php?service=installation' ?>">Project Engineering &amp; Installation</a></li>
        <li><a href="<?= $nav_mode === 'full' ? 'appointment.php?type=maintenance' : 'product.php?service=maintenance' ?>">Maintenance &amp; Inspection Service</a></li>
        <li><a href="<?= $nav_mode === 'full' ? 'sale.php' : 'product.php?service=supply' ?>">Fire Equipment Supply &amp; Sales</a></li>
      </ul>
    </div>

    <div class="footer-contact">
      <h4>Contact Us</h4>
      <ul>
        <li><span class="contact-label">Email:</span> <a href="<?= htmlspecialchars($email_link) ?>" target="_blank" rel="noopener noreferrer" title="Send us an email"><?= htmlspecialchars(SITE_EMAIL) ?></a></li>
        <li><span class="contact-label">Tel:</span> <a href="<?= htmlspecialchars($whatsapp_link) ?>" target="_blank" rel="noopener noreferrer" title="Chat with us on WhatsApp"><?= htmlspecialchars(SITE_PHONE) ?></a></li>
        <li><span class="contact-label">Fax:</span> <span class="contact-value"><?= htmlspecialchars(SITE_FAX) ?></span></li>
      </ul>
    </div>

    <div class="footer-location">
      <h4>Location</h4>
      <div class="footer-map">
        <iframe src="<?= htmlspecialchars(MAP_EMBED_URL) ?>" width="100%" height="260" style="border:0;" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade" title="Location map"></iframe>
      </div>
      <p><?= htmlspecialchars(SITE_ADDRESS) ?></p>
    </div>
  </div>
  <div class="footer-bottom">
    &copy; <?= date('Y') ?> <?= htmlspecialchars(SITE_NAME) ?>. All rights reserved.
  </div>
</footer>