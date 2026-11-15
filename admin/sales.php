<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_once __DIR__ . '/includes/ensure-schema.php';
require_admin_login();
ensure_admin_schema($pdo);

// ---- Sync payments with Stripe (button posts back to this page) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['sync_payments'] ?? '') === '1') {
    require_once __DIR__ . '/../config/stripe.php'; // admin -> project root -> config

    if (!defined('STRIPE_SECRET_KEY') || STRIPE_SECRET_KEY === '') {
        admin_flash_set('error', 'Stripe secret key not found in config/stripe.php, so payments could not be checked.');
        header('Location: sales.php');
        exit;
    }

    $pending = $pdo->query("SELECT id, stripe_session_id FROM orders
        WHERE status = 'pending' AND stripe_session_id IS NOT NULL AND stripe_session_id != ''
        ORDER BY created_at DESC LIMIT 30")->fetchAll();

    $paid = 0; $expired = 0; $stillWaiting = 0; $errors = 0; $lastError = '';

    foreach ($pending as $o) {
        $ch = curl_init('https://api.stripe.com/v1/checkout/sessions/' . urlencode($o['stripe_session_id']));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . STRIPE_SECRET_KEY],
        ]);
        $resp = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($resp === false) { $lastError = curl_error($ch); }
        $session = json_decode((string) $resp, true);

        if ($resp === false || $http !== 200 || !is_array($session)) { $errors++; continue; }
        if (($session['payment_status'] ?? '') === 'paid') {
            $pdo->prepare("UPDATE orders SET status = 'paid' WHERE id = ?")->execute([$o['id']]);
            $paid++;
        } elseif (($session['status'] ?? '') === 'expired') {
            $pdo->prepare("UPDATE orders SET status = 'failed' WHERE id = ?")->execute([$o['id']]);
            $expired++;
        } else {
            $stillWaiting++;
        }
    }

    if ($errors && !$paid && !$expired && !$stillWaiting) {
        admin_flash_set('error', 'Could not reach Stripe' . ($lastError ? ': ' . $lastError : '.') . ' Check your internet connection and the secret key in config/stripe.php.');
    } else {
        admin_flash_set('success', sprintf(
            'Checked %d pending order(s) with Stripe: %d marked paid, %d expired, %d still waiting for payment%s.',
            count($pending), $paid, $expired, $stillWaiting, $errors ? ", $errors could not be checked" : ''
        ));
    }
    header('Location: sales.php');
    exit;
}

// ---- Delete an order (admins only; the row's Delete button posts back to this page) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {
    if (current_admin()['role'] !== 'admin') {
        admin_flash_set('error', 'Only admins can delete orders.');
    } else {
        $delId = (int) $_POST['delete_order'];
        $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$delId]); // order_items cascade automatically
        admin_flash_set('success', 'Order #ORD-' . str_pad($delId, 4, '0', STR_PAD_LEFT) . ' deleted.');
    }
    header('Location: sales.php');
    exit;
}

// ---- CSV export (the Export Sales Report button links to sales.php?export=1) ----
if (($_GET['export'] ?? '') === '1') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="kaiser-sales-report-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows symbols correctly
    fputcsv($out, ['Order ID', 'Date', 'Customer', 'Items', 'Subtotal (RM)', 'Delivery fee (RM)', 'Tax (RM)', 'Total (RM)', 'Payment', 'Fulfilment', 'Delivery', 'Rejection Reason']);
    $exportRows = $pdo->query("
      SELECT o.*, u.name AS customer_name,
        (SELECT GROUP_CONCAT(CONCAT(oi.quantity,'x ',p.name) SEPARATOR ', ') FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = o.id) AS items_summary
      FROM orders o JOIN users u ON u.id = o.user_id
      ORDER BY o.created_at DESC
    ")->fetchAll();
    foreach ($exportRows as $o) {
        fputcsv($out, [
            sprintf('#ORD-%04d', $o['id']), date('Y-m-d H:i', strtotime($o['created_at'])), $o['customer_name'], $o['items_summary'],
            number_format((float) $o['subtotal'], 2, '.', ''), number_format((float) $o['delivery_fee'], 2, '.', ''),
            number_format((float) $o['tax'], 2, '.', ''), number_format((float) $o['total'], 2, '.', ''),
            ucfirst($o['status']), ucfirst($o['fulfillment_status'] ?? ''), ucfirst(str_replace('_', ' ', $o['delivery_status'] ?? '')), $o['rejection_reason'] ?? '',
        ]);
    }
    fclose($out);
    exit;
}

