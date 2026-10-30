<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$type = $_GET['type'] ?? 'installation';
$type_labels = [
  'installation' => 'Project Engineering & Installation',
  'maintenance' => 'Maintenance & Inspection Service',
];
if (!isset($type_labels[$type])) { $type = 'installation'; }

$errors = [];
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $service = $_POST['service'] ?? '';
    $company = trim($_POST['company'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $comments = trim($_POST['comments'] ?? '');

    if ($name === '') $errors[] = 'Name is required.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if ($phone === '') $errors[] = 'Phone number is required.';
    if (!in_array($service, $type_labels, true)) $errors[] = 'Please select a service.';

    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO appointments (user_id, name, email, phone, service_type, company_name, address, comments) VALUES (?,?,?,?,?,?,?,?)');
        $stmt->execute([$user['id'], $name, $email, $phone, $service, $company, $address, $comments]);
        header('Location: success.php?type=appointment');
        exit;
    }
}

$nav_mode = 'full';
$active_page = 'services';
$page_title = 'Make an Appointment';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar">
  <div class="container">
    <h1>Make Booking / Appointment</h1>
    <div class="breadcrumb"><a href="home.php">Home</a><span class="sep">/</span><a href="product.php">Service</a><span class="sep">/</span><?= htmlspecialchars($type_labels[$type]) ?></div>
  </div>
</div>

<section class="section">
  <div class="container grid-2-uneven">
    <div class="form-card">
      <?php if ($errors): ?>
        <div class="alert alert-error"><?php foreach ($errors as $e) echo htmlspecialchars($e) . '<br>'; ?></div>
      <?php endif; ?>
      <form method="POST" action="appointment.php?type=<?= htmlspecialchars($type) ?>">
        <div class="field">
          <label>Text / Description / Instruction</label>
          <p class="section-sub" style="margin:0;">Fill in your details below and our team will confirm your preferred schedule within 2–5 working days.</p>
        </div>
        <div class="field-row">
          <div class="field"><label>Name</label><input type="text" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? $user['name']) ?>"></div>
          <div class="field"><label>Email</label><input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? $user['email']) ?>"></div>
        </div>
        <div class="field"><label>Phone Number</label><input type="tel" name="phone" required value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"></div>
        <div class="field">
          <label>Select Services</label>
          <select name="service" required>
            <?php foreach ($type_labels as $key => $label): ?>
              <option value="<?= htmlspecialchars($label) ?>" <?= $type === $key ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label>Company Name</label><input type="text" name="company" value="<?= htmlspecialchars($_POST['company'] ?? '') ?>"></div>
        <div class="field"><label>Address</label><textarea name="address" rows="2"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea></div>
        <div class="field"><label>Comment / Additional Info</label><textarea name="comments" rows="4"><?= htmlspecialchars($_POST['comments'] ?? '') ?></textarea></div>
        <button type="submit" class="btn btn-primary btn-block">Make Appointment</button>
      </form>
    </div>
    <div>
      <div style="height:260px; margin-bottom:20px; border-radius:var(--radius-sm); overflow:hidden;">
        <img src="assets/images/<?= $type === 'maintenance' ? 'maintenance.jpg' : 'installation.jpg' ?>" alt="<?= htmlspecialchars($type_labels[$type]) ?>" style="width:100%; height:100%; object-fit:cover; display:block;">
      </div>
      <div class="footer-map" style="height:220px;">
        <iframe src="<?= htmlspecialchars(MAP_EMBED_URL) ?>" width="100%" height="100%" style="border:0;" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade" title="Location map"></iframe>
      </div>
      <p class="section-sub"><?= htmlspecialchars(SITE_ADDRESS) ?></p>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/main.js"></script>
</body>
</html>