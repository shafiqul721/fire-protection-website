<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';

$nav_mode = 'public';
$active_page = 'home';
$page_title = 'Home';

// Service cards content (also lives in DB service_categories, kept static here for the public page copy)
$services = [
  ['slug' => 'installation', 'title' => 'Project Engineering & Installation', 'text' => 'Custom M&E design, layout integration, wiring, piping and full turn-key setup to Bomba / NFPA standards.', 'img' => 'assets/images/installation.jpg'],
  ['slug' => 'maintenance', 'title' => 'Maintenance & Inspection Service', 'text' => 'Routine testing, compliance inspections, safety audits and scheduled upkeep to keep systems emergency-ready.', 'img' => 'assets/images/maintenance.jpg'],
  ['slug' => 'supply', 'title' => 'Fire Equipment Supply & Sales', 'text' => 'Extinguishers, exit signs, dry risers and clean-agent hardware for building fire protection.', 'img' => 'assets/images/supply.jpg'],
];

include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>

<!-- ===================== PROMO / JOB OPENING POPUP ===================== -->
<div class="promo-overlay" id="promoOverlay">
  <div class="promo-box">
    <button class="promo-close" id="promoClose" aria-label="Close">&times;</button>
    <img src="assets/images/job-opening-poster.jpg" alt="We're Hiring" class="promo-img">
    <div class="promo-body">
      <span class="eyebrow">We're Hiring</span>
      <h3>Join Our Team</h3>
      <p>We're looking for fire protection technicians and engineers. Apply today and grow your career with us.</p>
      <div class="promo-actions">
        <a href="login.php?redirect=<?= urlencode('job.php') ?>" class="btn btn-primary btn-sm">Apply Now</a>
        <button class="btn btn-outline btn-sm" id="promoDismiss" type="button">Maybe Later</button>
      </div>
    </div>
  </div>
</div>

<!-- ===================== HERO ===================== -->
<section class="hero" id="home">
  <div class="hero-slide active" style="background-image:url('assets/images/hero-1.jpg');">
    <div class="container hero-content">
      <span class="eyebrow">Fire Protection & Safety Engineering</span>
      <h1>Complete Fire Protection &amp; Safety Engineering</h1>
      <p>End-to-end fire system design, installation, maintenance and equipment supply — built to meet Bomba, NFPA and international authority standards.</p>
      <div class="hero-actions">
        <a href="#services" class="btn btn-primary">Our Services</a>
        <a href="login.php" class="btn btn-outline-white">Login / Register</a>
      </div>
    </div>
  </div>
  <div class="hero-slide" style="background-image:url('assets/images/hero-2.jpg');">
    <div class="container hero-content">
      <span class="eyebrow">Certified &amp; Compliant</span>
      <h1>Engineered to Malaysian &amp; International Standards</h1>
      <p>MS, BS, AS, ISO, NFPA compliant systems — inspected and maintained by a dedicated technical team.</p>
      <div class="hero-actions">
        <a href="#about" class="btn btn-primary">Know More</a>
      </div>
    </div>
  </div>
  <button class="hero-nav hero-prev" aria-label="Previous">&#10094;</button>
  <button class="hero-nav hero-next" aria-label="Next">&#10095;</button>
  <div class="hero-dots"></div>
</section>

<!-- ===================== ABOUT ===================== -->
<section class="section" id="about">
  <div class="container grid-2">
    <img src="assets/images/about-us.jpg" alt="About Us" style="width:100%; height:360px; object-fit:cover; border-radius:12px;">
    <div>
      <span class="eyebrow">About Us</span>
      <h2 class="section-title">Total Commitment in Building Industry</h2>
      <p class="section-sub">We deliver complete fire protection and safety engineering solutions — from design and installation to maintenance and equipment supply — trusted by developers, facility managers and building owners.</p>
      <a href="login.php?redirect=<?= urlencode('home.php') ?>" class="btn btn-primary" style="margin-top:10px;">Know More</a>
    </div>
  </div>
</section>

<!-- ===================== SERVICES ===================== -->
<section class="section section-soft" id="services">
  <div class="container">
    <div class="text-center" style="margin-bottom:48px;">
      <span class="eyebrow">Our Services</span>
      <h2 class="section-title">What We Do</h2>
      <p class="section-sub text-center">Three core service lines covering the full lifecycle of a building's fire protection system.</p>
    </div>
    <div class="grid-3">
      <?php foreach ($services as $s): ?>
      <div class="card">
        <img src="<?= htmlspecialchars($s['img']) ?>" alt="<?= htmlspecialchars($s['title']) ?>" class="card-media">
        <div class="card-body">
          <h3><?= htmlspecialchars($s['title']) ?></h3>
          <p><?= htmlspecialchars($s['text']) ?></p>
          <a href="login.php?redirect=<?= urlencode('product.php?service=' . $s['slug']) ?>" class="btn btn-outline btn-sm">See More</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/main.js"></script>
<script>
(function () {
  var overlay = document.getElementById('promoOverlay');
  if (!overlay) return;

  // Show once per browser session, not on every single page refresh
  if (sessionStorage.getItem('promoSeen')) return;

  function closePromo() {
    overlay.classList.remove('is-open');
    sessionStorage.setItem('promoSeen', '1');
  }

  setTimeout(function () {
    overlay.classList.add('is-open');
  }, 800);

  document.getElementById('promoClose').addEventListener('click', closePromo);
  document.getElementById('promoDismiss').addEventListener('click', closePromo);
  overlay.addEventListener('click', function (e) {
    if (e.target === overlay) closePromo();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closePromo();
  });
})();
</script>
</body>
</html>