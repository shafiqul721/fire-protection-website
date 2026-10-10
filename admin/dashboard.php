<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin_login();

// Make sure the Module 2 columns/tables exist (fixes "Unknown column 'fulfillment_status'")
require_once __DIR__ . '/includes/ensure-schema.php';
try {
    ensure_admin_schema($pdo);
} catch (PDOException $e) {
    http_response_code(500);
    die('<p style="font-family:sans-serif;padding:24px;">Database setup problem: '
        . htmlspecialchars($e->getMessage())
        . '<br><br>Import <code>module2_migration.sql</code> into the <code>kaiser_fire</code> database and reload.</p>');
}

$active_page = 'dashboard';
$page_title = 'Dashboard';

// ---- Stat cards ----
$totalRevenue = (float) $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status='paid'")->fetchColumn();
$activeAppointments = (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE status='confirmed'")->fetchColumn();
$pendingOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE fulfillment_status='pending' AND status='paid'")->fetchColumn();
$totalStaff = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('staff','admin')")->fetchColumn();
$busyStaff = (int) $pdo->query("SELECT COUNT(DISTINCT staff_id) FROM staff_tasks WHERE status != 'completed'")->fetchColumn();
$utilization = $totalStaff > 0 ? round(($busyStaff / $totalStaff) * 100) : 0;

// ---- Recent activity feed (merge a few sources, newest first) ----
$activity = [];
foreach ($pdo->query("SELECT id, product_id, title, created_at FROM maintenance_tickets WHERE status='open' ORDER BY created_at DESC LIMIT 3") as $t) {
    $activity[] = ['tag' => 'Urgent', 'text' => 'Maintenance ticket: ' . $t['title'], 'time' => $t['created_at']];
}
foreach ($pdo->query("SELECT id, total, created_at FROM orders WHERE fulfillment_status='pending' AND status='paid' ORDER BY created_at DESC LIMIT 3") as $o) {
    $activity[] = ['tag' => 'Order', 'text' => 'New Equipment Order #' . str_pad($o['id'], 4, '0', STR_PAD_LEFT) . ' (RM' . number_format($o['total'], 2) . ') — Pending Approval', 'time' => $o['created_at']];
}
foreach ($pdo->query("SELECT a.id, a.service_type, a.created_at, u.name FROM appointments a JOIN users u ON u.id=a.user_id WHERE a.status='pending' ORDER BY a.created_at DESC LIMIT 3") as $a) {
    $activity[] = ['tag' => 'Booking', 'text' => 'Appointment Request: ' . $a['service_type'] . ' — ' . $a['name'], 'time' => $a['created_at']];
}
usort($activity, fn($x, $y) => strtotime($y['time']) <=> strtotime($x['time']));
$activity = array_slice($activity, 0, 5);

// ---- Staff progress tracker ----
$staffProgress = $pdo->query("
  SELECT st.*, u.name AS staff_name FROM staff_tasks st
  JOIN users u ON u.id = st.staff_id
  WHERE st.status != 'completed'
  ORDER BY st.due_at ASC LIMIT 4
")->fetchAll();

// ---- Pending appointments queue ----
// client_email comes from users so the modal never depends on an appointments.email column
$pendingAppts = $pdo->query("
  SELECT a.*, u.name AS client_name, u.email AS client_email FROM appointments a
  JOIN users u ON u.id = a.user_id
  WHERE a.status = 'pending' ORDER BY a.created_at DESC LIMIT 5
")->fetchAll();

// ---- Inventory alerts ----
$lowStock = $pdo->query("SELECT * FROM products WHERE stock <= reorder_level ORDER BY stock ASC LIMIT 5")->fetchAll();

// staff list for the assign dropdown in the appointment modal
$staffList = $pdo->query("SELECT id, name FROM users WHERE role IN ('staff','admin') ORDER BY name")->fetchAll();

include __DIR__ . '/includes/admin-head.php';
include __DIR__ . '/includes/admin-shell-open.php';
?>

<div class="admin-page-header">
  <h2>Dashboard Overview</h2>
  <div class="actions">
    <a href="staff.php" class="abtn"><?= admin_icon('plus', 15) ?> Quick Assign</a>
    <button class="abtn"><?= admin_icon('download', 15) ?> Export</button>
  </div>
</div>

<div class="stat-row">
  <div class="stat-card">
    <h3>Total Revenue</h3>
    <div class="big">RM <?= number_format($totalRevenue, 2) ?></div>
    <div class="sub">From paid customer orders</div>
  </div>
  <div class="stat-card">
    <h3>Active Appointments</h3>
    <div class="big"><?= $activeAppointments ?> Confirmed</div>
    <div class="sub">Currently scheduled</div>
  </div>
  <div class="stat-card">
    <h3>Pending Orders</h3>
    <div class="big"><?= $pendingOrders ?> Approvals</div>
    <div class="sub <?= $pendingOrders > 0 ? 'warn' : '' ?>">Action required</div>
  </div>
  <div class="stat-card">
    <h3>Staff Utilization</h3>
    <div class="big"><?= $utilization ?>%</div>
    <div class="sub"><?= $busyStaff ?>/<?= $totalStaff ?> active · <?= max(0, $totalStaff - $busyStaff) ?> free</div>
  </div>
</div>

<div class="panel-row">
  <div class="panel">
    <h3>Recent Activity &amp; Notifications</h3>
    <?php if (empty($activity)): ?>
      <p class="form-note">No recent activity.</p>
    <?php else: foreach ($activity as $a): ?>
      <div class="notif-row"><span class="notif-tag"><?= htmlspecialchars($a['tag']) ?></span><span><?= htmlspecialchars($a['text']) ?></span></div>
    <?php endforeach; endif; ?>
  </div>
  <div class="panel">
    <h3>Staff Progress Tracker</h3>
    <?php if (empty($staffProgress)): ?>
      <p class="form-note">No active tasks assigned.</p>
    <?php else: foreach ($staffProgress as $t): ?>
      <div style="font-size:13.5px; margin-bottom:4px;"><?= htmlspecialchars($t['staff_name']) ?> — <?= htmlspecialchars($t['title']) ?></div>
      <div class="progress-track"><div class="progress-fill" style="width:<?= (int)$t['progress'] ?>%"></div></div>
      <div style="height:14px;"></div>
    <?php endforeach; endif; ?>
  </div>
</div>

<div class="panel-row">
  <div class="panel">
    <h3>Pending Appointments Queue</h3>
    <table>
      <tr><th>Client</th><th>Type</th><th>Date</th><th></th></tr>
      <?php if (empty($pendingAppts)): ?>
        <tr><td colspan="4" class="form-note">No pending appointments.</td></tr>
      <?php else: foreach ($pendingAppts as $a): ?>
        <tr>
          <td><?= htmlspecialchars($a['client_name']) ?></td>
          <td><?= htmlspecialchars($a['service_type']) ?></td>
          <td><?= date('M j', strtotime($a['created_at'])) ?></td>
          <td><button class="abtn abtn-sm" data-modal-open="appt-<?= $a['id'] ?>">Approve</button></td>
        </tr>
      <?php endforeach; endif; ?>
    </table>
  </div>
  <div class="panel">
    <h3>Quick Inventory Alerts</h3>
    <table>
      <tr><th>Item</th><th>Stock</th><th>Status</th></tr>
      <?php if (empty($lowStock)): ?>
        <tr><td colspan="3" class="form-note">All stock levels healthy.</td></tr>
      <?php else: foreach ($lowStock as $p): ?>
        <tr>
          <td><?= htmlspecialchars($p['name']) ?></td>
          <td><?= (int)$p['stock'] ?></td>
          <td><span class="status-pill <?= $p['stock'] == 0 ? 'status-out' : 'status-low' ?>"><?= $p['stock'] == 0 ? 'Out' : 'Low' ?></span></td>
        </tr>
      <?php endforeach; endif; ?>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/admin-shell-close.php'; ?>

<?php foreach ($pendingAppts as $a): ?>
<div class="modal-overlay" id="modal-appt-<?= $a['id'] ?>">
  <div class="admin-modal">
    <div class="modal-head"><h3>Process Appointment Request</h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <form method="POST" action="ajax/appointment-action.php">
      <input type="hidden" name="appointment_id" value="<?= $a['id'] ?>">
      <input type="hidden" name="redirect" value="dashboard.php">
      <div class="mfield"><label>Client</label><div class="value-box"><?= htmlspecialchars($a['client_name']) ?> — <?= htmlspecialchars($a['client_email']) ?></div></div>
      <div class="mfield"><label>Requested Service</label><div class="value-box"><?= htmlspecialchars($a['service_type']) ?></div></div>
      <div class="mfield"><label>Client Notes</label><div class="value-box"><?= htmlspecialchars($a['comments'] ?? '') ?: '—' ?></div></div>
      <div class="mfield"><label>Assign Lead Engineer / Inspector</label>
        <select name="assigned_staff_id">
          <option value="">-- Unassigned --</option>
          <?php foreach ($staffList as $s): ?><option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="modal-actions">
        <button type="submit" name="action" value="decline" class="abtn abtn-danger">Decline</button>
        <button type="submit" name="action" value="confirm" class="abtn abtn-primary">Confirm &amp; Notify Client</button>
      </div>
    </form>
  </div>
</div>
<?php endforeach; ?>