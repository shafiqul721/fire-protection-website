<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

$action = $_POST['action'] ?? '';

// Redirect target. This file lives in admin/ajax/, so the default must go UP one folder.
$redirect = $_POST['redirect'] ?? '';
if (
    !preg_match('/^[a-zA-Z0-9_\-\.\/\?=&]+$/', $redirect) ||
    str_starts_with($redirect, '//')
) {
    $redirect = '../staff.php';
}
// A bare "staff.php" would resolve to admin/ajax/staff.php (this file) and loop / 404.
if (strpos($redirect, '/') === false) {
    $redirect = '../' . $redirect;
}

if ($action === 'add_staff') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = in_array($_POST['role'] ?? '', ['staff', 'admin'], true) ? $_POST['role'] : 'staff';

    if ($name !== '' && $email !== '' && strlen($password) >= 6) {
        $exists = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $exists->execute([$email]);
        if (!$exists->fetch()) {
            $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
            admin_flash_set('success', 'Staff account created.');
        } else {
            admin_flash_set('error', 'An account with that email already exists.');
        }
    } else {
        admin_flash_set('error', 'Please fill in all fields (password min. 6 characters).');
    }

} elseif ($action === 'assign_task') {
    // Field names below match the staff_tasks columns. Make sure the <input name="..."> values
    // in the Assign Task form in admin/staff.php are the same.
    $categories = ['Field Service / Inspection', 'ATS Applicant Screening', 'Project Installation'];
    $priorities = ['Low', 'Medium', 'High'];

    $staffId  = (int) ($_POST['staff_id'] ?? 0);
    $category = $_POST['category'] ?? '';
    $title    = trim($_POST['title'] ?? '');
    $notes    = trim($_POST['notes'] ?? '');
    $priority = in_array($_POST['priority'] ?? '', $priorities, true) ? $_POST['priority'] : 'Medium';

    $appId  = ctype_digit((string) ($_POST['related_application_id'] ?? '')) ? (int) $_POST['related_application_id'] : null;
    $apptId = ctype_digit((string) ($_POST['related_appointment_id'] ?? '')) ? (int) $_POST['related_appointment_id'] : null;

    $dueAt = null;
    if (!empty($_POST['due_at'])) {
        $ts = strtotime(str_replace('T', ' ', $_POST['due_at']));
        if ($ts !== false) {
            $dueAt = date('Y-m-d H:i:s', $ts);
        }
    }

    $staffCheck = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role IN ('staff','admin')");
    $staffCheck->execute([$staffId]);

    if ($title === '' || !in_array($category, $categories, true) || !$staffCheck->fetch()) {
        admin_flash_set('error', 'Please choose a staff member, a category and enter a task title.');
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO staff_tasks
               (staff_id, category, title, notes, related_application_id, related_appointment_id, due_at, priority)
             VALUES (?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            $staffId, $category, $title, $notes !== '' ? $notes : null,
            $appId, $apptId, $dueAt, $priority,
        ]);
        admin_flash_set('success', 'Task assigned.');
    }
}

header('Location: ' . $redirect);
exit;
