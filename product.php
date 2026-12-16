<?php
require_once __DIR__ . '/includes/auth.php';
// Open to everyone: visitors can read about every service without logging in.

$logged_in = is_logged_in();
$nav_mode = $logged_in ? 'full' : 'public';
$active_page = 'product';
$page_title = 'Our Products & Services';

$categories = [
  'installation' => [
    'label' => 'Project Engineering & Installation',
    'intro' => 'Custom mechanical and electrical (M&E) design, layout integration, wiring, piping, and full turn-key setup to meet local and international authority standards (e.g., Bomba / NFPA).',
    'img' => 'assets/images/services/installation.jpg',
    'items' => [
      ['Conventional & Addressable Fire Alarm System', 'Detects smoke, heat, or fire and signals the master panel. Conventional systems pinpoint general zones, while addressable systems identify the exact detector or location triggered.', 'assets/images/products/installation-1.jpg'],
      ['Fireman Intercom System', 'A dedicated, emergency two-way voice communication network enabling fire officers and command centers to coordinate rescue and suppression operations in large buildings.', 'assets/images/products/installation-2.jpg'],
      ['Public Annunciation & Evacuation System', 'Integrated public address system used to broadcast emergency voice messages and automated evacuation tones across specific zones during a fire event.', 'assets/images/products/installation-3.jpg'],
      ['Deluge System', 'An open-nozzle suppression system that discharges large volumes of water simultaneously across an entire area upon fire detection, used in high-hazard environments.', 'assets/images/products/installation-4.jpg'],
      ['UV/IR Detection and AFFF Foam System', 'Combines Ultra-Violet/Infra-Red flame sensors with Aqueous Film Forming Foam (AFFF) to rapidly detect and extinguish liquid fuel/chemical fires.', 'assets/images/products/installation-5.jpg'],
    ],
    'cta_label' => 'Make an Appointment',
    'cta_link' => 'appointment.php?type=installation',
  ],
  'maintenance' => [
    'label' => 'Maintenance & Inspection Services',
    'intro' => 'Routine testing, authority compliance inspections, safety audits, and scheduled upkeep to ensure all systems perform reliably during an emergency.',
    'img' => 'assets/images/services/maintenance.jpg',
    'items' => [
      ['Dry Riser System Inspection & Servicing', 'Periodic pressure testing, valve checks, and pipe integrity inspections of the unpressurized main line used by firefighters.', 'assets/images/products/maintenance-1.jpg'],
      ['Total Flooding System Maintenance', 'Functional testing, cylinder weight/pressure audits, and nozzle inspections for clean-agent gas fire suppression systems in critical server rooms or enclosures.', 'assets/images/products/maintenance-2.jpg'],
      ['Wet System / Wet Riser Maintenance', 'Auditing dedicated water storage tanks, booster pumps, and pressurized pipe manifolds to ensure immediate water availability upon valve activation.', 'assets/images/products/maintenance-3.jpg'],
      ['Fire Alarm & Intercom Panel Testing', 'Regular signal and battery backup testing of alarm control units, emergency lighting, and voice communication lines.', 'assets/images/products/maintenance-4.jpg'],
    ],
    'cta_label' => 'Make an Appointment',
    'cta_link' => 'appointment.php?type=maintenance',
  ],
  'supply' => [
    'label' => 'Fire Equipment Supply & Sales',
    'intro' => 'Hardware, standalone units, emergency safety devices, and portable equipment supplied for building fire protection.',
    'img' => 'assets/images/services/supply.jpg',
    'items' => [
      ['Fire Alarm Systems', 'Control panels, smoke detectors, manual call points and sounder strobes that detect a fire early and alert everyone in the building.', 'assets/images/inventory/fire-alarm-panel.jpg'],
      ['Fire Extinguishers', 'Portable ABC dry powder and CO₂ extinguishers for fast containment of small fires, from offices and workshops to server rooms.', 'assets/images/inventory/abc-fire-extinguisher-9kg.jpg'],
      ['Hose Reel Systems', 'Cabinets, drums, hoses and nozzles for first-aid fire fighting that building occupants can deploy before the brigade arrives.', 'assets/images/inventory/hose-reel-drum.jpg'],
      ['Hydrant Systems', 'Pillar hydrants, landing valves, breeching inlets, cabinets, canvas hoses and nozzles for the building\'s main fire-fighting water supply.', 'assets/images/inventory/hydrant-pillar.jpg'],
      ['Sprinkler Systems', 'Glass-bulb sprinkler heads and rosettes that automatically discharge water over the fire area, with no need for manual action.', 'assets/images/inventory/sprinkler-head.jpg'],
      ['Suppression Systems', 'Clean-agent FM-200 cylinder sets and dry riser inlets that extinguish fires in server rooms and let the fire brigade charge the building\'s mains.', 'assets/images/inventory/fm200-cylinder-set.jpg'],
      ['Emergency Lighting & Signage', 'Battery-backed LED exit signs and directional lights that keep escape routes clearly marked during power outages.', 'assets/images/inventory/emergency-exit-sign.jpg'],
    ],
    'cta_label' => 'Shop Equipment',
    'cta_link' => 'sale.php',
  ],
];

$active_service = $_GET['service'] ?? 'installation';
if (!isset($categories[$active_service])) { $active_service = 'installation'; }

include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar">
  <div class="container">
    <h1>Our Products &amp; Services</h1>
    <div class="breadcrumb"><a href="<?= $logged_in ? 'home.php' : 'index.php' ?>">Home</a><span class="sep">/</span>Services</div>
  </div>
</div>

<section class="section">
  <div class="container" data-tabs>
    <div class="tabs">
      <?php foreach ($categories as $slug => $cat): ?>
        <button class="tab-btn <?= $slug === $active_service ? 'active' : '' ?>" data-tab-target="tab-<?= $slug ?>"><?= htmlspecialchars($cat['label']) ?></button>
      <?php endforeach; ?>
    </div>

    <?php foreach ($categories as $slug => $cat): ?>
      <div class="tab-panel <?= $slug === $active_service ? 'active' : '' ?>" id="tab-<?= $slug ?>">
        <div class="service-intro">
          <img src="<?= htmlspecialchars($cat['img']) ?>" alt="<?= htmlspecialchars($cat['label']) ?>">
          <div>
            <span class="eyebrow"><?= $slug === 'supply' ? 'Fire Equipment' : 'Fire Protection Systems' ?></span>
            <h2 style="font-size:26px;"><?= htmlspecialchars($cat['label']) ?></h2>
            <p class="section-sub"><em><?= htmlspecialchars($cat['intro']) ?></em></p>
          </div>
        </div>

        <div class="service-item-list">
          <?php foreach ($cat['items'] as $i => $item): ?>
            <div class="service-item">
              <div class="thumb">
                <img src="<?= htmlspecialchars($item[2]) ?>" alt="<?= htmlspecialchars($item[0]) ?>">
                <div class="num"><?= $i + 1 ?></div>
              </div>
              <div>
                <h4><?= htmlspecialchars($item[0]) ?></h4>
                <p><?= htmlspecialchars($item[1]) ?></p>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="tab-cta">
          <div>
            <h3><?= $slug === 'supply' ? 'Ready to order equipment?' : 'Ready to get started?' ?></h3>
            <p><?= $slug === 'supply' ? 'Browse our full catalogue and check out securely with Stripe.' : 'Book a site visit or inspection with our engineering team.' ?></p>
          </div>
          <a href="<?= htmlspecialchars($cat['cta_link']) ?>" class="btn btn-accent"><?= htmlspecialchars($cat['cta_label']) ?></a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/main.js"></script>
</body>
</html>