$active_page = 'sales';
$page_title = 'Sales & Order';
$successMsg = admin_flash_get('success');
$errorMsg = admin_flash_get('error');

$monthRevenue = (float) $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status='paid' AND fulfillment_status <> 'rejected' AND MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())")->fetchColumn();
$pendingCount = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE fulfillment_status='pending' AND status='paid'")->fetchColumn();
$approvedTodayCount = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE fulfillment_status='approved' AND DATE(created_at)=CURDATE()")->fetchColumn();
$avgOrderValue = (float) $pdo->query("SELECT COALESCE(AVG(total),0) FROM orders WHERE status='paid' AND fulfillment_status <> 'rejected'")->fetchColumn();

// ---- Revenue chart: 6 months ending at ?chart_end=YYYY-MM (default = this month), with each month's paid orders ----
$thisMonth = date('Y-m');
$chartEnd = (isset($_GET['chart_end']) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_GET['chart_end'])) ? $_GET['chart_end'] : $thisMonth;
if ($chartEnd > $thisMonth) { $chartEnd = $thisMonth; }
$endTs = strtotime($chartEnd . '-01');
$monthData = [];
for ($k = 5; $k >= 0; $k--) {
    $ts = strtotime("-$k months", $endTs);
    $monthData[date('Y-m', $ts)] = ['label' => date('F Y', $ts), 'short' => date('M', $ts), 'total' => 0.0, 'count' => 0, 'orders' => []];
}
$rangeStart = array_key_first($monthData) . '-01';
$rangeEnd = date('Y-m-d', strtotime('+1 month', $endTs));
$mstmt = $pdo->prepare("SELECT o.id, o.total, o.created_at, u.name FROM orders o JOIN users u ON u.id = o.user_id
    WHERE o.status = 'paid' AND o.fulfillment_status <> 'rejected' AND o.created_at >= ? AND o.created_at < ? ORDER BY o.created_at DESC");
$mstmt->execute([$rangeStart, $rangeEnd]);
foreach ($mstmt as $r) {
    $ym = date('Y-m', strtotime($r['created_at']));
    if (!isset($monthData[$ym])) { continue; }
    $monthData[$ym]['total'] += (float) $r['total'];
    $monthData[$ym]['count']++;
    $monthData[$ym]['orders'][] = ['id' => sprintf('#ORD-%04d', $r['id']), 'customer' => $r['name'], 'total' => (float) $r['total'], 'date' => date('M j, g:i A', strtotime($r['created_at']))];
}
$maxRevenue = max(array_merge(array_column($monthData, 'total'), [1]));
$prevEnd = date('Y-m', strtotime('-6 months', $endTs));
$nextEnd = min($thisMonth, date('Y-m', strtotime('+6 months', $endTs)));
$canGoNext = $chartEnd < $thisMonth;
$monthLabels = array_column($monthData, 'label');

$isAdmin = current_admin()['role'] === 'admin';

$topProducts = $pdo->query("
  SELECT p.name, SUM(oi.quantity) AS qty
  FROM order_items oi JOIN products p ON p.id = oi.product_id
  JOIN orders o ON o.id = oi.order_id AND o.status = 'paid' AND o.fulfillment_status <> 'rejected'
  GROUP BY p.id ORDER BY qty DESC LIMIT 5
")->fetchAll();

$orders = $pdo->query("
  SELECT o.*, u.name AS customer_name,
    (SELECT GROUP_CONCAT(CONCAT(oi.quantity,'x ',p.name) SEPARATOR ', ') FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id = o.id) AS items_summary
  FROM orders o JOIN users u ON u.id = o.user_id
  ORDER BY o.created_at DESC LIMIT 30
")->fetchAll();
$countAll = count($orders);
$countPending = count(array_filter($orders, fn($o) => $o['fulfillment_status'] === 'pending'));
$countApproved = count(array_filter($orders, fn($o) => in_array($o['fulfillment_status'], ['approved', 'dispatched'], true)));
$countRejected = count(array_filter($orders, fn($o) => $o['fulfillment_status'] === 'rejected'));
$countCancelReq = count(array_filter($orders, fn($o) => ($o['cancel_status'] ?? 'none') === 'requested'));

include __DIR__ . '/includes/admin-head.php';
include __DIR__ . '/includes/admin-shell-open.php';
?>

<div class="admin-page-header">
  <h2>Product Sales &amp; Order Management</h2>
  <div class="actions">
    <form method="POST" action="sales.php" style="display:inline;">
      <input type="hidden" name="sync_payments" value="1">
      <button type="submit" class="abtn">Sync payments with Stripe</button>
    </form>
    <a href="sales.php?export=1" class="abtn"><?= admin_icon('download', 15) ?> Export Sales Report</a>
  </div>
</div>

<?php if ($successMsg): ?><div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div><?php endif; ?>
<?php if ($errorMsg): ?><div class="alert alert-error"><?= htmlspecialchars($errorMsg) ?></div><?php endif; ?>

<div class="stat-row">
  <div class="stat-card"><h3>Monthly Revenue</h3><div class="big">RM <?= number_format($monthRevenue, 2) ?></div></div>
  <div class="stat-card"><h3>Pending Orders</h3><div class="big"><?= $pendingCount ?> Orders</div></div>
  <div class="stat-card"><h3>Approved Today</h3><div class="big"><?= $approvedTodayCount ?> Orders</div></div>
  <div class="stat-card"><h3>Avg. Order Value</h3><div class="big">RM <?= number_format($avgOrderValue, 2) ?></div></div>
</div>

<div class="panel-row">
  <div class="panel">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; margin-bottom:6px;">
      <h3 style="margin:0;">Revenue Trends</h3>
      <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
        <a class="abtn abtn-sm" href="sales.php?chart_end=<?= $prevEnd ?>">&larr; Earlier</a>
        <span style="font-size:12.5px; color:var(--color-text-muted);"><?= htmlspecialchars(reset($monthLabels)) ?> – <?= htmlspecialchars(end($monthLabels)) ?></span>
        <?php if ($canGoNext): ?>
          <a class="abtn abtn-sm" href="sales.php?chart_end=<?= $nextEnd ?>">Later &rarr;</a>
          <a class="abtn abtn-sm" href="sales.php">Today</a>
        <?php endif; ?>
      </div>
    </div>
    <div class="bar-chart rev-chart">
      <?php foreach ($monthData as $ym => $m): $h = max(6, round(($m['total'] / $maxRevenue) * 110)); ?>
        <div class="bar-wrap rev-bar<?= $ym === $chartEnd ? ' selected' : '' ?>" data-ym="<?= $ym ?>" tabindex="0" role="button" aria-label="<?= htmlspecialchars($m['label']) ?> sales">
          <div class="bar-tip"><strong><?= htmlspecialchars($m['label']) ?></strong><br>RM <?= number_format($m['total'], 2) ?><br><?= $m['count'] ?> paid order<?= $m['count'] == 1 ? '' : 's' ?></div>
          <div class="bar-val"><?= $m['total'] > 0 ? 'RM ' . number_format($m['total'], 0) : '' ?></div>
          <div class="bar" style="height:<?= $h ?>px;"></div>
          <div class="bar-label"><?= $m['short'] ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="form-note" style="margin:12px 0 0;">Hover a bar for the total. Click a bar to see that month's paid orders. Use Earlier / Later to move through the months.</p>
    <div id="month-detail" style="margin-top:14px;"></div>
  </div>
  <div class="panel">
    <h3>Top Selling Equipment</h3>
    <table>
      <?php if (empty($topProducts)): ?>
        <tr><td class="form-note">No paid orders yet.</td></tr>
      <?php else: $i = 1; foreach ($topProducts as $tp): ?>
        <tr><td><?= $i++ ?>. <?= htmlspecialchars($tp['name']) ?></td><td class="num"><?= (int)$tp['qty'] ?> sold</td></tr>
      <?php endforeach; endif; ?>
    </table>
  </div>
</div>

<div class="panel">
  <h3>Orders Queue</h3>
  <div class="toolbar" data-filter-group data-filter-target="#orders-table tbody tr">
    <span class="filter-chip active" data-filter-value="all">ALL (<?= $countAll ?>)</span>
    <span class="filter-chip" data-filter-value="pending">PENDING (<?= $countPending ?>)</span>
    <span class="filter-chip" data-filter-value="approved">APPROVED (<?= $countApproved ?>)</span>
    <span class="filter-chip" data-filter-value="rejected">REJECTED (<?= $countRejected ?>)</span>
    <span class="filter-chip" data-filter-value="cancelreq">CANCEL REQUESTS (<?= $countCancelReq ?>)</span>
    <input type="search" placeholder="Search Order ID or Customer..." data-search-target="#orders-table tbody tr">
  </div>
  <table id="orders-table">
    <tr><th>Order ID</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr>
    <tbody>
    <?php foreach ($orders as $o):
      $cancelStatus = $o['cancel_status'] ?? 'none';
      $isCancelled = $o['status'] === 'cancelled';
      $filterStatus = $cancelStatus === 'requested' ? 'cancelreq'
        : ($isCancelled ? 'cancelled'
        : (in_array($o['fulfillment_status'], ['approved', 'dispatched'], true) ? 'approved' : $o['fulfillment_status']));
      $paymentLabel = $o['status'] === 'paid' ? 'Paid (Stripe)' : ucfirst($o['status']);
    ?>
      <tr data-status="<?= $filterStatus ?>">
        <td>#ORD-<?= str_pad($o['id'], 4, '0', STR_PAD_LEFT) ?></td>
        <td><?= htmlspecialchars($o['customer_name']) ?></td>
        <td><?= htmlspecialchars($o['items_summary'] ?: '—') ?></td>
        <td>RM <?= number_format($o['total'], 2) ?></td>
        <td><?= htmlspecialchars($paymentLabel) ?></td>
        <td>
          <?php if ($isCancelled): ?>
            <span class="status-pill status-cancelled">Cancelled</span>
          <?php else: ?>
            <span class="status-pill status-<?= $o['fulfillment_status'] ?>"><?= ucfirst($o['fulfillment_status']) ?></span>
          <?php endif; ?>
          <?php if ($cancelStatus === 'requested'): ?><span class="status-pill status-pending">Cancel requested</span><?php endif; ?>
        </td>
        <td>
          <?php if ($cancelStatus === 'requested'): ?>
            <button class="abtn abtn-sm abtn-primary" data-modal-open="order-<?= $o['id'] ?>">Review Cancellation</button>
          <?php elseif ($o['fulfillment_status'] === 'pending' && !$isCancelled): ?>
            <button class="abtn abtn-sm" data-modal-open="order-<?= $o['id'] ?>">Review</button>
          <?php else: ?>
            <button class="abtn abtn-sm" data-modal-open="order-<?= $o['id'] ?>">Details</button>
          <?php endif; ?>
          <?php if ($isAdmin):
            $delWarn = ($o['status'] === 'paid' && $o['fulfillment_status'] !== 'rejected' && !$isCancelled)
              ? 'This order is PAID. Deleting it removes it from your revenue and sales reports for good. Delete order #ORD-' . str_pad($o['id'], 4, '0', STR_PAD_LEFT) . ' anyway?'
              : 'Permanently delete order #ORD-' . str_pad($o['id'], 4, '0', STR_PAD_LEFT) . '? This cannot be undone.';
          ?>
            <form method="POST" action="sales.php" style="display:inline;" onsubmit="return confirm(<?= htmlspecialchars(json_encode($delWarn), ENT_QUOTES) ?>);">
              <input type="hidden" name="delete_order" value="<?= $o['id'] ?>">
              <button type="submit" class="abtn abtn-sm abtn-danger">Delete</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/includes/admin-shell-close.php'; ?>

<?php foreach ($orders as $o):
  $cancelStatus = $o['cancel_status'] ?? 'none';
  $isCancelled = $o['status'] === 'cancelled';
  $isDelivered = ($o['delivery_status'] ?? '') === 'delivered';
  $isPaid = $o['status'] === 'paid';
?>
<div class="modal-overlay" id="modal-order-<?= $o['id'] ?>">
  <div class="admin-modal">
    <div class="modal-head"><h3>Review Order #ORD-<?= str_pad($o['id'], 4, '0', STR_PAD_LEFT) ?></h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <div class="mfield"><label>Customer</label><div class="value-box"><?= htmlspecialchars($o['customer_name']) ?> · <?= date('M j, Y', strtotime($o['created_at'])) ?></div></div>
    <div class="mfield"><label>Items Ordered</label><div class="value-box"><?= htmlspecialchars($o['items_summary'] ?: '—') ?><br>Delivery: RM <?= number_format($o['delivery_fee'], 2) ?> &nbsp; Tax: RM <?= number_format($o['tax'], 2) ?> &nbsp; <strong>Total: RM <?= number_format($o['total'], 2) ?></strong></div></div>
    <div class="mfield"><label>Payment Verification</label><div class="value-box" style="word-break:break-all;"><?= $isPaid ? 'Verified — Stripe session ' . htmlspecialchars($o['stripe_session_id'] ?? '') : ucfirst($o['status']) ?></div></div>
    <div class="mfield"><label>Current Status</label><div class="value-box"><span class="status-pill status-<?= $o['fulfillment_status'] ?>"><?= ucfirst($o['fulfillment_status']) ?></span><?= $o['rejection_reason'] ? ' — ' . htmlspecialchars($o['rejection_reason']) : '' ?></div></div>
    <div class="mfield"><label>Delivery</label><div class="value-box"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $o['delivery_status'] ?? 'processing'))) ?></div></div>

    <?php if ($cancelStatus === 'requested'): ?>
      <div class="mfield"><label>Customer's Cancellation Request<?= !empty($o['cancel_requested_at']) ? ' · ' . date('M j, Y g:i A', strtotime($o['cancel_requested_at'])) : '' ?></label>
        <div class="value-box"><?= htmlspecialchars($o['cancel_reason'] ?? '—') ?></div></div>
      <form method="POST" action="ajax/order-action.php">
        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
        <input type="hidden" name="redirect" value="sales.php">
        <?php if ($isDelivered): ?>
          <div class="alert alert-error" style="margin:10px 0;">This order has already been <strong>delivered</strong>, so the cancellation cannot be approved. You can only decline it.</div>
        <?php else: ?>
          <p class="form-note" style="margin:10px 0;">Approving will immediately refund RM <?= number_format($o['total'], 2) ?> to the customer via Stripe. Allowed only because the item has not been delivered.</p>
        <?php endif; ?>
        <div class="mfield"><label>Reason for declining (required if declining — the customer will see it)</label>
          <input type="text" name="cancel_reject_reason" id="cancel-reject-<?= $o['id'] ?>" maxlength="255" placeholder="e.g. Item already dispatched and out for delivery">
        </div>
        <div class="modal-actions">
          <button type="submit" name="action" value="reject_cancel" class="abtn abtn-danger" onclick="return confirmDeclineCancel(<?= $o['id'] ?>)">Decline Request</button>
          <button type="submit" name="action" value="approve_cancel" class="abtn abtn-primary" <?= $isDelivered ? 'disabled title="Already delivered"' : 'onclick="return confirm(\'Approve this cancellation and refund RM ' . number_format($o['total'], 2) . ' via Stripe?\')"' ?>>Approve &amp; Refund</button>
        </div>
      </form>
    <?php elseif ($isCancelled): ?>
      <div class="mfield"><label>Cancellation</label><div class="value-box">Approved — refund <?= htmlspecialchars($o['refund_status'] ?? 'processing') ?>. Customer's reason: <?= htmlspecialchars($o['cancel_reason'] ?? '—') ?></div></div>
    <?php elseif ($o['fulfillment_status'] === 'pending' || ($o['fulfillment_status'] === 'approved' && !$isPaid)): ?>
      <?php if ($cancelStatus === 'rejected'): ?>
        <div class="mfield"><label>Cancellation</label><div class="value-box">A previous cancellation request was declined: <?= htmlspecialchars($o['cancel_reject_reason'] ?? '—') ?></div></div>
      <?php endif; ?>
      <?php if (!$isPaid): ?>
        <div class="form-note" style="margin-bottom:14px;">Payment was not completed (<?= htmlspecialchars(strtolower($o['status'])) ?>), so this order cannot be approved or dispatched. You can reject it or delete it.</div>
      <?php endif; ?>
      <form method="POST" action="ajax/order-action.php" id="order-form-<?= $o['id'] ?>">
        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
        <input type="hidden" name="redirect" value="sales.php">
        <div class="mfield"><label>Rejection Reason (only needed if rejecting)</label>
          <select id="reason-preset-<?= $o['id'] ?>" onchange="applyReasonPreset(<?= $o['id'] ?>)">
            <option value="">— Choose a common reason —</option>
            <option value="Out of stock">Out of stock</option>
            <option value="Insufficient stock for full quantity requested">Insufficient stock for full quantity requested</option>
            <option value="Unable to verify payment">Unable to verify payment</option>
            <option value="Payment failed">Payment failed</option>
            <option value="Incomplete or invalid delivery address">Incomplete or invalid delivery address</option>
            <option value="Duplicate order">Duplicate order</option>
            <option value="Customer requested cancellation">Customer requested cancellation</option>
            <option value="Suspected fraudulent order">Suspected fraudulent order</option>
            <option value="__custom__">Other (type your own below)</option>
          </select>
          <input type="text" name="rejection_reason" id="reason-text-<?= $o['id'] ?>" placeholder="Reason shown to the customer if you reject this order" style="margin-top:8px;">
        </div>
        <div class="modal-actions">
          <button type="submit" name="action" value="reject" class="abtn abtn-danger" onclick="return confirmReject(<?= $o['id'] ?>)">Reject Order</button>
          <?php if ($isPaid): ?><button type="submit" name="action" value="approve" class="abtn abtn-primary">Approve &amp; Dispatch</button><?php endif; ?>
        </div>
      </form>
    <?php elseif ($o['fulfillment_status'] === 'approved'): ?>
      <form method="POST" action="ajax/order-action.php">
        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
        <input type="hidden" name="redirect" value="sales.php">
        <div class="modal-actions"><button type="submit" name="action" value="dispatch" class="abtn abtn-primary">Mark Dispatched</button></div>
      </form>
    <?php elseif ($o['fulfillment_status'] === 'dispatched' && !$isDelivered): ?>
      <form method="POST" action="ajax/order-action.php" onsubmit="return confirm('Mark as delivered? After this, the customer can no longer cancel.');">
        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
        <input type="hidden" name="redirect" value="sales.php">
        <div class="modal-actions"><button type="submit" name="action" value="deliver" class="abtn abtn-primary">Mark Delivered</button></div>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php endforeach; ?>

