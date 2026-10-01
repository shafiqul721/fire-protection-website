<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin_login();
 
$active_page = 'applicants';
$page_title = 'Applicants';
 
$applicants = $pdo->query("
  SELECT id, name, email, phone, job_position, cover_note, cv_path, cv_original_name, created_at
  FROM job_applications
  ORDER BY created_at DESC LIMIT 200
")->fetchAll();
 
include __DIR__ . '/includes/admin-head.php';
include __DIR__ . '/includes/admin-shell-open.php';
?>
 
<div class="admin-page-header">
  <h2>Job Applicants</h2>
</div>
 
<div class="toolbar">
  <input type="search" placeholder="Search name, email or position..." data-search-target="#applicant-table tbody tr">
</div>
 
<div class="panel">
  <table id="applicant-table">
    <tr><th>Applied</th><th>Name</th><th>Contact</th><th>Position</th><th>Cover Note</th><th>CV</th></tr>
    <tbody>
    <?php foreach ($applicants as $a): ?>
      <tr>
        <td><?= date('M j, g:i A', strtotime($a['created_at'])) ?></td>
        <td><?= htmlspecialchars($a['name']) ?></td>
        <td><?= htmlspecialchars((string)$a['email']) ?><br><small><?= htmlspecialchars((string)$a['phone']) ?></small></td>
        <td><?= htmlspecialchars($a['job_position']) ?></td>
        <td style="max-width:240px;"><?= $a['cover_note'] ? htmlspecialchars(mb_strimwidth($a['cover_note'], 0, 90, '…')) : '—' ?></td>
        <td>
          <?php if ($a['cv_path']): ?>
            <a class="abtn abtn-sm" href="download-cv.php?id=<?= (int)$a['id'] ?>"><?= admin_icon('download', 14) ?> Download</a>
          <?php else: ?>—<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$applicants): ?><tr><td colspan="6" style="text-align:center;color:#888;">No applications yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
 
<?php include __DIR__ . '/includes/admin-shell-close.php'; ?>
 
