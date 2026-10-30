<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin_login();

// ---- CV download (the Download button links to applicants.php?download=ID, so no extra file is needed) ----
if (isset($_GET['download'])) {
    $stmt = $pdo->prepare('SELECT * FROM job_applications WHERE id = ?');
    $stmt->execute([(int) $_GET['download']]);
    $row = $stmt->fetch();

    $root = realpath(__DIR__ . '/..');
    $candidates = [];
    if ($row && !empty($row['cv_path'])) {
        $candidates[] = $root . '/' . ltrim($row['cv_path'], '/\\');
    }
    if ($row && !empty($row['cv_filename'])) {
        $fn = basename($row['cv_filename']); // never trust a path from the database
        foreach (['uploads/resumes', 'uploads/cv', 'uploads/cvs', 'uploads/resume', 'uploads/applications', 'uploads/careers', 'uploads', 'assets/uploads', 'cv'] as $d) {
            $candidates[] = "$root/$d/$fn";
        }
    }

    $file = null;
    foreach ($candidates as $c) {
        $real = realpath($c);
        if ($real && is_file($real) && strpos($real, $root . DIRECTORY_SEPARATOR) === 0) { $file = $real; break; }
    }

    $ext = $file ? strtolower(pathinfo($file, PATHINFO_EXTENSION)) : '';
    if (!$file || !in_array($ext, ['pdf', 'doc', 'docx'], true)) {
        http_response_code(404);
        die('CV file not found on the server. Check that the upload folder still contains it.');
    }

    $types = ['pdf' => 'application/pdf', 'doc' => 'application/msword',
              'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    $name = $row['cv_original_name'] ?? '';
    if ($name === '') $name = $row['cv_filename'] ?? '';
    if ($name === '') $name = preg_replace('/[^\w ]+/', '', $row['name']) . ' CV.' . $ext;
    $name = preg_replace('/[^\w.\- ]+/', '_', $name);

    header('Content-Type: ' . $types[$ext]);
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . filesize($file));
    header('X-Content-Type-Options: nosniff');
    readfile($file);
    exit;
}

$active_page = 'applicants';
$page_title = 'Applicants';

$applicants = $pdo->query("SELECT * FROM job_applications ORDER BY created_at DESC LIMIT 200")->fetchAll();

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
        <td><?= htmlspecialchars((string)($a['email'] ?? '')) ?><br><small><?= htmlspecialchars((string)($a['phone'] ?? '')) ?></small></td>
        <td><?= htmlspecialchars($a['job_position']) ?></td>
        <td style="max-width:240px;"><?php $note = $a['cover_note'] ?? $a['notes'] ?? ''; echo $note ? htmlspecialchars(mb_strimwidth($note, 0, 90, '…')) : '—'; ?></td>
        <td>
          <?php if (!empty($a['cv_path']) || !empty($a['cv_filename'])): ?>
            <a class="abtn abtn-sm" href="applicants.php?download=<?= (int)$a['id'] ?>"><?= admin_icon('download', 14) ?> Download</a>
          <?php else: ?>—<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$applicants): ?><tr><td colspan="6" style="text-align:center;color:#888;">No applications yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/includes/admin-shell-close.php'; ?>