<script>
function confirmDeclineCancel(orderId) {
  const text = document.getElementById('cancel-reject-' + orderId);
  if (text.value.trim().length < 10) {
    alert('Please give the customer a clear reason (at least 10 characters) for declining.');
    text.focus();
    return false;
  }
  return confirm('Decline this cancellation request? The customer will see your reason.');
}
function confirmReject(orderId) {
  const text = document.getElementById('reason-text-' + orderId);
  if (!text.value.trim()) {
    alert('Please choose or type a reason for rejecting this order — the customer will see it.');
    text.focus();
    return false;
  }
  return confirm('Reject this order? The customer will be notified with the reason you entered.');
}
function applyReasonPreset(orderId) {
  const preset = document.getElementById('reason-preset-' + orderId);
  const text = document.getElementById('reason-text-' + orderId);
  if (preset.value && preset.value !== '__custom__') {
    text.value = preset.value;
  } else if (preset.value === '__custom__') {
    text.value = '';
    text.focus();
  }
}
</script>

<style>
  .rev-chart { height: 210px; }
  .rev-bar { position: relative; cursor: pointer; outline: none; }
  .rev-bar .bar { transition: filter .12s ease, transform .12s ease; }
  .rev-bar:hover .bar, .rev-bar:focus .bar { filter: brightness(1.1); transform: scaleX(1.12); }
  .rev-bar.selected .bar-label { color: var(--color-red); font-weight: 700; }
  .rev-bar.selected .bar { box-shadow: 0 0 0 3px rgba(192,21,44,.25); }
  .bar-val { font-size: 10.5px; color: var(--color-text-muted); min-height: 13px; white-space: nowrap; }
  .bar-tip { display: none; position: absolute; bottom: calc(100% + 4px); left: 50%; transform: translateX(-50%); background: #1c1b1f; color: #fff; font-size: 11.5px; line-height: 1.45; padding: 8px 10px; border-radius: 8px; white-space: nowrap; z-index: 20; text-align: center; box-shadow: 0 6px 18px rgba(0,0,0,.25); }
  .rev-bar:hover .bar-tip, .rev-bar:focus .bar-tip { display: block; }
</style>
<script>
window.MONTH_DATA = <?= json_encode($monthData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
(function () {
  var data = window.MONTH_DATA || {}, box = document.getElementById('month-detail');
  if (!box) return;
  function rm(n) { return 'RM ' + Number(n).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function cell(row, text, cls) { var td = document.createElement('td'); td.textContent = text; if (cls) td.className = cls; row.appendChild(td); }
  function show(ym) {
    var m = data[ym]; if (!m) return;
    box.innerHTML = '';
    var h = document.createElement('div');
    h.style.cssText = 'font-weight:700; margin-bottom:8px;';
    h.textContent = m.label + ' — ' + m.count + ' paid order' + (m.count === 1 ? '' : 's') + ', ' + rm(m.total);
    box.appendChild(h);
    if (!m.orders.length) { var p = document.createElement('p'); p.className = 'form-note'; p.textContent = 'No paid orders in this month.'; box.appendChild(p); return; }
    var t = document.createElement('table');
    var head = document.createElement('tr');
    ['Order', 'Customer', 'Date', 'Total'].forEach(function (x, i) { var th = document.createElement('th'); th.textContent = x; if (i === 3) th.className = 'num'; head.appendChild(th); });
    t.appendChild(head);
    m.orders.forEach(function (o) { var r = document.createElement('tr'); cell(r, o.id); cell(r, o.customer); cell(r, o.date); cell(r, rm(o.total), 'num'); t.appendChild(r); });
    box.appendChild(t);
  }
  var bars = document.querySelectorAll('.rev-bar');
  function select(el) { bars.forEach(function (x) { x.classList.remove('selected'); }); el.classList.add('selected'); show(el.getAttribute('data-ym')); }
  bars.forEach(function (el) {
    el.addEventListener('click', function () { select(el); });
    el.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); select(el); } });
  });
  var sel = document.querySelector('.rev-bar.selected'); if (sel) show(sel.getAttribute('data-ym'));
})();
</script>