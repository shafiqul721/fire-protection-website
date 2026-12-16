<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/admin/includes/ensure-schema.php';
ensure_admin_schema($pdo);

$user = current_user();
$orderId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$orderId, $user['id']]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: home.php');
    exit;
}

$itemsStmt = $pdo->prepare(
    'SELECT oi.quantity, oi.price, p.name, p.image
     FROM order_items oi
     JOIN products p ON p.id = oi.product_id
     WHERE oi.order_id = ?'
);
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll();

$feedbackStmt = $pdo->prepare('SELECT * FROM order_feedback WHERE order_id = ? LIMIT 1');
$feedbackStmt->execute([$orderId]);
$feedback = $feedbackStmt->fetch();

$isNew = isset($_GET['new']);
$flashSuccess = flash_get('order_success');
$flashError = flash_get('order_error');

// Delivery status steps, in order.
$steps = ['processing' => 'Processing', 'shipped' => 'Shipped', 'out_for_delivery' => 'Out for Delivery', 'delivered' => 'Delivered'];
$stepKeys = array_keys($steps);
$currentStepIndex = array_search($order['delivery_status'], $stepKeys, true);
if ($currentStepIndex === false) $currentStepIndex = 0;

$isCancelled = in_array($order['status'], ['cancelled', 'refunded'], true);

// Business rule: a customer can only REQUEST cancellation (with a mandatory reason) while the order is
// paid and not yet delivered. An admin must approve it, and can only do so before delivery.
$cancelStatus = $order['cancel_status'] ?? 'none';
$cancelRequested = $cancelStatus === 'requested';
$cancelRejected = $cancelStatus === 'rejected';
$canCancel = $order['status'] === 'paid' && $order['delivery_status'] !== 'delivered' && $cancelStatus === 'none';
$cancelCategories = ['Ordered by mistake', 'Found a better price elsewhere', 'No longer needed', 'Ordered wrong item or quantity', 'Delivery taking too long', 'Payment or billing issue', 'Other (explain below)'];

$canLeaveFeedback = $order['status'] === 'paid' && $order['delivery_status'] === 'delivered' && !$feedback;

// Refund progress labels — shown alongside the order status once a cancellation has been approved.
$refundLabels = ['processing' => 'Refund Processing', 'completed' => 'Refund Completed'];
$hasRefund = !empty($order['refund_status']) && $order['refund_status'] !== 'none';

$nav_mode = 'full';
$page_title = 'Order #' . $order['id'];
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar no-print">
  <div class="container">
    <h1>Order #<?= $order['id'] ?></h1>
    <div class="breadcrumb"><a href="home.php">Home</a><span class="sep">/</span><a href="sale.php">Shop</a><span class="sep">/</span>Order #<?= $order['id'] ?></div>
  </div>
</div>

