<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/config/app.php';

$errors = [];
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $position = trim($_POST['job_position'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($name === '') $errors[] = 'Name is required.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if ($phone === '') $errors[] = 'Phone number is required.';
    if ($position === '') $errors[] = 'Job position is required.';

    $cvFilename = null;
    if (empty($_FILES['cv']) || $_FILES['cv']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Please attach your CV / Resume.';
    } elseif ($_FILES['cv']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'There was a problem uploading your file.';
    } else {
        $file = $_FILES['cv'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, CV_ALLOWED_EXT, true)) {
            $errors[] = 'CV must be a PDF or Word document (.pdf, .doc, .docx).';
        } elseif ($file['size'] > CV_MAX_BYTES) {
            $errors[] = 'CV file is too large. Maximum size is ' . (CV_MAX_BYTES / 1024 / 1024) . 'MB.';
        } else {
            $cvFilename = uniqid('cv_', true) . '.' . $ext;
            $dest = __DIR__ . '/uploads/cv/' . $cvFilename;
            if (!move_uploaded_file($file['tmp_name'], $dest)) {
                $errors[] = 'Could not save the uploaded file. Please try again.';
            }
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO job_applications (name, email, phone, job_position, notes, cv_filename) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$name, $email, $phone, $position, $notes, $cvFilename]);
        header('Location: success.php?type=job');
        exit;
    }
}

$nav_mode = 'full';
$active_page = 'job';
$page_title = 'Job Apply Form';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar">
  <div class="container">
    <h1>Job Apply Form</h1>
    <div class="breadcrumb"><a href="home.php">Home</a><span class="sep">/</span>Job</div>
  </div>
</div>

<section class="section">
  <div class="container" style="max-width:760px;">
    <div class="form-card">
      <?php if ($errors): ?>
        <div class="alert alert-error"><?php foreach ($errors as $e) echo htmlspecialchars($e) . '<br>'; ?></div>
      <?php endif; ?>
      <form method="POST" action="job.php" enctype="multipart/form-data" id="jobForm">
        <div class="field">
          <label>Notes / Apply Now / Description</label>
          <p class="section-sub" style="margin:0;">Tell us a little about yourself and which role you're applying for.</p>
        </div>
        <div class="field-row">
          <div class="field"><label>Name</label><input type="text" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? $user['name']) ?>"></div>
          <div class="field"><label>Email</label><input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? $user['email']) ?>"></div>
        </div>
        <div class="field-row">
          <div class="field"><label>Phone Number</label><input type="tel" name="phone" required value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"></div>
          <div class="field">
            <label>Job Position <span style="font-weight:400; color:var(--color-text-muted);">(optional)</span></label>
            <input type="text" name="job_position" placeholder="e.g. Fire Alarm Technician" value="<?= htmlspecialchars($_POST['job_position'] ?? '') ?>">
          </div>
        </div>
        <div class="field"><label>Job Application Notes</label><textarea name="notes" rows="4"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea></div>

        <div class="field">
          <label>CV / Resume <span style="font-weight:400; color:var(--color-text-muted);">(PDF or Word, max 2MB)</span></label>
          <div class="dropzone" id="dropzone">
            <div class="dz-icon">📄</div>
            <div>Drag &amp; drop your CV here, or <strong>click to browse</strong></div>
            <div class="dz-filename" id="dzFilename"></div>
            <input type="file" name="cv" id="cvInput" accept=".pdf,.doc,.docx" style="display:none;" required>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block" style="margin-top:10px;">Submit / Apply</button>
      </form>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/main.js"></script>
<script>
  const dz = document.getElementById('dropzone');
  const input = document.getElementById('cvInput');
  const filenameEl = document.getElementById('dzFilename');
  const maxBytes = <?= CV_MAX_BYTES ?>;

  dz.addEventListener('click', () => input.click());
  ['dragenter','dragover'].forEach(evt => dz.addEventListener(evt, (e) => { e.preventDefault(); dz.classList.add('dragover'); }));
  ['dragleave','drop'].forEach(evt => dz.addEventListener(evt, (e) => { e.preventDefault(); dz.classList.remove('dragover'); }));
  dz.addEventListener('drop', (e) => {
    if (e.dataTransfer.files.length) {
      input.files = e.dataTransfer.files;
      showFile(input.files[0]);
    }
  });
  input.addEventListener('change', () => { if (input.files.length) showFile(input.files[0]); });

  function showFile(file) {
    const ext = file.name.split('.').pop().toLowerCase();
    if (!['pdf','doc','docx'].includes(ext)) {
      filenameEl.textContent = 'Unsupported file type.';
      filenameEl.style.color = 'var(--color-red)';
      input.value = '';
      return;
    }
    if (file.size > maxBytes) {
      filenameEl.textContent = 'File too large (max 2MB).';
      filenameEl.style.color = 'var(--color-red)';
      input.value = '';
      return;
    }
    filenameEl.style.color = 'var(--color-red)';
    filenameEl.textContent = '✓ ' + file.name + ' (' + (file.size/1024).toFixed(0) + ' KB)';
  }
</script>
</body>
</html>
