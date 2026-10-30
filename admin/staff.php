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

// ---- Tasks (open ones first, soonest due first) ----
$tasks = $pdo->query("
  SELECT t.*, u.name AS staff_name, ja.name AS applicant_name, ja.job_position AS applicant_position
  FROM staff_tasks t
  JOIN users u ON u.id = t.staff_id
  LEFT JOIN job_applications ja ON ja.id = t.related_application_id
  ORDER BY (t.status = 'completed'), (t.due_at IS NULL), t.due_at ASC, t.created_at DESC
  LIMIT 50
")->fetchAll();

// ---- Job applications that a task can be linked to (ATS screening) ----
$applications = $pdo->query("
  SELECT id, name, job_position FROM job_applications ORDER BY created_at DESC LIMIT 100
")->fetchAll();

// ---- Numbers for the stat cards ----
$totalStaff = count($staff);
$busyStaff = count(array_filter($staff, fn($s) => (int) $s['active_tasks'] > 0));
$openTasks = count(array_filter($tasks, fn($t) => $t['status'] !== 'completed'));
$now = time();
$overdueTasks = count(array_filter($tasks, fn($t) => $t['status'] !== 'completed' && $t['due_at'] && strtotime($t['due_at']) < $now));

$statusLabels = ['assigned' => 'Assigned', 'in_progress' => 'In progress', 'completed' => 'Completed'];
$priorityClass = ['High' => 'status-rejected', 'Medium' => 'status-pending', 'Low' => 'status-assigned'];

include __DIR__ . '/includes/admin-head.php';
include __DIR__ . '/includes/admin-shell-open.php';
?>

<div class="admin-page-header">
  <h2>Staff Management</h2>
  <div class="actions">
    <button class="abtn" data-modal-open="add-staff"><?= admin_icon('plus', 15) ?> Add Staff</button>
    <button class="abtn abtn-primary" data-modal-open="assign-task"><?= admin_icon('plus', 15) ?> Assign Task</button>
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
    <tr><th>Name</th><th>Email</th><th>Role</th><th>Open Tasks</th><th>Status</th><th></th></tr>
    <tbody>
    <?php foreach ($staff as $s): $isBusy = (int) $s['active_tasks'] > 0; ?>
      <tr data-status="<?= $isBusy ? 'assigned' : 'available' ?>">
        <td><?= htmlspecialchars($s['name']) ?></td>
        <td><?= htmlspecialchars($s['email']) ?></td>
        <td><?= htmlspecialchars(ucfirst($s['role'])) ?></td>
        <td><?= (int) $s['active_tasks'] ?></td>
        <td><span class="status-pill <?= $isBusy ? 'status-assigned' : 'status-ok' ?>"><?= $isBusy ? 'Assigned' : 'Available' ?></span></td>
        <td><button class="abtn abtn-sm" data-modal-open="assign-task" data-assign-staff="<?= (int) $s['id'] ?>">Assign Task</button></td>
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
    <tr><th>Staff</th><th>Task</th><th>Category</th><th>Priority</th><th>Due</th><th>Status</th><th style="min-width:130px;">Progress</th><th></th></tr>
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
        <td><button class="abtn abtn-sm" data-modal-open="task-<?= (int) $t['id'] ?>">Update</button></td>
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

<!-- ============ MODAL: ASSIGN TASK ============ -->
<div class="modal-overlay" id="modal-assign-task">
  <div class="admin-modal">
    <div class="modal-head"><h3>Assign Task</h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <form method="POST" action="ajax/task-action.php">
      <input type="hidden" name="action" value="assign">
      <input type="hidden" name="redirect" value="staff.php">
      <div class="mfield"><label>Assign To</label>
        <select name="staff_id" id="assign-staff-select" required>
          <option value="">-- Select staff member --</option>
          <?php foreach ($staff as $s): ?><option value="<?= (int) $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="mfield"><label>Category</label>
        <select name="category">
          <option>Field Service / Inspection</option>
          <option>ATS Applicant Screening</option>
          <option>Project Installation</option>
        </select>
      </div>
      <div class="mfield"><label>Task Title</label><input type="text" name="title" maxlength="200" required></div>
      <div class="mfield"><label>Related Job Application (optional)</label>
        <select name="related_application_id">
          <option value="">-- None --</option>
          <?php foreach ($applications as $a): ?><option value="<?= (int) $a['id'] ?>"><?= htmlspecialchars($a['name']) ?> — <?= htmlspecialchars($a['job_position']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="mfield"><label>Due Date &amp; Time (optional)</label><input type="datetime-local" name="due_at"></div>
      <div class="mfield"><label>Priority</label>
        <select name="priority">
          <option>Low</option>
          <option selected>Medium</option>
          <option>High</option>
        </select>
      </div>
      <div class="mfield"><label>Notes (optional)</label><textarea name="notes" rows="3"></textarea></div>
      <div class="modal-actions">
        <button type="button" class="abtn" data-modal-close>Cancel</button>
        <button type="submit" class="abtn abtn-primary">Assign Task</button>
      </div>
    </form>
  </div>
</div>

<!-- ============ MODALS: UPDATE TASK PROGRESS (one per task) ============ -->
<?php foreach ($tasks as $t): ?>
<div class="modal-overlay" id="modal-task-<?= (int) $t['id'] ?>">
  <div class="admin-modal">
    <div class="modal-head"><h3>Update Task Progress</h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <div class="mfield"><label>Task</label><div class="value-box"><?= htmlspecialchars($t['title']) ?></div></div>
    <div class="mfield"><label>Assigned To</label><div class="value-box"><?= htmlspecialchars($t['staff_name']) ?> · <?= htmlspecialchars($t['category']) ?></div></div>
    <?php if ($t['notes']): ?><div class="mfield"><label>Notes</label><div class="value-box"><?= nl2br(htmlspecialchars($t['notes'])) ?></div></div><?php endif; ?>
    <form method="POST" action="ajax/task-action.php">
      <input type="hidden" name="action" value="update_progress">
      <input type="hidden" name="task_id" value="<?= (int) $t['id'] ?>">
      <input type="hidden" name="redirect" value="staff.php">
      <div class="mfield"><label>Progress: <span class="progress-out"><?= (int) $t['progress'] ?>%</span></label>
        <input type="range" name="progress" min="0" max="100" step="5" value="<?= (int) $t['progress'] ?>"
               oninput="this.closest('.mfield').querySelector('.progress-out').textContent = this.value + '%'">
      </div>
      <div class="form-note">Set to 100% to mark the task as completed.</div>
      <div class="modal-actions">
        <button type="button" class="abtn" data-modal-close>Cancel</button>
        <button type="submit" class="abtn abtn-primary">Save Progress</button>
      </div>
    </form>
  </div>
</div>
<?php endforeach; ?>

<script>
  // Opening "Assign Task" from a staff row pre-selects that person; from the header button it clears it.
  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-modal-open="assign-task"]');
    if (!opener) return;
    var select = document.getElementById('assign-staff-select');
    if (select) select.value = opener.getAttribute('data-assign-staff') || '';
  });
</script>