<section class="section" id="invoice-section">

  <div class="container" style="max-width:820px;">

    <?php if ($isNew): ?>
      <div class="alert alert-success no-print">🎉 Payment successful! Your order has been placed.</div>
    <?php endif; ?>
    <?php if ($flashSuccess): ?><div class="alert alert-success no-print"><?= htmlspecialchars($flashSuccess) ?></div><?php endif; ?>
    <?php if ($flashError): ?><div class="alert alert-error no-print"><?= htmlspecialchars($flashError) ?></div><?php endif; ?>

    <!-- Invoice header (shown on screen and print) -->
    <div class="invoice-head">
      <div>
        <h2 style="margin-bottom:2px;"><?= htmlspecialchars(SITE_NAME) ?></h2>
        <p class="section-sub" style="margin:0;"><?= htmlspecialchars(SITE_ADDRESS) ?><br>
          <?= htmlspecialchars(SITE_PHONE) ?> · <?= htmlspecialchars(SITE_EMAIL) ?></p>
      </div>
      <div class="invoice-meta">
        <div><strong>Invoice / Order #</strong><?= $order['id'] ?></div>
        <div><strong>Date</strong><?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></div>
        <div><strong>Billed To</strong><?= htmlspecialchars($user['name']) ?> (<?= htmlspecialchars($user['email']) ?>)</div>
        <div><strong>Status</strong>
          <span class="status-pill status-<?= htmlspecialchars($order['status']) ?>"><?= ucfirst($order['status']) ?></span>
          <?php if ($cancelRequested): ?>
            <span class="status-pill status-pending" style="margin-left:6px;">Cancellation Requested</span>
          <?php elseif ($cancelRejected): ?>
            <span class="status-pill status-failed" style="margin-left:6px;">Cancellation Declined</span>
          <?php endif; ?>
          <?php if ($hasRefund): ?>
            <span class="status-pill status-refund-<?= htmlspecialchars($order['refund_status']) ?>" style="margin-left:6px;">
              <?= htmlspecialchars($refundLabels[$order['refund_status']] ?? ucfirst($order['refund_status'])) ?>
            </span>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- 1. Delivery status tracker -->
    <div class="form-card no-print" style="margin-top:28px;">
      <h3 style="font-size:16px; margin-bottom:20px;">Delivery Status</h3>
      <?php if ($cancelRequested): ?>
        <div class="alert alert-success" style="background:#fff8ee; color:#8a5200; border-color:#f3d9a8;">
          <strong>Cancellation requested.</strong> Our team is reviewing your request. A refund is only issued if it is approved before the item is delivered.
          <?php if (!empty($order['cancel_reason'])): ?><br><em>Your reason: <?= htmlspecialchars($order['cancel_reason']) ?></em><?php endif; ?>
        </div>
      <?php elseif ($cancelRejected): ?>
        <div class="alert alert-error">
          <strong>Your cancellation request was declined.</strong> Your order will continue as normal.
          <?php if (!empty($order['cancel_reject_reason'])): ?><br>Reason from our team: <?= htmlspecialchars($order['cancel_reject_reason']) ?><?php endif; ?>
        </div>
      <?php endif; ?>
      <?php if ($isCancelled): ?>
        <p class="section-sub" style="margin:0;">
          This order was <?= htmlspecialchars($order['status']) ?><?= $order['cancel_reason'] ? ' — "' . htmlspecialchars($order['cancel_reason']) . '"' : '' ?>. Delivery tracking no longer applies.
          <?php if ($order['refund_status'] === 'processing'): ?>
            Your refund of RM <?= number_format($order['total'], 2) ?> is currently being processed and should reach your original payment method within 5–10 business days.
          <?php elseif ($order['refund_status'] === 'completed'): ?>
            Your refund of RM <?= number_format($order['total'], 2) ?> has been completed.
          <?php endif; ?>
        </p>
      <?php else: ?>
        <div class="status-tracker">
          <?php foreach ($steps as $key => $label): $i = array_search($key, $stepKeys, true); ?>
            <div class="status-step <?= $i < $currentStepIndex ? 'done' : ($i === $currentStepIndex ? 'current' : '') ?>">
              <div class="status-dot"><?= $i < $currentStepIndex ? '✓' : ($i + 1) ?></div>
              <div class="status-label"><?= htmlspecialchars($label) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Order items -->
    <div class="form-card" style="margin-top:20px;">
      <h3 style="font-size:16px; margin-bottom:16px;">Items</h3>
      <table class="invoice-table">
        <thead>
          <tr><th>Item</th><th>Qty</th><th>Price</th><th>Line Total</th></tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <td>
                <div class="invoice-item">
                  <?php $__img = trim((string) ($item['image'] ?? '')); if ($__img !== ''): ?><img class="no-print" src="<?= htmlspecialchars(strpos($__img, '/') !== false ? $__img : 'assets/images/products/' . $__img) ?>" alt="<?= htmlspecialchars($item['name']) ?>"><?php endif; ?>
                  <span><?= htmlspecialchars($item['name']) ?></span>
                </div>
              </td>
              <td><?= (int)$item['quantity'] ?></td>
              <td>RM <?= number_format($item['price'], 2) ?></td>
              <td>RM <?= number_format($item['price'] * $item['quantity'], 2) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div class="cart-totals" style="margin-top:16px;">
        <div><span>Subtotal</span><span>RM <?= number_format($order['subtotal'], 2) ?></span></div>
        <div><span>Delivery Fee</span><span>RM <?= number_format($order['delivery_fee'], 2) ?></span></div>
        <div><span>Service Tax (SST)</span><span>RM <?= number_format($order['tax'], 2) ?></span></div>
        <div class="grand"><span>Total</span><span>RM <?= number_format($order['total'], 2) ?></span></div>
      </div>
    </div>

    <!-- 2 & 3. Actions: request cancellation / print invoice -->
    <div class="order-actions no-print">
      <button type="button" class="btn btn-outline" onclick="window.print()">🖨️ Print Invoice</button>
      <?php if ($canCancel): ?>
        <button type="button" class="btn btn-outline" id="cancelOrderBtn" style="border-color:var(--color-red); color:var(--color-red);">✕ Request Cancellation</button>
      <?php endif; ?>
      <a href="sale.php" class="btn btn-primary">Continue Shopping</a>
    </div>

    <!-- Cancellation request form (hidden until "Request Cancellation" is clicked) -->
    <?php if ($canCancel): ?>
      <div class="form-card no-print" id="cancelForm" style="display:none; margin-top:16px;">
        <h3 style="font-size:16px; margin-bottom:6px;">Request to cancel this order</h3>
        <p class="section-sub" style="margin-bottom:16px;">Cancellations are reviewed by our team. A reason is required, and a request can only be approved while the item has not been delivered. If approved, RM <?= number_format($order['total'], 2) ?> is refunded to your original payment method via Stripe (5–10 business days). You can only submit one request per order.</p>
        <form method="POST" action="order-cancel.php" id="cancelRequestForm">
          <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
          <div class="field">
            <label>Reason for cancellation <span style="color:var(--color-red);">*</span></label>
            <select name="reason_category" id="reasonCategory" required>
              <option value="">— Select a reason —</option>
              <?php foreach ($cancelCategories as $c): ?><option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label>Please explain <span style="color:var(--color-red);">*</span> <span style="font-weight:400; color:var(--color-text-muted);">(15–200 characters)</span></label>
            <textarea name="reason_details" id="reasonDetails" rows="3" minlength="15" maxlength="200" required placeholder="e.g. I accidentally ordered 10 units instead of 1."></textarea>
            <div class="form-note" id="reasonCount">0 / 200</div>
          </div>
          <div style="display:flex; gap:12px;">
            <button type="submit" class="btn btn-primary" style="background:var(--color-red);">Submit Cancellation Request</button>
            <button type="button" class="btn btn-outline" id="cancelFormClose">Never mind</button>
          </div>
        </form>
      </div>
    <?php endif; ?>

    <!-- 4. Customer feedback -->
    <?php if ($canLeaveFeedback): ?>
      <div class="form-card no-print" style="margin-top:20px;">
        <h3 style="font-size:16px; margin-bottom:6px;">How was your order?</h3>
        <p class="section-sub" style="margin-bottom:16px;">Your order has been delivered — let us know how we did.</p>
        <form method="POST" action="order-feedback.php">
          <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
          <div class="star-rating" id="starRating">
            <?php for ($i = 5; $i >= 1; $i--): ?>
              <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>" <?= $i === 5 ? 'required' : '' ?>>
              <label for="star<?= $i ?>" title="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>">★</label>
            <?php endfor; ?>
          </div>
          <div class="field" style="margin-top:14px;">
            <label>Comments <span style="font-weight:400; color:var(--color-text-muted);">(optional)</span></label>
            <textarea name="comment" rows="3" placeholder="Tell us about your experience..."></textarea>
          </div>
          <button type="submit" class="btn btn-primary">Submit Feedback</button>
        </form>
      </div>
    <?php elseif ($feedback): ?>
      <div class="form-card no-print" style="margin-top:20px;">
        <h3 style="font-size:16px; margin-bottom:10px;">Your Feedback</h3>
        <div class="star-rating-display">
          <?php for ($i = 1; $i <= 5; $i++): ?><span class="<?= $i <= $feedback['rating'] ? 'filled' : '' ?>">★</span><?php endfor; ?>
        </div>
        <?php if ($feedback['comment']): ?><p style="margin-top:10px;"><?= nl2br(htmlspecialchars($feedback['comment'])) ?></p><?php endif; ?>
        <p class="form-note">Submitted <?= date('d M Y', strtotime($feedback['created_at'])) ?> — thank you!</p>
      </div>
    <?php endif; ?>

  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/main.js"></script>
<script>
  const cancelBtn = document.getElementById('cancelOrderBtn');
  const cancelForm = document.getElementById('cancelForm');
  const cancelClose = document.getElementById('cancelFormClose');
  cancelBtn?.addEventListener('click', () => { cancelForm.style.display = 'block'; cancelForm.scrollIntoView({ behavior: 'smooth', block: 'center' }); });
  cancelClose?.addEventListener('click', () => { cancelForm.style.display = 'none'; });

  const reasonDetails = document.getElementById('reasonDetails');
  const reasonCount = document.getElementById('reasonCount');
  reasonDetails?.addEventListener('input', () => { reasonCount.textContent = reasonDetails.value.length + ' / 200'; });
  document.getElementById('cancelRequestForm')?.addEventListener('submit', (e) => {
    const words = reasonDetails.value.trim().split(/\s+/).filter(Boolean).length;
    if (reasonDetails.value.trim().length < 15 || words < 3) {
      e.preventDefault();
      alert('Please explain your reason in at least 15 characters (a short sentence).');
      reasonDetails.focus();
    }
  });
</script>
</body>
</html>