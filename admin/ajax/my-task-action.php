<?php
/**
 * Lets a signed-in staff member update THEIR OWN task progress.
 * (ajax/task-action.php stays Admin-only because it can assign tasks to anyone.)
 */
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

$me = current_admin();
$action = $_POST['action'] ?? '';
$taskId = (int) ($_POST['task_id'] ?? 0);
$redirect = preg_match('/^[a-zA-Z0-9_\-\.\/\?=&]+$/', $_POST['redirect'] ?? '') ? $_POST['redirect'] : 'my-dashboard.php';

if ($action === 'update_progress' && $taskId) {
    // the task must belong to the signed-in user — staff can never touch someone else's work
    $st = $pdo->prepare('SELECT status FROM staff_tasks WHERE id = ? AND staff_id = ?');
    $st->execute([$taskId, $me['id']]);
    $task = $st->fetch();

    if (!$task) {
        admin_flash_set('error', 'That task was not found in your list.');
    } elseif ($task['status'] === 'completed') {
        admin_flash_set('error', 'This task is already completed. Ask an admin if it needs to be reopened.');
    } else {
        $progress = max(0, min(100, (int) ($_POST['progress'] ?? 0)));
        $status = $progress >= 100 ? 'completed' : ($progress > 0 ? 'in_progress' : 'assigned');
        $pdo->prepare('UPDATE staff_tasks SET progress = ?, status = ? WHERE id = ? AND staff_id = ?')
            ->execute([$progress, $status, $taskId, $me['id']]);
        admin_flash_set('success', $status === 'completed' ? 'Great work — task marked as completed.' : 'Progress saved (' . $progress . '%).');
    }
} else {
    admin_flash_set('error', 'Nothing was updated.');
}

header('Location: ../' . ltrim(str_replace('..', '', $redirect), '/')); // handlers live in admin/ajax/, pages in admin/
exit;
