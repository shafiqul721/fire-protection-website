<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin_login();

$active_page = 'staff';
$page_title = 'Staff Management';
$successMsg = admin_flash_get('success');
$errorMsg = admin_flash_get('error');

// ---- Staff list with their open-task count ----
$staff = $pdo->query("
  SELECT u.id, u.name, u.email, u.role,
         (SELECT COUNT(*) FROM staff_tasks t WHERE t.staff_id = u.id AND t.status != 'completed') AS active_tasks
  FROM users u
  WHERE u.role IN ('staff','admin')
  ORDER BY u.name
")->fetchAll();

$tasksByStaff = [];
foreach ($pdo->query("SELECT * FROM staff_tasks WHERE status != 'completed' ORDER BY due_at IS NULL, due_at ASC")->fetchAll() as $t) {
    $tasksByStaff[(int) $t['staff_id']][] = $t;
}

$applications = $pdo->query("SELECT id, name, job_position FROM job_applications ORDER BY created_at DESC LIMIT 20")->fetchAll();
$me = current_admin();
$isAdmin = $me['role'] === 'admin';

$now = time();

$totalStaff = count($staff);
$busyStaff = 0;
foreach ($staff as $row) { if ((int) $row['active_tasks'] > 0) $busyStaff++; }

$tasks = $pdo->query("
  SELECT st.*, u.name AS staff_name,
         ja.name AS applicant_name, ja.job_position AS applicant_position
  FROM staff_tasks st
  JOIN users u ON u.id = st.staff_id
  LEFT JOIN job_applications ja ON ja.id = st.related_application_id
  ORDER BY (st.status = 'completed'), st.due_at IS NULL, st.due_at ASC
")->fetchAll();

$openTasks = 0; $overdueTasks = 0;
foreach ($tasks as $row) {
    if ($row['status'] !== 'completed') {
        $openTasks++;
        if ($row['due_at'] && strtotime($row['due_at']) < $now) $overdueTasks++;
    }
}

$priorityClass = ['High' => 'status-out', 'Medium' => 'status-low', 'Low' => 'status-ok'];
$statusLabels  = ['assigned' => 'Assigned', 'in_progress' => 'In progress', 'completed' => 'Completed'];

include __DIR__ . '/includes/admin-head.php';
include __DIR__ . '/includes/admin-shell-open.php';
?>

<div class="admin-page-header">
  <h2>Staff Management</h2>
  <div class="actions">
    <button class="abtn" data-modal-open="add-staff"><?= admin_icon('plus', 15) ?> Add Staff</button>
    <button class="abtn abtn-primary" data-modal-open="assign-blank"><?= admin_icon('plus', 15) ?> Assign Task</button>
  </div>
</div>

<?php if ($successMsg): ?><div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div><?php endif; ?>
<?php if ($errorMsg): ?><div class="alert alert-error"><?= htmlspecialchars($errorMsg) ?></div><?php endif; ?>

<div class="stat-row">
  <div class="stat-card">
    <h3>Total Staff</h3>
    <div class="big"><?= $totalStaff ?></div>
    <div class="sub">Staff &amp; admin accounts</div>
  </div>
  <div class="stat-card">
    <h3>Assigned</h3>
    <div class="big"><?= $busyStaff ?></div>
    <div class="sub"><?= max(0, $totalStaff - $busyStaff) ?> available</div>
  </div>
  <div class="stat-card">
    <h3>Open Tasks</h3>
    <div class="big"><?= $openTasks ?></div>
    <div class="sub">Not yet completed</div>
  </div>
  <div class="stat-card">
    <h3>Overdue</h3>
    <div class="big"><?= $overdueTasks ?></div>
    <div class="sub <?= $overdueTasks > 0 ? 'warn' : '' ?>"><?= $overdueTasks > 0 ? 'Needs attention' : 'All on schedule' ?></div>
  </div>
</div>

<!-- ============ STAFF ============ -->
<div class="toolbar" data-filter-group data-filter-target="#staff-table tbody tr">
  <span class="filter-chip active" data-filter-value="all">All (<?= $totalStaff ?>)</span>
  <span class="filter-chip" data-filter-value="assigned">Assigned</span>
  <span class="filter-chip" data-filter-value="available">Available</span>
  <input type="search" placeholder="Search staff name or email..." data-search-target="#staff-table tbody tr">
</div>

<div class="panel" style="margin-bottom:22px;">
  <h3>Team</h3>
  <table id="staff-table">
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Open Tasks</th><th>Status</th><th></th></tr></thead>
<tbody>
    <?php foreach ($staff as $s): $isBusy = (int) $s['active_tasks'] > 0; ?>
      <tr data-status="<?= $isBusy ? 'assigned' : 'available' ?>">
                <td style="white-space:nowrap;">
          <button class="abtn abtn-sm" data-modal-open="assign-<?= (int) $s['id'] ?>">Assign Task</button>
          <?php if ($isAdmin && (int) $s['id'] !== (int) $me['id']): ?>
            <form method="POST" action="ajax/staff-action.php" style="display:inline;" onsubmit="return confirm('Remove this staff account? Their assigned tasks will also be deleted. This cannot be undone.');">
              <input type="hidden" name="action" value="remove_staff">
              <input type="hidden" name="staff_id" value="<?= (int) $s['id'] ?>">
              <input type="hidden" name="redirect" value="staff.php">
              <button type="submit" class="abtn abtn-sm abtn-danger">Remove</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$staff): ?><tr><td colspan="6" style="text-align:center;color:#888;">No staff accounts yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<!-- ============ TASKS ============ -->
<div class="toolbar" data-filter-group data-filter-target="#task-table tbody tr">
  <span class="filter-chip active" data-filter-value="all">All Tasks (<?= count($tasks) ?>)</span>
  <span class="filter-chip" data-filter-value="assigned">Assigned</span>
  <span class="filter-chip" data-filter-value="in_progress">In progress</span>
  <span class="filter-chip" data-filter-value="completed">Completed</span>
  <input type="search" placeholder="Search task, staff or category..." data-search-target="#task-table tbody tr">
</div>

<div class="panel">
  <h3>Task Tracker</h3>
  <table id="task-table">
    <thead><tr><th>Staff</th><th>Task</th><th>Category</th><th>Priority</th><th>Due</th><th>Status</th><th style="min-width:130px;">Progress</th><th></th></tr></thead>
<tbody>
    <?php foreach ($tasks as $t):
        $overdue = $t['status'] !== 'completed' && $t['due_at'] && strtotime($t['due_at']) < $now;
    ?>
      <tr data-status="<?= htmlspecialchars($t['status']) ?>">
        <td><?= htmlspecialchars($t['staff_name']) ?></td>
        <td>
          <?= htmlspecialchars($t['title']) ?>
          <?php if ($t['applicant_name']): ?><br><small>Applicant: <?= htmlspecialchars($t['applicant_name']) ?> (<?= htmlspecialchars($t['applicant_position']) ?>)</small><?php endif; ?>
        </td>
        <td><?= htmlspecialchars($t['category']) ?></td>
        <td><span class="status-pill <?= $priorityClass[$t['priority']] ?? 'status-pending' ?>"><?= htmlspecialchars($t['priority']) ?></span></td>
        <td>
          <?php if ($t['due_at']): ?>
            <span<?= $overdue ? ' style="color:#c0392b;font-weight:600;"' : '' ?>><?= date('M j, g:i A', strtotime($t['due_at'])) ?></span>
            <?php if ($overdue): ?><br><small style="color:#c0392b;">Overdue</small><?php endif; ?>
          <?php else: ?>—<?php endif; ?>
        </td>
        <td><span class="status-pill status-<?= htmlspecialchars($t['status']) ?>"><?= $statusLabels[$t['status']] ?? ucfirst($t['status']) ?></span></td>
        <td>
          <div class="progress-track"><div class="progress-fill" style="width:<?= (int) $t['progress'] ?>%"></div></div>
          <small><?= (int) $t['progress'] ?>%</small>
        </td>
        <td><button class="abtn abtn-sm" data-modal-open="assign-<?= (int) $t['staff_id'] ?>">Update</button></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$tasks): ?><tr><td colspan="8" style="text-align:center;color:#888;">No tasks assigned yet. Use "Assign Task" to create one.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/includes/admin-shell-close.php'; ?>

