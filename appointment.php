<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/my-address.php';
require_login();

$type = $_GET['type'] ?? 'installation';
$type_labels = [
  'installation' => 'Project Engineering & Installation',
  'maintenance' => 'Maintenance & Inspection Service',
];
if (!isset($type_labels[$type])) { $type = 'installation'; }

$errors = [];      // summary messages shown in the red box
$field_errors = []; // per-field messages shown under each input
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $service = $_POST['service'] ?? '';
    $company = trim($_POST['company'] ?? '');
    $comments = trim($_POST['comments'] ?? '');

    // ---- Address (separate fields) ----
    $addr_line1    = trim($_POST['addr_line1'] ?? '');
    $addr_line2    = trim($_POST['addr_line2'] ?? '');
    $addr_postcode = trim($_POST['addr_postcode'] ?? '');
    $addr_city     = trim($_POST['addr_city'] ?? '');
    $addr_state    = trim($_POST['addr_state'] ?? '');

    if ($msg = name_error($name, 'name')) $errors[] = $msg;
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if ($phone === '') $errors[] = 'Phone number is required.';
    if (!in_array($service, $type_labels, true)) $errors[] = 'Please select a service.';

    $text_ok = '/^[A-Za-z0-9\s,.\/\-\'#&()@:]+$/';

    // Street address
    if ($addr_line1 === '') {
        $field_errors['addr_line1'] = 'Street address is required.';
    } elseif (mb_strlen($addr_line1) < 5 || mb_strlen($addr_line1) > 120 || !preg_match('/[A-Za-z]/', $addr_line1)) {
        $field_errors['addr_line1'] = 'Enter a valid street address (5–120 characters), e.g. No. 16B, Jalan USJ 10/1B.';
    } elseif (!preg_match($text_ok, $addr_line1)) {
        $field_errors['addr_line1'] = 'Street address contains invalid characters.';
    }

    // Unit / building (optional)
    if ($addr_line2 !== '') {
        if (mb_strlen($addr_line2) > 100) {
            $field_errors['addr_line2'] = 'Keep this under 100 characters.';
        } elseif (!preg_match($text_ok, $addr_line2)) {
            $field_errors['addr_line2'] = 'This field contains invalid characters.';
        }
    }

    // State
    if ($addr_state === '' ) {
        $field_errors['addr_state'] = 'Please select a state.';
    } elseif (!in_array($addr_state, my_states(), true)) {
        $field_errors['addr_state'] = 'Please select a valid state.';
    }

    // Postcode (must be 5 digits, a real Malaysian postcode, and match the chosen state)
    if ($addr_postcode === '') {
        $field_errors['addr_postcode'] = 'Postcode is required.';
    } elseif (!preg_match('/^\d{5}$/', $addr_postcode)) {
        $field_errors['addr_postcode'] = 'Postcode must be exactly 5 digits.';
    } else {
        $expected_state = my_state_from_postcode($addr_postcode);
        if ($expected_state === null) {
            $field_errors['addr_postcode'] = 'This postcode does not exist in Malaysia.';
        } elseif (!isset($field_errors['addr_state']) && $expected_state !== $addr_state) {
            $field_errors['addr_postcode'] = "Postcode $addr_postcode belongs to $expected_state, not $addr_state.";
        }
    }

    // City
    if ($addr_city === '') {
        $field_errors['addr_city'] = 'City is required.';
    } elseif (!preg_match('/^[A-Za-z][A-Za-z\s.\'\-()]{1,59}$/', $addr_city)) {
        $field_errors['addr_city'] = 'Enter a valid city name (letters only).';
    }

    if ($field_errors) $errors[] = 'Please correct the highlighted address fields.';

    if (empty($errors)) {
        // Stored in the existing single "address" column, so nothing else in the system needs to change.
        $address_parts = [$addr_line1];
        if ($addr_line2 !== '') $address_parts[] = $addr_line2;
        $address_parts[] = $addr_postcode . ' ' . $addr_city;
        $address_parts[] = $addr_state;
        $address_parts[] = 'Malaysia';
        $address = implode(', ', $address_parts);

        $stmt = $pdo->prepare('INSERT INTO appointments (user_id, name, email, phone, service_type, company_name, address, comments) VALUES (?,?,?,?,?,?,?,?)');
        $stmt->execute([$user['id'], $name, $email, $phone, $service, $company, $address, $comments]);
        header('Location: success.php?type=appointment');
        exit;
    }
}

