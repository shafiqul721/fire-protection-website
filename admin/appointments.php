<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin_login();

$active_page = 'appointments';
$page_title = 'Appointments';
$successMsg = admin_flash_get('success');
$errorMsg = admin_flash_get('error');

$appointments = $pdo->query("
  SELECT a.*, u.name AS client_name, s.name AS staff_name
  FROM appointments a
  JOIN users u ON u.id = a.user_id
  LEFT JOIN users s ON s.id = a.assigned_staff_id
  ORDER BY a.created_at DESC LIMIT 50
")->fetchAll();

$staffList = $pdo->query("SELECT id, name FROM users WHERE role IN ('staff','admin') ORDER BY name")->fetchAll();

$countAll = count($appointments);
$countPending = count(array_filter($appointments, fn($a) => $a['status'] === 'pending'));

include __DIR__ . '/includes/admin-head.php';
include __DIR__ . '/includes/admin-shell-open.php';
?>

<div class="admin-page-header">
  <h2>Appointment &amp; Consultation Requests</h2>
</div>

<?php if ($successMsg): ?><div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div><?php endif; ?>
<?php if ($errorMsg): ?><div class="alert alert-error"><?= htmlspecialchars($errorMsg) ?></div><?php endif; ?>

<div class="toolbar" data-filter-group data-filter-target="#appt-table tbody tr">
  <span class="filter-chip active" data-filter-value="all">All (<?= $countAll ?>)</span>
  <span class="filter-chip" data-filter-value="pending">Pending (<?= $countPending ?>)</span>
  <span class="filter-chip" data-filter-value="confirmed">Confirmed</span>
  <span class="filter-chip" data-filter-value="cancelled">Declined</span>
  <input type="search" placeholder="Search client or service..." data-search-target="#appt-table tbody tr">
</div>

<div class="panel">
  <table id="appt-table">
    <tr><th>Date &amp; Time</th><th>Client</th><th>Service</th><th>Assigned Staff</th><th>Status</th><th></th></tr>
    <tbody>
    <?php foreach ($appointments as $a): ?>
      <tr data-status="<?= $a['status'] ?>">
        <td><?= date('M j, g:i A', strtotime($a['created_at'])) ?></td>
        <td><?= htmlspecialchars($a['client_name']) ?></td>
        <td><?= htmlspecialchars($a['service_type']) ?></td>
        <td><?= $a['staff_name'] ? htmlspecialchars($a['staff_name']) : '-- Unassigned --' ?></td>
        <td><span class="status-pill status-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span></td>
        <td><button class="abtn abtn-sm" data-modal-open="appt-<?= $a['id'] ?>"><?= $a['status'] === 'pending' ? 'Assign/Approve' : 'Manage' ?></button></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/includes/admin-shell-close.php'; ?>

<?php foreach ($appointments as $a): ?>
<div class="modal-overlay" id="modal-appt-<?= $a['id'] ?>">
  <div class="admin-modal">
    <div class="modal-head"><h3>Process Appointment Request</h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <div class="mfield"><label>Client</label><div class="value-box"><?= htmlspecialchars($a['client_name']) ?> — <?= htmlspecialchars($a['email']) ?><?= $a['company_name'] ? ' · ' . htmlspecialchars($a['company_name']) : '' ?></div></div>
    <div class="mfield"><label>Requested Service</label><div class="value-box"><?= htmlspecialchars($a['service_type']) ?></div></div>
    <div class="mfield"><label>Client Notes</label><div class="value-box"><?= htmlspecialchars($a['comments'] ?: '—') ?></div></div>
    <div class="mfield"><label>Address</label><div class="value-box"><?= htmlspecialchars($a['address'] ?: '—') ?></div></div>
    <div class="mfield"><label>Requested On</label><div class="value-box"><?= date('M j, Y g:i A', strtotime($a['created_at'])) ?></div></div>

    <?php if ($a['status'] === 'pending'): ?>
      <form method="POST" action="ajax/appointment-action.php">
        <input type="hidden" name="appointment_id" value="<?= $a['id'] ?>">
        <input type="hidden" name="redirect" value="appointments.php">
        <div class="mfield"><label>Assign Lead Engineer / Inspector</label>
          <select name="assigned_staff_id">
            <option value="">-- Choose staff (required to confirm) --</option>
            <?php foreach ($staffList as $s): ?><option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="modal-actions">
          <button type="submit" name="action" value="decline" class="abtn abtn-danger">Decline / Reschedule</button>
          <button type="submit" name="action" value="confirm" class="abtn abtn-primary" onclick="return requireStaff(this)">Confirm &amp; Notify Client</button>
        </div>
      </form>
    <?php elseif ($a['status'] === 'confirmed'): ?>
      <form method="POST" action="ajax/appointment-action.php">
        <input type="hidden" name="appointment_id" value="<?= $a['id'] ?>">
        <input type="hidden" name="redirect" value="appointments.php">
        <div class="mfield"><label>Status</label><div class="value-box"><span class="status-pill status-confirmed">Confirmed</span></div></div>
        <div class="mfield"><label>Assigned Lead Engineer / Inspector</label>
          <select name="assigned_staff_id">
            <option value="">-- Choose staff --</option>
            <?php foreach ($staffList as $s): ?><option value="<?= $s['id'] ?>" <?= (int) $a['assigned_staff_id'] === (int) $s['id'] ? 'selected' : '' ?>><?= htmlspecialchars($s['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="modal-actions">
          <button type="submit" name="action" value="decline" class="abtn abtn-danger" onclick="return confirm('Cancel this confirmed appointment?')">Cancel Appointment</button>
          <button type="submit" name="action" value="complete" class="abtn" onclick="return confirm('Mark this appointment as completed?')">Mark Completed</button>
          <button type="submit" name="action" value="assign" class="abtn abtn-primary" onclick="return requireStaff(this)">Save Staff</button>
        </div>
      </form>
    <?php else: ?>
      <div class="mfield"><label>Status</label><div class="value-box"><span class="status-pill status-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span> — Assigned to: <?= $a['staff_name'] ? htmlspecialchars($a['staff_name']) : '—' ?></div></div>
    <?php endif; ?>
  </div>
</div>
<?php endforeach; ?>

<script>
function requireStaff(btn) {
  var sel = btn.form.querySelector('select[name="assigned_staff_id"]');
  if (!sel.value) { alert('Please choose the staff member who will handle this appointment before confirming.'); sel.focus(); return false; }
  return true;
}
</script>