<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();
require_admin_role(); // staff use my-task-action.php instead 

$action = $_POST['action'] ?? '';
$redirect = preg_match('/^[a-zA-Z0-9_\-\.\/\?=&]+$/', $_POST['redirect'] ?? '') ? $_POST['redirect'] : 'staff.php';

if ($action === 'assign') {
    $staffId = (int) ($_POST['staff_id'] ?? 0);
    $category = $_POST['category'] ?? 'Field Service / Inspection';
    $title = trim($_POST['title'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $dueAt = $_POST['due_at'] ?? null;
    $priority = in_array($_POST['priority'] ?? '', ['Low', 'Medium', 'High'], true) ? $_POST['priority'] : 'Medium';
    $applicationId = !empty($_POST['related_application_id']) ? (int) $_POST['related_application_id'] : null;

    $dueTs = $dueAt ? strtotime($dueAt) : false;
    if ($dueAt && ($dueTs === false || $dueTs < time() - 60)) {
        admin_flash_set('error', 'The due date has already passed. Please choose a date and time in the future.');
    } elseif ($staffId && $title !== '') {
        $stmt = $pdo->prepare('INSERT INTO staff_tasks (staff_id, category, title, notes, related_application_id, due_at, priority) VALUES (?,?,?,?,?,?,?)');
        $stmt->execute([$staffId, $category, $title, $notes, $applicationId, $dueAt ?: null, $priority]);
        admin_flash_set('success', 'Task assigned.');
    }
} elseif ($action === 'update_progress') {
    $taskId = (int) ($_POST['task_id'] ?? 0);
    $progress = max(0, min(100, (int) ($_POST['progress'] ?? 0)));
    $status = $progress >= 100 ? 'completed' : ($progress > 0 ? 'in_progress' : 'assigned');
    $stmt = $pdo->prepare('UPDATE staff_tasks SET progress = ?, status = ? WHERE id = ?');
    $stmt->execute([$progress, $status, $taskId]);
    admin_flash_set('success', $status === 'completed' ? 'Task marked as completed.' : 'Task progress updated.');
}

header('Location: ../' . ltrim(str_replace('..', '', $redirect), '/')); // handlers live in admin/ajax/, pages in admin/
exit;