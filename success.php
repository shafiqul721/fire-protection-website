<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$type = $_GET['type'] ?? 'appointment';

$messages = [
  'appointment' => [
    'title' => 'Appointment Requested',
    'text' => 'You have successfully made an appointment. An email will be sent to you regarding the meeting schedule.',
    'cta_label' => 'Back to Home',
    'cta_link' => 'home.php',
  ],
  'job' => [
    'title' => 'Application Submitted',
    'text' => 'Your application has been submitted successfully. Please give us 2–5 working days to get back to you — an email will be sent to you for an interview.',
    'cta_label' => 'Back to Home',
    'cta_link' => 'home.php',
  ],
  'order' => [
    'title' => 'Payment Successful',
    'text' => 'Your order has been placed and paid successfully. A confirmation email with your receipt will be sent shortly.',
    'cta_label' => 'Continue Shopping',
    'cta_link' => 'sale.php',
  ],
];
$msg = $messages[$type] ?? $messages['appointment'];

$nav_mode = 'full';
$page_title = $msg['title'];
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>

<section class="section" style="min-height:60vh; display:flex; align-items:center;">
  <div class="container text-center" style="max-width:520px;">
    <div style="width:76px; height:76px; border-radius:50%; background:#eaf7ee; color:#1c7a3c; font-size:34px; display:flex; align-items:center; justify-content:center; margin:0 auto 24px;">✓</div>
    <h1 class="section-title"><?= htmlspecialchars($msg['title']) ?></h1>
    <p class="section-sub text-center"><?= htmlspecialchars($msg['text']) ?></p>
    <a href="<?= htmlspecialchars($msg['cta_link']) ?>" class="btn btn-primary" style="margin-top:10px;"><?= htmlspecialchars($msg['cta_label']) ?></a>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/main.js"></script>
</body>
</html>
