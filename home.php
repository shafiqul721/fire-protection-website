<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$nav_mode = 'full';
$active_page = 'home';
$page_title = 'Home';
$extra_head = '<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="https://unpkg.com/three@0.128.0/examples/js/controls/OrbitControls.js"></script>';

$standards = [
  'Malaysian Standards (MS)', 'Fire & Rescue Department', 'SIRIM', 'British Standards (BS)',
  'Machinery Department', 'Loss Prevention Council',
  'Australian Standards (AS)', 'Malaysian Fire Protection Association', 'LLOYDS',
  'International Std. Organization (ISO)', 'National Fire Protection Association',
];

include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>

<!-- ===================== HERO ===================== -->
<section class="hero" id="home">
  <div class="hero-slide active" style="background-image:url('assets/images/home-hero-1.jpg');">
    <div class="container hero-content">
      <span class="eyebrow">Welcome back, <?= htmlspecialchars(explode(' ', current_user()['name'])[0]) ?></span>
      <h1>Total Commitment in Building Industry</h1>
      <p>Book an appointment, browse equipment, or manage your fire protection needs — all in one place.</p>
      <div class="hero-actions">
        <a href="product.php" class="btn btn-primary">Explore Services</a>
        <a href="sale.php" class="btn btn-outline-white">Shop Equipment</a>
      </div>
    </div>
  </div>
  <div class="hero-slide" style="background-image:url('assets/images/home-hero-2.jpg');">
    <div class="container hero-content">
      <span class="eyebrow">Certified &amp; Compliant</span>
      <h1>Trusted Fire Protection Partner</h1>
      <p>From installation to maintenance, we keep your building's fire systems inspection-ready year-round.</p>
      <div class="hero-actions">
        <a href="product.php" class="btn btn-primary">View Services</a>
      </div>
    </div>
  </div>
  <button class="hero-nav hero-prev" aria-label="Previous">&#10094;</button>
  <button class="hero-nav hero-next" aria-label="Next">&#10095;</button>
  <div class="hero-dots"></div>
</section>

<!-- ===================== WHO ARE WE ===================== -->
<section class="section">
  <div class="container">
    <div class="text-center" style="margin-bottom:48px;">
      <span class="eyebrow">Who Are We?</span>
      <h2 class="section-title">About Us &amp; Our Quality Policy</h2>
    </div>
    <div class="grid-2-uneven">
      <div>
        <h3>About Us</h3>
        <p class="section-sub">We are a fire protection contractor specialist delivering design, installation, maintenance and equipment supply for commercial and industrial buildings, engineered to local and international authority standards.</p>
        <h3 style="margin-top:32px;">Company Quality Policy</h3>
        <p class="section-sub">We are committed to delivering safe, compliant and reliable fire protection systems through continuous training, certified engineering practice, and rigorous quality control at every project stage.</p>
      </div>
      <img src="assets/images/company.jpg" alt="Company" style="width:100%; height:380px; object-fit:cover; border-radius:12px;">
    </div>
  </div>
</section>

<!-- ===================== TOTAL COMMITMENT / 3D EXTINGUISHER ===================== -->
<section class="section section-soft">
  <div class="container">
    <h2 class="commitment-title">Total Commitment in <span class="accent">Building Industry</span></h2>
    <div class="commitment-grid">
      <div class="commitment-col">
        <p>Our growth as a leader in the industry stems from our total commitment to providing services, products and systems that can be depended on — performing effectively and efficiently in any fire emergency to prevent or minimise loss of life and property.</p>
        <p>We place competence and integrity above profitability, which is why our clients, consultants, contractors and suppliers have come to trust and respect the way we work.</p>
      </div>

      <div id="extinguisher-canvas" style="height:380px; width:100%;"></div>

      <div class="commitment-col">
        <p>With our "Total System Approach", we deliver the finished product and system to clients within cost and specification — and most importantly, on time and on quality, as that is the essence of our motto.</p>
        <p>The proven success of our approach reflects our capabilities in property and project management, and the underlying strength of our engineering support team.</p>
      </div>
    </div>
  </div>
</section>

<!-- ===================== STANDARDS ===================== -->
<section class="section">
  <div class="container">
    <h2 class="section-title" style="margin-bottom:32px;">Standard &amp; Code of Practice</h2>
    <div class="grid-2-uneven">
      <ul class="standards-grid">
        <?php foreach ($standards as $s): ?>
          <li><?= htmlspecialchars($s) ?></li>
        <?php endforeach; ?>
      </ul>
      <img src="assets/images/facility.jpg" alt="Facility / Pump Room" style="width:100%; height:260px; object-fit:cover; border-radius:12px;">
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/main.js"></script>
<script src="assets/js/fire-extinguisher-3d.js"></script>
</body>
</html>