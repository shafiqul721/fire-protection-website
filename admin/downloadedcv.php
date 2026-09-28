<?php
// Serves an applicant's CV only to logged-in admin/staff.
require_once __DIR__ . '/includes/admin-auth.php';
require_admin_login();
 
$stmt = $pdo->prepare('SELECT cv_path, cv_original_name, name FROM job_applications WHERE id = ?');
$stmt->execute([(int)($_GET['id'] ?? 0)]);
$row = $stmt->fetch();
 
// only ever serve files inside uploads/resumes
$dir = realpath(__DIR__ . '/../uploads/resumes');
$file = $row && $row['cv_path'] ? realpath(__DIR__ . '/../' . $row['cv_path']) : false;
if (!$file || !$dir || strpos($file, $dir . DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) {
    http_response_code(404);
    die('CV not found.');
}
 
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$types = ['pdf' => 'application/pdf', 'doc' => 'application/msword',
          'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
$download = preg_replace('/[^\w.\- ]+/', '_', $row['cv_original_name'] ?: ($row['name'] . '-CV.' . $ext));
 
header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
header('Content-Disposition: attachment; filename="' . $download . '"');
header('Content-Length: ' . filesize($file));
header('X-Content-Type-Options: nosniff');
readfile($file);
 
