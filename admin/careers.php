<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_once __DIR__ . '/includes/ensure-schema.php';
require_admin_login(); // both Admin and Staff can manage careers
ensure_careers_table($pdo);

$active_page = 'careers';
$page_title = 'Careers';
$successMsg = admin_flash_get('success');
$errorMsg = admin_flash_get('error');

$careers = $pdo->query("
  SELECT c.*, u.name AS created_by_name,
         (SELECT COUNT(*) FROM job_applications ja WHERE ja.job_position = c.title) AS applicant_count
  FROM careers c LEFT JOIN users u ON u.id = c.created_by
  ORDER BY c.is_active DESC, c.created_at DESC
")->fetchAll();

$totalCareers = count($careers);
$openCount = count(array_filter($careers, fn($c) => (int) $c['is_active'] === 1));
$closedCount = $totalCareers - $openCount;
$totalApplicants = array_sum(array_map(fn($c) => (int) $c['applicant_count'], $careers));

include __DIR__ . '/includes/admin-head.php';
include __DIR__ . '/includes/admin-shell-open.php';

/** Shared field set for the Add and Edit modals. */
function career_fields(string $p): void { ?>
  <div class="mfield"><label>Job Title</label><input type="text" name="title" id="<?= $p ?>-title" maxlength="150" placeholder="e.g. Fire Safety Technician" required></div>
  <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
    <div class="mfield"><label>Job Type</label>
      <input type="text" name="type" id="<?= $p ?>-type" maxlength="60" list="career-types" placeholder="e.g. Full-Time" required>
    </div>
    <div class="mfield"><label>Salary</label><input type="text" name="salary" id="<?= $p ?>-salary" maxlength="80" placeholder="e.g. RM 2,500 – 3,200 or Negotiable"></div>
  </div>
  <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
    <div class="mfield"><label>Location</label><input type="text" name="location" id="<?= $p ?>-location" maxlength="150" placeholder="e.g. USJ 10, Taipan" required></div>
    <div class="mfield"><label>Duration</label><input type="text" name="duration" id="<?= $p ?>-duration" maxlength="80" placeholder="e.g. Permanent, 6 months"></div>
  </div>
  <div class="mfield"><label>Job Description</label><textarea name="description" id="<?= $p ?>-description" rows="3" maxlength="3000" placeholder="What will this person do?"></textarea></div>
  <div class="mfield"><label>Requirements <span style="text-transform:none; letter-spacing:0; font-weight:400;">(one per line)</span></label>
    <textarea name="requirements" id="<?= $p ?>-requirements" rows="4" maxlength="3000" placeholder="Diploma in Mechanical Engineering&#10;1+ year experience&#10;Own transport"></textarea></div>
<?php } ?>

<div class="admin-page-header">
  <h2>Careers</h2>
  <div class="actions">
    <button class="abtn abtn-primary" data-modal-open="add-career"><?= admin_icon('plus', 15) ?> Add Career</button>
  </div>
</div>

<?php if ($successMsg): ?><div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div><?php endif; ?>
<?php if ($errorMsg): ?><div class="alert alert-error"><?= htmlspecialchars($errorMsg) ?></div><?php endif; ?>

<div class="stat-row">
  <div class="stat-card"><h3>Total Careers</h3><div class="big"><?= $totalCareers ?></div></div>
  <div class="stat-card"><h3>Open (Live on Website)</h3><div class="big"><?= $openCount ?></div></div>
  <div class="stat-card"><h3>Closed (Hidden)</h3><div class="big"><?= $closedCount ?></div></div>
  <div class="stat-card"><h3>Total Applicants</h3><div class="big"><?= $totalApplicants ?></div><div class="sub"><a href="applicants.php" style="color:var(--color-red);">View applicants →</a></div></div>
</div>

<div class="toolbar" data-filter-group data-filter-target="#career-table tbody tr">
  <span class="filter-chip active" data-filter-value="all">All (<?= $totalCareers ?>)</span>
  <span class="filter-chip" data-filter-value="open">Open</span>
  <span class="filter-chip" data-filter-value="closed">Closed</span>
  <input type="search" placeholder="Search title, type or location..." data-search-target="#career-table tbody tr">
</div>

<div class="panel">
  <h3>Job Openings</h3>
  <table id="career-table">
    <thead><tr><th>Position</th><th>Type</th><th>Location</th><th>Duration</th><th>Salary</th><th>Applicants</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($careers as $c): $isOpen = (int) $c['is_active'] === 1; ?>
      <tr data-status="<?= $isOpen ? 'open' : 'closed' ?>">
        <td>
          <strong><?= htmlspecialchars($c['title']) ?></strong>
          <br><small style="color:var(--color-text-muted);">Posted <?= date('M j, Y', strtotime($c['created_at'])) ?><?= $c['created_by_name'] ? ' by ' . htmlspecialchars($c['created_by_name']) : '' ?></small>
        </td>
        <td><?= htmlspecialchars($c['type']) ?></td>
        <td><?= htmlspecialchars($c['location']) ?></td>
        <td><?= htmlspecialchars($c['duration'] ?: '—') ?></td>
        <td><?= htmlspecialchars($c['salary']) ?></td>
        <td><?= (int) $c['applicant_count'] ?></td>
        <td><span class="status-pill <?= $isOpen ? 'status-confirmed' : 'status-closed' ?>"><?= $isOpen ? 'Open' : 'Closed' ?></span></td>
        <td style="white-space:nowrap;">
          <button type="button" class="abtn abtn-sm abtn-primary" data-modal-open="edit-career"
                  data-career="<?= htmlspecialchars(json_encode([
                    'id' => (int) $c['id'], 'title' => $c['title'], 'type' => $c['type'], 'location' => $c['location'],
                    'duration' => $c['duration'], 'salary' => $c['salary'], 'description' => $c['description'] ?? '',
                    'requirements' => $c['requirements'] ?? '',
                  ]), ENT_QUOTES) ?>">Edit</button>
          <form method="POST" action="ajax/careers-action.php" style="display:inline;">
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="career_id" value="<?= (int) $c['id'] ?>">
            <input type="hidden" name="redirect" value="careers.php">
            <button type="submit" class="abtn abtn-sm"><?= $isOpen ? 'Close' : 'Reopen' ?></button>
          </form>
          <form method="POST" action="ajax/careers-action.php" style="display:inline;" id="delete-career-<?= (int) $c['id'] ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="career_id" value="<?= (int) $c['id'] ?>">
            <input type="hidden" name="redirect" value="careers.php">
            <button type="button" class="abtn abtn-sm abtn-danger"
                    onclick="confirmDeleteCareer('delete-career-<?= (int) $c['id'] ?>', <?= htmlspecialchars(json_encode($c['title']), ENT_QUOTES) ?>)">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$careers): ?><tr><td colspan="8" style="text-align:center;color:#888;">No careers yet. Click "Add Career" to post your first opening.</td></tr><?php endif; ?>
    </tbody>
  </table>
  <p class="form-note" style="margin-top:14px;">Open careers appear on the public home page and the Job page. "Close" hides a career without deleting it, so you can reopen it later.</p>
