<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/config/app.php';

$user = current_user();

$stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll();

// Small helpers to keep the table markup clean below.
$statusLabels = ['pending' => 'Pending', 'paid' => 'Paid', 'failed' => 'Failed', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded'];
$refundLabels = ['processing' => 'Refund Processing', 'completed' => 'Refund Completed'];

$nav_mode = 'full';
$active_page = 'orders';
$page_title = 'My Orders';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar">
  <div class="container">
    <h1>My Orders</h1>
    <div class="breadcrumb"><a href="home.php">Home</a><span class="sep">/</span>My Orders</div>
  </div>
</div>

<section class="section">
  <div class="container" style="max-width:960px;">

    <?php if (empty($orders)): ?>
      <div class="form-card" style="text-align:center; padding:60px 40px;">
        <h3 style="margin-bottom:8px;">No orders yet</h3>
        <p class="section-sub" style="margin:0 auto 20px;">You haven't placed any orders. Once you do, they'll show up here.</p>
        <a href="sale.php" class="btn btn-primary">Shop Equipment</a>
      </div>
    <?php else: ?>
      <div class="order-history-list">
        <?php foreach ($orders as $order): ?>
          <a href="order.php?id=<?= $order['id'] ?>" class="order-history-item">
            <div class="order-history-main">
              <div class="order-history-id">Order #<?= $order['id'] ?></div>
              <div class="order-history-date"><?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></div>
            </div>
            <div class="order-history-status">
              <span class="status-pill status-<?= htmlspecialchars($order['status']) ?>"><?= $statusLabels[$order['status']] ?? ucfirst($order['status']) ?></span>
              <?php if (($order['cancel_status'] ?? 'none') === 'requested'): ?>
                <span class="status-pill status-pending">Cancellation Requested</span>
              <?php endif; ?>
              <?php if (!empty($order['refund_status']) && $order['refund_status'] !== 'none'): ?>
                <span class="status-pill status-refund-<?= htmlspecialchars($order['refund_status']) ?>">
                  <?= $refundLabels[$order['refund_status']] ?? ucfirst($order['refund_status']) ?>
                </span>
              <?php endif; ?>
            </div>
            <div class="order-history-total">RM <?= number_format($order['total'], 2) ?></div>
            <div class="order-history-arrow">›</div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/main.js"></script>
</body>
</html>