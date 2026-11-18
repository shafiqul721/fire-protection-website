<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin_login();

$me = current_admin();
$myId = (int) $me['id'];

$active_page = 'dashboard';
$page_title = 'My Dashboard';
$successMsg = admin_flash_get('success');
$errorMsg = admin_flash_get('error');

$now = time();
$today = date('Y-m-d');

// ---- My open tasks (the to-do list) ----
$st = $pdo->prepare("
  SELECT st.*, ja.name AS applicant_name, ja.job_position AS applicant_position
  FROM staff_tasks st
  LEFT JOIN job_applications ja ON ja.id = st.related_application_id
  WHERE st.staff_id = ? AND st.status != 'completed'
  ORDER BY st.due_at IS NULL, st.due_at ASC, FIELD(st.priority,'High','Medium','Low')
");
$st->execute([$myId]);
$openTasks = $st->fetchAll();

// ---- Recently completed ----
$st = $pdo->prepare("SELECT * FROM staff_tasks WHERE staff_id = ? AND status = 'completed' ORDER BY created_at DESC LIMIT 5");
$st->execute([$myId]);
$doneTasks = $st->fetchAll();

$st = $pdo->prepare("SELECT COUNT(*) FROM staff_tasks WHERE staff_id = ? AND status = 'completed'");
$st->execute([$myId]);
$doneCount = (int) $st->fetchColumn();

// ---- Stats ----
$inProgress = count(array_filter($openTasks, fn($t) => $t['status'] === 'in_progress'));
$overdue = count(array_filter($openTasks, fn($t) => $t['due_at'] && strtotime($t['due_at']) < $now));
$dueToday = count(array_filter($openTasks, fn($t) => $t['due_at'] && date('Y-m-d', strtotime($t['due_at'])) === $today && strtotime($t['due_at']) >= $now));

// ---- Appointments assigned to me ----
$st = $pdo->prepare("
  SELECT a.*, u.name AS client_name FROM appointments a
  JOIN users u ON u.id = a.user_id
  WHERE a.assigned_staff_id = ? AND a.status = 'confirmed'
  ORDER BY a.created_at ASC LIMIT 6
");
$st->execute([$myId]);
$myAppts = $st->fetchAll();

// ---- Stock alerts (staff can update quantities) ----
$lowStock = $pdo->query("SELECT id, name, stock, reorder_level FROM products WHERE stock <= reorder_level ORDER BY stock ASC LIMIT 5")->fetchAll();

$priorityClass = ['High' => 'status-out', 'Medium' => 'status-low', 'Low' => 'status-ok'];
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$firstName = explode(' ', trim($me['name']))[0];

include __DIR__ . '/includes/admin-head.php';
include __DIR__ . '/includes/admin-shell-open.php';
?>

<div class="admin-page-header">
  <h2><?= $greeting ?>, <?= htmlspecialchars($firstName) ?></h2>
  <div class="actions">
    <a href="inventory.php" class="abtn"><?= admin_icon('inventory', 15) ?> Update Stock</a>
    <a href="appointments.php" class="abtn"><?= admin_icon('appointments', 15) ?> Appointments</a>
  </div>
</div>

<?php if ($successMsg): ?><div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div><?php endif; ?>
<?php if ($errorMsg): ?><div class="alert alert-error"><?= htmlspecialchars($errorMsg) ?></div><?php endif; ?>

<div class="stat-row">
  <div class="stat-card"><h3>My Open Tasks</h3><div class="big"><?= count($openTasks) ?></div><div class="sub">Assigned to me</div></div>
  <div class="stat-card"><h3>In Progress</h3><div class="big"><?= $inProgress ?></div><div class="sub">Started, not finished</div></div>
  <div class="stat-card"><h3>Due Today / Overdue</h3><div class="big"><?= $dueToday ?> / <?= $overdue ?></div><div class="sub <?= $overdue > 0 ? 'warn' : '' ?>"><?= $overdue > 0 ? 'Needs attention' : 'On track' ?></div></div>
  <div class="stat-card"><h3>Completed</h3><div class="big"><?= $doneCount ?></div><div class="sub up">All time</div></div>
</div>

<div class="panel" style="margin-bottom:22px;">
  <h3>My To-Do — Assigned Work</h3>
  <?php if (empty($openTasks)): ?>
    <p class="form-note">You're all caught up — no open tasks assigned to you right now.</p>
  <?php else: foreach ($openTasks as $t):
      $isOverdue = $t['due_at'] && strtotime($t['due_at']) < $now;
      $p = min(99, (int) $t['progress']);
  ?>
    <div class="task-card <?= $isOverdue ? 'overdue' : '' ?>">
      <div class="task-card-head">
        <div>
          <h4><?= htmlspecialchars($t['title']) ?></h4>
          <div class="task-meta">
            <?= htmlspecialchars($t['category']) ?> ·
            <?php if ($t['due_at']): ?>
              <span<?= $isOverdue ? ' style="color:#c0392b;font-weight:600;"' : '' ?>>Due <?= date('M j, Y g:i A', strtotime($t['due_at'])) ?><?= $isOverdue ? ' (overdue)' : '' ?></span>
            <?php else: ?>No due date<?php endif; ?>
          </div>
        </div>
        <div style="display:flex; gap:6px;">
          <span class="status-pill <?= $priorityClass[$t['priority']] ?? 'status-pending' ?>"><?= htmlspecialchars($t['priority']) ?> priority</span>
          <span class="status-pill status-<?= htmlspecialchars($t['status']) ?>"><?= $t['status'] === 'in_progress' ? 'In progress' : 'Assigned' ?></span>
        </div>
      </div>

      <?php if ($t['applicant_name']): ?>
        <div class="task-meta" style="margin-top:8px;">Applicant to screen: <strong><?= htmlspecialchars($t['applicant_name']) ?></strong> (<?= htmlspecialchars($t['applicant_position']) ?>) — <a href="applicants.php" style="color:var(--color-red);">open Applicants</a></div>
      <?php endif; ?>
      <?php if (!empty($t['notes'])): ?><div class="task-notes"><strong>Instructions:</strong> <?= htmlspecialchars($t['notes']) ?></div><?php endif; ?>

      <div class="progress-track"><div class="progress-fill" style="width:<?= (int) $t['progress'] ?>%"></div></div>
      <div class="task-meta" style="margin-top:4px;"><?= (int) $t['progress'] ?>% complete</div>

      <div class="task-actions">
        <form method="POST" action="ajax/my-task-action.php">
          <input type="hidden" name="action" value="update_progress">
          <input type="hidden" name="task_id" value="<?= (int) $t['id'] ?>">
          <input type="hidden" name="redirect" value="my-dashboard.php">
          <input type="range" name="progress" min="0" max="99" step="5" value="<?= $p ?>" oninput="this.nextElementSibling.textContent=this.value+'%'">
          <span class="task-pct"><?= $p ?>%</span>
          <button type="submit" class="abtn abtn-sm">Save Progress</button>
        </form>
        <form method="POST" action="ajax/my-task-action.php" onsubmit="return confirm('Mark this task as completed?');">
          <input type="hidden" name="action" value="update_progress">
          <input type="hidden" name="task_id" value="<?= (int) $t['id'] ?>">
          <input type="hidden" name="progress" value="100">
          <input type="hidden" name="redirect" value="my-dashboard.php">
          <button type="submit" class="abtn abtn-sm abtn-primary">&#10003; Mark Completed</button>
        </form>
      </div>
    </div>
  <?php endforeach; endif; ?>
</div>

<div class="panel-row">
  <div class="panel">
    <h3>My Upcoming Appointments</h3>
    <table>
      <tr><th>Client</th><th>Service</th><th>Date</th></tr>
      <?php if (empty($myAppts)): ?>
        <tr><td colspan="3" class="form-note">No confirmed appointments assigned to you.</td></tr>
      <?php else: foreach ($myAppts as $a): ?>
        <tr>
          <td><?= htmlspecialchars($a['client_name']) ?></td>
          <td><?= htmlspecialchars($a['service_type']) ?><?php if (!empty($a['address'])): ?><br><small style="color:var(--color-text-muted);"><?= htmlspecialchars($a['address']) ?></small><?php endif; ?></td>
          <td><?= date('M j, g:i A', strtotime($a['created_at'])) ?></td>
        </tr>
      <?php endforeach; endif; ?>
    </table>
  </div>
  <div class="panel">
    <h3>Stock Alerts</h3>
    <table>
      <tr><th>Item</th><th>Stock</th><th>Status</th></tr>
      <?php if (empty($lowStock)): ?>
        <tr><td colspan="3" class="form-note">All stock levels healthy.</td></tr>
      <?php else: foreach ($lowStock as $p): ?>
        <tr>
          <td><?= htmlspecialchars($p['name']) ?></td>
          <td><?= (int) $p['stock'] ?></td>
          <td><span class="status-pill <?= (int) $p['stock'] === 0 ? 'status-out' : 'status-low' ?>"><?= (int) $p['stock'] === 0 ? 'Out' : 'Low' ?></span></td>
        </tr>
      <?php endforeach; endif; ?>
    </table>
    <p class="form-note" style="margin-top:10px;">Counted a different quantity? <a href="inventory.php" style="color:var(--color-red);">Update it in Inventory</a>.</p>
  </div>
</div>

<?php if (!empty($doneTasks)): ?>
<div class="panel">
  <h3>Recently Completed</h3>
  <table>
    <tr><th>Task</th><th>Category</th><th>Priority</th></tr>
    <?php foreach ($doneTasks as $t): ?>
      <tr>
        <td><?= htmlspecialchars($t['title']) ?></td>
        <td><?= htmlspecialchars($t['category']) ?></td>
        <td><span class="status-pill status-completed">Completed</span></td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/admin-shell-close.php'; ?>