// Helpers for re-filling the form after a failed submit
function old(string $key, string $default = ''): string {
    return htmlspecialchars($_POST[$key] ?? $default);
}
function field_error(array $field_errors, string $key): string {
    return isset($field_errors[$key])
        ? '<div class="field-error-msg">' . htmlspecialchars($field_errors[$key]) . '</div>'
        : '';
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
      <form method="POST" id="appointmentForm" novalidate action="appointment.php?type=<?= htmlspecialchars($type) ?>">
        <div class="field">
          <label>Text / Description / Instruction</label>
          <p class="section-sub" style="margin:0;">Fill in your details below and our team will confirm your preferred schedule within 2–5 working days.</p>
        </div>
        <div class="field-row">
          <div class="field"><label for="name">Name</label><input type="text" id="name" name="name" maxlength="60" data-name-field required value="<?= old('name', $user['name']) ?>"></div>
          <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" required value="<?= old('email', $user['email']) ?>"></div>
        </div>
        <div class="field"><label for="phone">Phone Number</label><input type="tel" id="phone" name="phone" required value="<?= old('phone') ?>"></div>
        <div class="field">
          <label for="service">Select Services</label>
          <select id="service" name="service" required>
            <?php foreach ($type_labels as $key => $label): ?>
              <option value="<?= htmlspecialchars($label) ?>" <?= $type === $key ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label for="company">Company Name</label><input type="text" id="company" name="company" value="<?= old('company') ?>"></div>

        <!-- ================= Service Address (separate fields) ================= -->
        <div class="address-section">
          <h3 class="address-heading">Service Address</h3>
          <p class="form-note" style="margin:0 0 16px;">Where should our team visit? Enter your postcode and we'll fill in the city and state for you.</p>

          <div class="field">
            <label for="addr_line1">Street Address <span class="req">*</span></label>
            <input type="text" id="addr_line1" name="addr_line1" maxlength="120" required autocomplete="address-line1"
                   placeholder="e.g. No. 16B, Jalan USJ 10/1B" value="<?= old('addr_line1') ?>"<?= isset($field_errors['addr_line1']) ? ' class="has-error"' : '' ?>>
            <?= field_error($field_errors, 'addr_line1') ?>
          </div>

          <div class="field">
            <label for="addr_line2">Unit / Building / Area <span class="opt">(optional)</span></label>
            <input type="text" id="addr_line2" name="addr_line2" maxlength="100" autocomplete="address-line2"
                   placeholder="e.g. Taipan Business Centre, Level 2" value="<?= old('addr_line2') ?>"<?= isset($field_errors['addr_line2']) ? ' class="has-error"' : '' ?>>
            <?= field_error($field_errors, 'addr_line2') ?>
          </div>

          <div class="field-row">
            <div class="field">
              <label for="addr_postcode">Postcode <span class="req">*</span></label>
              <input type="text" id="addr_postcode" name="addr_postcode" maxlength="5" inputmode="numeric" required
                     autocomplete="postal-code" list="postcodeList" placeholder="e.g. 47620" value="<?= old('addr_postcode') ?>"<?= isset($field_errors['addr_postcode']) ? ' class="has-error"' : '' ?>>
              <datalist id="postcodeList"></datalist>
              <?= field_error($field_errors, 'addr_postcode') ?>
              <div class="field-hint" id="postcodeHint"></div>
            </div>
            <div class="field">
              <label for="addr_city">City <span class="req">*</span></label>
              <input type="text" id="addr_city" name="addr_city" maxlength="60" required autocomplete="address-level2"
                     list="cityList" placeholder="e.g. Subang Jaya" value="<?= old('addr_city') ?>"<?= isset($field_errors['addr_city']) ? ' class="has-error"' : '' ?>>
              <datalist id="cityList"></datalist>
              <?= field_error($field_errors, 'addr_city') ?>
            </div>
          </div>

          <div class="field-row">
            <div class="field">
              <label for="addr_state">State <span class="req">*</span></label>
              <select id="addr_state" name="addr_state" required autocomplete="address-level1"<?= isset($field_errors['addr_state']) ? ' class="has-error"' : '' ?>>
                <option value="">Select state</option>
                <?php foreach (my_states() as $st): ?>
                  <option value="<?= htmlspecialchars($st) ?>" <?= (($_POST['addr_state'] ?? '') === $st) ? 'selected' : '' ?>><?= htmlspecialchars($st) ?></option>
                <?php endforeach; ?>
              </select>
              <?= field_error($field_errors, 'addr_state') ?>
            </div>
            <div class="field">
              <label for="addr_country">Country</label>
              <input type="text" id="addr_country" value="Malaysia" readonly tabindex="-1">
            </div>
          </div>
        </div>
        <!-- ===================================================================== -->

        <div class="field"><label for="comments">Comment / Additional Info</label><textarea id="comments" name="comments" rows="4"><?= old('comments') ?></textarea></div>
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
<script>window.MY_ADDRESS = <?= json_encode(my_address_data(), JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="assets/js/main.js"></script>
<script src="assets/js/appointment-address.js"></script>
</body>
</html>