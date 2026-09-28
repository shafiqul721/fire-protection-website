<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/config/app.php';

$errors = [];   // field_name => message, keyed so we can show inline messages
$user = current_user();

// Current job openings — edit this array to add/remove listings.
$openings = [
    [
        'title' => 'Admin & Accounts Assistant',
        'type' => 'Intern / Part-Time',
        'company' => 'Kaiser Asage Sdn Bhd — Fire Protection System',
        'location' => 'USJ 10, Taipan',
        'salary' => 'Negotiable',
        'duration' => '6 months',
        'start' => 'ASAP (preferably August 2026)',
        'requirements' => [
            'Interested in Admin / Account work',
            'Available for Intern or Part-Time placement',
            'Willing to train alongside existing Account staff before maternity cover begins',
        ],
    ],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $position = trim($_POST['job_position'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($name === '') {
        $errors['name'] = 'Please enter your full name.';
    } elseif (mb_strlen($name) < 2) {
        $errors['name'] = 'Name looks too short.';
    }

    if ($email === '') {
        $errors['email'] = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'That email address doesn\'t look valid.';
    }

    if ($phone === '') {
        $errors['phone'] = 'Please enter a phone number.';
    } elseif (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
        $errors['phone'] = 'Please enter a valid phone number (digits only, 7–20 characters).';
    }

    if ($position === '') {
        $errors['job_position'] = 'Please enter or select the job position you\'re applying for.';
    }

    $cvFilename = null;
    if (empty($_FILES['cv']) || $_FILES['cv']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors['cv'] = 'Please attach your CV / Resume.';
    } elseif ($_FILES['cv']['error'] !== UPLOAD_ERR_OK) {
        $errors['cv'] = 'There was a problem uploading your file. Please try again.';
    } else {
        $file = $_FILES['cv'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, CV_ALLOWED_EXT, true)) {
            $errors['cv'] = 'CV must be a PDF or Word document (.pdf, .doc, .docx).';
        } elseif ($file['size'] > CV_MAX_BYTES) {
            $errors['cv'] = 'CV file is too large. Maximum size is ' . (CV_MAX_BYTES / 1024 / 1024) . 'MB.';
        } else {
            $cvFilename = uniqid('cv_', true) . '.' . $ext;
            $dest = __DIR__ . '/uploads/cv/' . $cvFilename;
            if (!move_uploaded_file($file['tmp_name'], $dest)) {
                $errors['cv'] = 'Could not save the uploaded file. Please try again.';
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

// Small helper to keep the form markup below readable.
function field_error($errors, $key) {
    if (isset($errors[$key])) {
        echo '<div class="field-error-msg">⚠ ' . htmlspecialchars($errors[$key]) . '</div>';
    }
}
function field_class($errors, $key) {
    return isset($errors[$key]) ? 'has-error' : '';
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

    <!-- Current Openings -->
    <div class="openings-list">
      <h2 style="font-size:20px; margin-bottom:16px;">Current Openings</h2>
      <?php foreach ($openings as $job): ?>
        <div class="opening-card">
          <div class="opening-head">
            <div>
              <h3><?= htmlspecialchars($job['title']) ?></h3>
              <span class="opening-badge"><?= htmlspecialchars($job['type']) ?></span>
            </div>
            <button type="button" class="btn btn-accent btn-sm apply-btn" data-position="<?= htmlspecialchars($job['title'] . ' (' . $job['type'] . ')') ?>">Apply Now</button>
          </div>
          <p class="section-sub" style="margin:10px 0 14px;"><?= htmlspecialchars($job['company']) ?></p>
          <div class="opening-meta">
            <div><strong>Location:</strong> <?= htmlspecialchars($job['location']) ?></div>
            <div><strong>Salary:</strong> <?= htmlspecialchars($job['salary']) ?></div>
            <div><strong>Duration:</strong> <?= htmlspecialchars($job['duration']) ?></div>
            <div><strong>Start:</strong> <?= htmlspecialchars($job['start']) ?></div>
          </div>
          <p style="font-weight:600; font-size:13.5px; margin:14px 0 6px;">We're looking for candidates who are:</p>
          <ul style="list-style:disc; padding-left:20px;">
            <?php foreach ($job['requirements'] as $req): ?>
              <li style="margin-bottom:4px; font-size:14px; color:var(--color-text-muted);"><?= htmlspecialchars($req) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="form-card" id="applyForm">
      <?php if ($errors): ?>
        <div class="alert alert-error">Please fix the highlighted field<?= count($errors) > 1 ? 's' : '' ?> below before submitting.</div>
      <?php endif; ?>
      <form method="POST" action="job.php" enctype="multipart/form-data" id="jobForm" novalidate>
        <div class="field">
          <label>Notes / Apply Now / Description</label>
          <p class="section-sub" style="margin:0;">Tell us a little about yourself and which role you're applying for.</p>
        </div>
        <div class="field-row">
          <div class="field">
            <label>Name</label>
            <input type="text" name="name" class="<?= field_class($errors, 'name') ?>" value="<?= htmlspecialchars($_POST['name'] ?? $user['name']) ?>">
            <?php field_error($errors, 'name'); ?>
          </div>
          <div class="field">
            <label>Email</label>
            <input type="email" name="email" class="<?= field_class($errors, 'email') ?>" value="<?= htmlspecialchars($_POST['email'] ?? $user['email']) ?>">
            <?php field_error($errors, 'email'); ?>
          </div>
        </div>
        <div class="field-row">
          <div class="field">
            <label>Phone Number</label>
            <input type="tel" name="phone" class="<?= field_class($errors, 'phone') ?>" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
            <?php field_error($errors, 'phone'); ?>
          </div>
          <div class="field">
            <label>Job Position</label>
            <input type="text" name="job_position" id="job_position" class="<?= field_class($errors, 'job_position') ?>" placeholder="e.g. Admin & Accounts Assistant (Intern / Part-Time)" value="<?= htmlspecialchars($_POST['job_position'] ?? '') ?>">
            <?php field_error($errors, 'job_position'); ?>
          </div>
        </div>
        <div class="field"><label>Job Application Notes</label><textarea name="notes" rows="4"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea></div>

        <div class="field">
          <label>CV / Resume <span style="font-weight:400; color:var(--color-text-muted);">(PDF or Word, max 2MB)</span></label>
          <div class="dropzone <?= field_class($errors, 'cv') ?>" id="dropzone">
            <div class="dz-icon">📄</div>
            <div>Drag &amp; drop your CV here, or <strong>click to browse</strong></div>
            <div class="dz-filename" id="dzFilename"></div>
            <input type="file" name="cv" id="cvInput" accept=".pdf,.doc,.docx" style="display:none;">
          </div>
          <?php field_error($errors, 'cv'); ?>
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
  let cvValid = false;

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
      filenameEl.textContent = '⚠ Unsupported file type. Use PDF, DOC or DOCX.';
      filenameEl.style.color = 'var(--color-red)';
      dz.classList.add('has-error');
      cvValid = false;
      input.value = '';
      return;
    }
    if (file.size > maxBytes) {
      filenameEl.textContent = '⚠ File too large (max 2MB).';
      filenameEl.style.color = 'var(--color-red)';
      dz.classList.add('has-error');
      cvValid = false;
      input.value = '';
      return;
    }
    dz.classList.remove('has-error');
    cvValid = true;
    filenameEl.style.color = 'var(--color-red)';
    filenameEl.textContent = '✓ ' + file.name + ' (' + (file.size/1024).toFixed(0) + ' KB)';
  }

  // "Apply Now" on a job listing scrolls to the form and pre-fills the position.
  document.querySelectorAll('.apply-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.getElementById('job_position').value = btn.dataset.position;
      document.getElementById('applyForm').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });

  // Client-side validation: show inline messages before the form ever hits the server.
  const form = document.getElementById('jobForm');
  const rules = {
    name: (v) => v.trim().length >= 2 ? '' : 'Please enter your full name.',
    email: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()) ? '' : "That email address doesn't look valid.",
    phone: (v) => /^[0-9+\-\s()]{7,20}$/.test(v.trim()) ? '' : 'Please enter a valid phone number.',
    job_position: (v) => v.trim().length > 0 ? '' : "Please enter or select the job position you're applying for.",
  };

  function setFieldError(fieldEl, message) {
    const wrap = fieldEl.closest('.field');
    let msgEl = wrap.querySelector('.field-error-msg');
    if (message) {
      fieldEl.classList.add('has-error');
      if (!msgEl) {
        msgEl = document.createElement('div');
        msgEl.className = 'field-error-msg';
        wrap.appendChild(msgEl);
      }
      msgEl.textContent = '⚠ ' + message;
    } else {
      fieldEl.classList.remove('has-error');
      if (msgEl) msgEl.remove();
    }
  }

  Object.keys(rules).forEach(name => {
    const el = form.elements[name];
    if (!el) return;
    el.addEventListener('blur', () => setFieldError(el, rules[name](el.value)));
  });

  form.addEventListener('submit', (e) => {
    let hasError = false;
    Object.keys(rules).forEach(name => {
      const el = form.elements[name];
      if (!el) return;
      const msg = rules[name](el.value);
      setFieldError(el, msg);
      if (msg) hasError = true;
    });
    if (!input.files.length || !cvValid) {
      filenameEl.textContent = filenameEl.textContent || '⚠ Please attach your CV / Resume.';
      filenameEl.style.color = 'var(--color-red)';
      dz.classList.add('has-error');
      hasError = true;
    }
    if (hasError) {
      e.preventDefault();
      form.querySelector('.has-error')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });
</script>
</body>
</html>