</div>

<datalist id="career-types">
  <option value="Full-Time"><option value="Part-Time"><option value="Contract"><option value="Internship"><option value="Intern / Part-Time">
</datalist>

<?php include __DIR__ . '/includes/admin-shell-close.php'; ?>

<!-- Add Career -->
<div class="modal-overlay" id="modal-add-career">
  <div class="admin-modal">
    <div class="modal-head"><h3>Add Career</h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <form method="POST" action="ajax/careers-action.php">
      <input type="hidden" name="action" value="add">
      <input type="hidden" name="redirect" value="careers.php">
      <?php career_fields('add'); ?>
      <p class="form-note">It goes live on the website straight away. You can close it any time.</p>
      <div class="modal-actions">
        <button type="button" class="abtn" data-modal-close>Cancel</button>
        <button type="submit" class="abtn abtn-primary">Publish Career</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Career (shared, filled from the row's data-career) -->
<div class="modal-overlay" id="modal-edit-career">
  <div class="admin-modal">
    <div class="modal-head"><h3>Edit Career</h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <form method="POST" action="ajax/careers-action.php">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="redirect" value="careers.php">
      <input type="hidden" name="career_id" id="edit-career-id">
      <?php career_fields('edit'); ?>
      <p class="form-note">If you rename a career, applications already received keep the old title.</p>
      <div class="modal-actions">
        <button type="button" class="abtn" data-modal-close>Cancel</button>
        <button type="submit" class="abtn abtn-primary">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<!-- Confirm delete -->
<div class="modal-overlay" id="modal-confirm-delete-career">
  <div class="admin-modal" style="max-width:380px;">
    <div class="modal-head"><h3>Delete Career?</h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <p style="margin:0 0 22px; color:var(--color-text-muted); font-size:14px;">
      Delete <strong id="confirm-career-name">this career</strong>? It disappears from the website for good.
      To hide it temporarily, use <strong>Close</strong> instead.
    </p>
    <div class="modal-actions">
      <button type="button" class="abtn" data-modal-close>Cancel</button>
      <button type="button" class="abtn abtn-danger" id="confirm-career-btn">Yes, Delete It</button>
    </div>
  </div>
</div>

<script>
(function () {
  var pendingForm = null;
  window.confirmDeleteCareer = function (formId, name) {
    pendingForm = formId;
    document.getElementById('confirm-career-name').textContent = name;
    document.getElementById('modal-confirm-delete-career').classList.add('active');
  };
  document.getElementById('confirm-career-btn').addEventListener('click', function () {
    if (pendingForm) document.getElementById(pendingForm).submit();
  });
  document.querySelectorAll('[data-modal-open="edit-career"]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var c = JSON.parse(btn.dataset.career);
      document.getElementById('edit-career-id').value = c.id;
      ['title', 'type', 'salary', 'location', 'duration', 'description', 'requirements'].forEach(function (k) {
        document.getElementById('edit-' + k).value = c[k] || '';
      });
    });
  });
})();
</script>