<!-- ============ MODAL: ADD STAFF ============ -->
<div class="modal-overlay" id="modal-add-staff">
  <div class="admin-modal">
    <div class="modal-head"><h3>Add Staff Account</h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <form method="POST" action="ajax/staff-action.php">
      <input type="hidden" name="action" value="add_staff">
      <input type="hidden" name="redirect" value="staff.php">
      <div class="mfield"><label>Full Name</label><input type="text" name="name" required></div>
      <div class="mfield"><label>Email</label><input type="email" name="email" required></div>
      <div class="mfield"><label>Temporary Password (min. 6 characters)</label><input type="password" name="password" minlength="6" required></div>
      <div class="mfield"><label>Role</label>
        <select name="role">
          <option value="staff">Staff</option>
          <option value="admin">Admin</option>
        </select>
      </div>
      <div class="modal-actions">
        <button type="button" class="abtn" data-modal-close>Cancel</button>
        <button type="submit" class="abtn abtn-primary">Create Account</button>
      </div>
    </form>
  </div>
</div>

<!-- Blank / per-staff assign task modals -->
<?php
function render_assign_modal(string $modalId, array $staff, array $applications, ?int $preselectStaffId = null, array $tasks = []): void {
    ?>
    <div class="modal-overlay" id="modal-<?= $modalId ?>">
      <div class="admin-modal">
        <div class="modal-head"><h3><?= $tasks ? 'Manage Tasks' : 'Assign Task to Staff' ?></h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>

        <?php if ($tasks): ?>
          <div class="mfield"><label>Current Tasks</label>
            <?php foreach ($tasks as $t): ?>
              <div class="value-box" style="margin-bottom:10px;">
                <strong><?= htmlspecialchars($t['title']) ?></strong>
                <span class="status-pill status-<?= htmlspecialchars($t['status']) ?>" style="margin-left:6px;"><?= ucfirst(str_replace('_', ' ', $t['status'])) ?></span><br>
                <small style="color:var(--color-text-muted);">
                  <?= htmlspecialchars($t['category']) ?> · <?= htmlspecialchars($t['priority']) ?> priority ·
                  <?= $t['due_at'] ? 'Due ' . date('M j, Y g:i A', strtotime($t['due_at'])) : 'No due date' ?>
                </small>
                <div class="progress-track"><div class="progress-fill" style="width:<?= (int) $t['progress'] ?>%;"></div></div>
                <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-top:10px;">
                  <form method="POST" action="ajax/task-action.php" style="display:flex; gap:6px; align-items:center;">
                    <input type="hidden" name="action" value="update_progress">
                    <input type="hidden" name="task_id" value="<?= $t['id'] ?>">
                    <input type="hidden" name="redirect" value="staff.php">
                    <input type="number" name="progress" min="0" max="99" value="<?= min(99, (int) $t['progress']) ?>" style="width:70px; padding:6px 8px;"> %
                    <button type="submit" class="abtn abtn-sm">Save Progress</button>
                  </form>
                  <form method="POST" action="ajax/task-action.php" onsubmit="return confirm('Mark this task as completed?');">
                    <input type="hidden" name="action" value="update_progress">
                    <input type="hidden" name="task_id" value="<?= $t['id'] ?>">
                    <input type="hidden" name="progress" value="100">
                    <input type="hidden" name="redirect" value="staff.php">
                    <button type="submit" class="abtn abtn-sm abtn-primary">&#10003; Mark Completed</button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <hr style="border:none; border-top:1px solid var(--color-border); margin:18px 0;">
          <div style="font-size:12.5px; font-weight:600; color:var(--color-text-muted); margin-bottom:12px;">ASSIGN ANOTHER TASK</div>
        <?php endif; ?>

        <form method="POST" action="ajax/task-action.php">
          <input type="hidden" name="action" value="assign">
          <input type="hidden" name="redirect" value="staff.php">
          <div class="mfield"><label>Staff Member</label>
            <select name="staff_id" required>
              <?php foreach ($staff as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $preselectStaffId === (int)$s['id'] ? 'selected' : '' ?>><?= htmlspecialchars($s['name']) ?> (<?= htmlspecialchars($s['role']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mfield"><label>Task Category</label>
            <select name="category">
              <option>Field Service / Inspection</option>
              <option>ATS Applicant Screening</option>
              <option>Project Installation</option>
            </select>
          </div>
          <div class="mfield"><label>Task Title</label><input type="text" name="title" placeholder="e.g. Maintenance @ Building B" required></div>
          <div class="mfield"><label>Link to Applicant (optional, for ATS screening)</label>
            <select name="related_application_id">
              <option value="">-- None --</option>
              <?php foreach ($applications as $app): ?>
                <option value="<?= $app['id'] ?>"><?= htmlspecialchars($app['name']) ?> — <?= htmlspecialchars($app['job_position']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mfield"><label>Due Date &amp; Time</label><input type="datetime-local" name="due_at" min="<?= date('Y-m-d\TH:i') ?>"></div>
          <div class="mfield"><label>Instructions / Notes</label><textarea name="notes" rows="3"></textarea></div>
          <div class="mfield"><label>Priority</label>
            <select name="priority"><option>Low</option><option selected>Medium</option><option>High</option></select>
          </div>
          <div class="modal-actions">
            <button type="button" class="abtn" data-modal-close>Cancel</button>
            <button type="submit" class="abtn abtn-primary">Assign</button>
          </div>
        </form>
      </div>
    </div>
    <?php
}
render_assign_modal('assign-blank', $staff, $applications);
foreach ($staff as $s) { render_assign_modal('assign-' . $s['id'], $staff, $applications, (int) $s['id'], $tasksByStaff[(int) $s['id']] ?? []); }
?>