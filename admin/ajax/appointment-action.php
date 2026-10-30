<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

$id = (int) ($_POST['appointment_id'] ?? 0);
$action = $_POST['action'] ?? '';
$assignedStaffId = !empty($_POST['assigned_staff_id']) ? (int) $_POST['assigned_staff_id'] : null;
$redirect = preg_match('/^[a-zA-Z0-9_\-\.\/\?=&]+$/', $_POST['redirect'] ?? '') ? $_POST['redirect'] : 'appointments.php';
$back = '../' . ltrim(str_replace('..', '', $redirect), '/'); // handlers live in admin/ajax/, pages in admin/

if ($id && in_array($action, ['confirm', 'decline', 'assign', 'complete'], true)) {
    // confirming or changing the assignment always needs a staff member
    if (in_array($action, ['confirm', 'assign'], true) && !$assignedStaffId) {
        admin_flash_set('error', 'Please choose a staff member to assign before saving this appointment.');
        header('Location: ' . $back);
        exit;
    }

    if ($action === 'assign') {
        $pdo->prepare('UPDATE appointments SET assigned_staff_id = ? WHERE id = ?')->execute([$assignedStaffId, $id]);
        admin_flash_set('success', 'Assigned staff updated.');
    } elseif ($action === 'complete') {
        $pdo->prepare("UPDATE appointments SET status = 'completed' WHERE id = ?")->execute([$id]);
        admin_flash_set('success', 'Appointment marked as completed.');
    } else {
        $status = $action === 'confirm' ? 'confirmed' : 'cancelled';
        $pdo->prepare('UPDATE appointments SET status = ?, assigned_staff_id = ? WHERE id = ?')->execute([$status, $assignedStaffId, $id]);
        admin_flash_set('success', $action === 'confirm' ? 'Appointment confirmed and staff notified.' : 'Appointment declined.');
    }
}

header('Location: ' . $back);
exit;