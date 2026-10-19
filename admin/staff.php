<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin_login();

$active_page = 'staff';
$page_title = 'Staff Management';
$successMsg = admin_flash_get('success');
$errorMsg = admin_flash_get('error');

$staff = $pdo->query("
  SELECT u.*,
    (SELECT COUNT(*) FROM staff_tasks st WHERE st.staff_id = u.id AND st.status != 'completed') AS active_tasks,
    (SELECT st.title FROM staff_tasks st WHERE st.staff_id = u.id AND st.status != 'completed' ORDER BY st.due_at ASC LIMIT 1) AS current_task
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

include __DIR__ . '/includes/admin-head.php';
include __DIR__ . '/includes/admin-shell-open.php';
?>

<div class="admin-page-header">
  <h2>Staff Management</h2>
  <div class="actions">
    <button class="abtn" data-modal-open="assign-blank"><?= admin_icon('plus', 15) ?> Assign New Task</button>
    <button class="abtn abtn-primary" data-modal-open="add-staff"><?= admin_icon('plus', 15) ?> Add Staff</button>
  </div>
</div>

<?php if ($successMsg): ?><div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div><?php endif; ?>
<?php if ($errorMsg): ?><div class="alert alert-error"><?= htmlspecialchars($errorMsg) ?></div><?php endif; ?>

<div class="toolbar">
  <input type="search" placeholder="Search staff..." data-search-target="#staff-table tbody tr" style="min-width:220px;">
</div>

<div class="panel">
  <table id="staff-table">
    <tr><th>Staff Name</th><th>Role</th><th>Current Workload</th><th>Assigned Task</th><th>Status</th><th></th></tr>
    <?php foreach ($staff as $s): $hasTask = $s['active_tasks'] > 0; ?>
      <tr>
        <td><?= htmlspecialchars($s['name']) ?></td>
        <td style="text-transform:capitalize;"><?= htmlspecialchars($s['role']) ?></td>
        <td><?= (int)$s['active_tasks'] ?> Active Task<?= $s['active_tasks'] == 1 ? '' : 's' ?></td>
        <td><?= $s['current_task'] ? htmlspecialchars($s['current_task']) : '-- Available --' ?></td>
        <td><span class="status-pill <?= $hasTask ? 'status-confirmed' : 'status-pending' ?>"><?= $hasTask ? 'Assigned' : 'Available' ?></span></td>
        <td style="display:flex; gap:6px;">
          <button class="abtn abtn-sm" data-modal-open="assign-<?= $s['id'] ?>"><?= $hasTask ? 'Manage' : 'Assign' ?></button>
          <?php if ($isAdmin && (int)$s['id'] !== (int)$me['id']): ?>
            <form method="POST" action="ajax/staff-action.php" onsubmit="return confirm('Remove <?= htmlspecialchars(addslashes($s['name'])) ?>\'s account? This cannot be undone.');" style="display:inline;">
              <input type="hidden" name="action" value="remove_staff">
              <input type="hidden" name="staff_id" value="<?= $s['id'] ?>">
              <input type="hidden" name="redirect" value="staff.php">
              <button type="submit" class="abtn abtn-sm abtn-danger">Remove</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>

<?php include __DIR__ . '/includes/admin-shell-close.php'; ?>

<!-- Add Staff modal -->
<div class="modal-overlay" id="modal-add-staff">
  <div class="admin-modal">
    <div class="modal-head"><h3>Add Staff Account</h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <form method="POST" action="ajax/staff-action.php">
      <input type="hidden" name="action" value="add_staff">
      <input type="hidden" name="redirect" value="staff.php">
      <div class="mfield"><label>Full Name</label><input type="text" name="name" required></div>
      <div class="mfield"><label>Email</label><input type="email" name="email" required></div>
      <div class="mfield"><label>Temporary Password</label><input type="password" name="password" minlength="6" required></div>
      <div class="mfield"><label>Role</label>
        <select name="role"><option value="staff">Staff</option><option value="admin">Admin</option></select>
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