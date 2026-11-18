<?php
/**
 * resume.php — public "Apply / Submit your CV" page.
 * Place at the site root (next to index.php, config/, admin/).
 * Saves the applicant's details into `job_applications` and the CV into uploads/resumes/.
 * Run admin/database/module4_resume_migration.sql once before using.
 */
session_start();
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';
 
const CV_MAX_BYTES = 5 * 1024 * 1024; // 5 MB
const CV_ALLOWED = [
    'pdf'  => ['application/pdf'],
    'doc'  => ['application/msword', 'application/octet-stream'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
];
$POSITIONS = [];
try {
    $POSITIONS = $pdo->query("SELECT title FROM careers WHERE is_active = 1 ORDER BY title")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {}
if (!$POSITIONS) {
    $POSITIONS = ['Fire Safety Engineer', 'Field Service Technician', 'Installation Technician', 'Sales Executive', 'Administrative Assistant'];
}
$POSITIONS[] = 'Other';
$preselect = trim($_GET['position'] ?? '');
if (empty($_SESSION['resume_csrf'])) {
    $_SESSION['resume_csrf'] = bin2hex(random_bytes(32));
}
 
function json_out(int $code, array $data): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['resume_csrf'], $_POST['csrf'] ?? '')) {
        json_out(403, ['ok' => false, 'error' => 'Session expired. Please refresh the page and try again.']);
    }
 
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $note     = trim($_POST['cover_note'] ?? '');
 
    $errors = [];
    if ($msg = name_error($name, 'full name')) $errors['name'] = $msg;
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $errors['email'] = 'Please enter a valid email address.';
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) $errors['phone'] = 'Please enter a valid phone number.';
    if (!in_array($position, $POSITIONS, true)) $errors['position'] = 'Please choose a position.';
    if (mb_strlen($note) > 2000) $errors['cover_note'] = 'Note is too long (max 2000 characters).';
 
    // ---- CV validation ----
    $file = $_FILES['cv'] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        $errors['cv'] = 'Please attach your CV.';
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['cv'] = ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE)
            ? 'That file is too large (max 5 MB).' : 'Upload failed. Please try again.';
    } else {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if ($file['size'] > CV_MAX_BYTES) {
            $errors['cv'] = 'That file is too large (max 5 MB).';
        } elseif (!isset(CV_ALLOWED[$ext]) || !in_array($mime, CV_ALLOWED[$ext], true)) {
            $errors['cv'] = 'Only PDF, DOC or DOCX files are accepted.';
        }
    }
 
    if ($errors) json_out(422, ['ok' => false, 'errors' => $errors]);
 
    // ---- Store file with a random name (never trust the client's filename) ----
    $dir = __DIR__ . '/uploads/resumes';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        json_out(500, ['ok' => false, 'error' => 'Server could not save your file. Please contact us.']);
    }
    $stored = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], "$dir/$stored")) {
        json_out(500, ['ok' => false, 'error' => 'Server could not save your file. Please contact us.']);
    }
 
    $origName = mb_substr(preg_replace('/[^\w.\- ]+/u', '_', basename($file['name'])), 0, 200);
    try {
        $pdo->prepare('INSERT INTO job_applications (name, email, phone, job_position, cover_note, cv_path, cv_original_name)
                       VALUES (?,?,?,?,?,?,?)')
            ->execute([$name, $email, $phone, $position, $note ?: null, "uploads/resumes/$stored", $origName]);
    } catch (PDOException $e) {
        @unlink("$dir/$stored");
        error_log('resume.php insert failed: ' . $e->getMessage());
        json_out(500, ['ok' => false, 'error' => 'Could not save your application. Please try again later.']);
    }
 
    $_SESSION['resume_csrf'] = bin2hex(random_bytes(32));
    json_out(200, ['ok' => true, 'csrf' => $_SESSION['resume_csrf']]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Careers — Submit Your CV | <?= htmlspecialchars(defined('SITE_NAME') ? SITE_NAME : 'KAISER Fire Protection') ?></title>
<style>
  :root { --fire:#d62828; --ember:#f77f00; --char:#1f2328; --line:#dfe2e6; --bg:#f6f7f9; }
  * { box-sizing:border-box; }
  body { margin:0; font-family:Inter,system-ui,sans-serif; background:var(--bg); color:var(--char); }
  .wrap { max-width:640px; margin:40px auto; padding:0 16px; }
  .card { background:#fff; border-radius:12px; padding:28px; box-shadow:0 2px 12px rgba(0,0,0,.06); }
  h1 { margin:0 0 4px; font-size:1.6rem; } .sub { margin:0 0 22px; color:#666; }
  label { display:block; font-weight:600; font-size:.9rem; margin:14px 0 6px; }
  input[type=text], input[type=email], input[type=tel], select, textarea {
    width:100%; padding:10px 12px; border:1px solid var(--line); border-radius:8px; font:inherit; }
  input:focus, select:focus, textarea:focus { outline:2px solid var(--ember); border-color:transparent; }
  .row { display:grid; grid-template-columns:1fr 1fr; gap:14px; } @media(max-width:520px){ .row{grid-template-columns:1fr;} }
  #drop { border:2px dashed #b9bec5; border-radius:10px; padding:28px 16px; text-align:center; cursor:pointer; transition:.15s; background:#fafbfc; }
  #drop.over { border-color:var(--fire); background:#fff3f3; }
  #drop.has-file { border-style:solid; border-color:#2e9e5b; background:#f2fbf5; }
  #drop strong { color:var(--fire); } #drop small { display:block; margin-top:6px; color:#777; }
  #file-name { margin-top:8px; font-weight:600; } #remove { color:var(--fire); cursor:pointer; margin-left:8px; font-weight:400; text-decoration:underline; }
  .err { color:var(--fire); font-size:.82rem; margin-top:4px; min-height:1em; }
  button[type=submit] { margin-top:20px; width:100%; padding:12px; background:var(--fire); color:#fff; border:0; border-radius:8px; font-size:1rem; font-weight:600; cursor:pointer; }
  button[disabled] { opacity:.6; cursor:wait; }
  .alert { padding:12px 14px; border-radius:8px; margin-bottom:16px; display:none; }
  .alert.error { background:#fdecec; color:#9b1c1c; display:block; }
  .success { text-align:center; padding:30px 10px; display:none; } .success h2 { color:#2e9e5b; }
  .hp { position:absolute; left:-9999px; }
</style>
</head>
<body>
<div class="wrap"><div class="card">
  <div id="form-area">
    <h1>Join our team</h1>
    <p class="sub">Tell us about yourself and drop in your CV — we'll be in touch.</p>
    <div id="alert" class="alert" role="alert"></div>
 
    <form id="resume-form" novalidate>
      <input type="hidden" name="csrf" id="csrf" value="<?= htmlspecialchars($_SESSION['resume_csrf']) ?>">
 
      <label for="name">Full name</label>
      <input type="text" id="name" name="name" maxlength="60" data-name-field required autocomplete="name">
      <div class="err" data-for="name"></div>
 
      <div class="row">
        <div><label for="email">Email</label>
          <input type="email" id="email" name="email" maxlength="150" required autocomplete="email">
          <div class="err" data-for="email"></div></div>
        <div><label for="phone">Phone</label>
          <input type="tel" id="phone" name="phone" maxlength="20" required autocomplete="tel">
          <div class="err" data-for="phone"></div></div>
      </div>
 
      <label for="position">Position applying for</label>
      <select id="position" name="position" required>
        <option value="">— Select —</option>
        <?php foreach ($POSITIONS as $p): ?><option><?= htmlspecialchars($p) ?></option><?php endforeach; ?>
      </select>
      <div class="err" data-for="position"></div>
 
      <label for="cover_note">Cover note <span style="font-weight:400;color:#888">(optional)</span></label>
      <textarea id="cover_note" name="cover_note" rows="4" maxlength="2000"></textarea>
      <div class="err" data-for="cover_note"></div>
 
      <label>Your CV</label>
      <div id="drop" tabindex="0" role="button" aria-label="Upload CV">
        <div><strong>Drag &amp; drop</strong> your CV here, or click to browse</div>
        <small>PDF, DOC or DOCX · max 5 MB</small>
        <div id="file-name"></div>
      </div>
      <input type="file" id="cv" name="cv" accept=".pdf,.doc,.docx" hidden>
      <div class="err" data-for="cv"></div>
 
      <button type="submit" id="submit">Submit application</button>
    </form>
  </div>
 
  <div class="success" id="success">
    <h2>Application received ✔</h2>
    <p>Thank you! Our team will review your CV and contact you soon.</p>
    <p><a href="index.php">Back to home</a></p>
  </div>
</div></div>
 
<script>
(() => {
  const MAX = 5 * 1024 * 1024, OK_EXT = ['pdf', 'doc', 'docx'];
  const form = document.getElementById('resume-form'), drop = document.getElementById('drop');
  const input = document.getElementById('cv'), fileName = document.getElementById('file-name');
  const alertBox = document.getElementById('alert'), btn = document.getElementById('submit');
  let cvFile = null;
 
  const setErr = (k, m) => { const el = document.querySelector(`[data-for="${k}"]`); if (el) el.textContent = m || ''; };
  const clearErrs = () => { document.querySelectorAll('.err').forEach(e => e.textContent = ''); alertBox.className = 'alert'; };
 
  function setFile(f) {
    setErr('cv', '');
    if (!f) { cvFile = null; drop.classList.remove('has-file'); fileName.textContent = ''; input.value = ''; return; }
    const ext = f.name.split('.').pop().toLowerCase();
    if (!OK_EXT.includes(ext)) return setErr('cv', 'Only PDF, DOC or DOCX files are accepted.');
    if (f.size > MAX) return setErr('cv', 'That file is too large (max 5 MB).');
    cvFile = f; drop.classList.add('has-file');
    fileName.innerHTML = '';
    fileName.append(`${f.name} (${(f.size / 1024).toFixed(0)} KB)`);
    const rm = Object.assign(document.createElement('span'), { id: 'remove', textContent: 'remove' });
    rm.onclick = e => { e.stopPropagation(); setFile(null); };
    fileName.append(rm);
  }
 
  drop.addEventListener('click', () => input.click());
  drop.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); } });
  input.addEventListener('change', () => setFile(input.files[0]));
  ['dragenter', 'dragover'].forEach(t => drop.addEventListener(t, e => { e.preventDefault(); drop.classList.add('over'); }));
  ['dragleave', 'drop'].forEach(t => drop.addEventListener(t, e => { e.preventDefault(); drop.classList.remove('over'); }));
  drop.addEventListener('drop', e => { if (e.dataTransfer.files.length) setFile(e.dataTransfer.files[0]); });
  // stop the browser opening a file dropped outside the zone
  ['dragover', 'drop'].forEach(t => window.addEventListener(t, e => e.preventDefault()));
 
  form.addEventListener('submit', async e => {
    e.preventDefault(); clearErrs();
    let bad = false;
    for (const f of ['name', 'email', 'phone', 'position']) if (!form[f].value.trim()) { setErr(f, 'This field is required.'); bad = true; }
    if (!cvFile) { setErr('cv', 'Please attach your CV.'); bad = true; }
    if (bad) return;
 
    const fd = new FormData(form);
    fd.set('cv', cvFile);
    btn.disabled = true; btn.textContent = 'Uploading…';
    try {
      const res = await fetch('resume.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.ok) {
        document.getElementById('form-area').style.display = 'none';
        document.getElementById('success').style.display = 'block';
        return;
      }
      if (data.errors) Object.entries(data.errors).forEach(([k, m]) => setErr(k, m));
      else { alertBox.textContent = data.error || 'Something went wrong.'; alertBox.className = 'alert error'; }
    } catch (err) {
      alertBox.textContent = 'Network error. Please try again.'; alertBox.className = 'alert error';
    }
    btn.disabled = false; btn.textContent = 'Submit application';
  });
})();
</script>
</body>
</html>