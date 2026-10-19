<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

$id = (int) ($_POST['appointment_id'] ?? 0);
$action = $_POST['action'] ?? '';
$assignedStaffId = !empty($_POST['assigned_staff_id']) ? (int) $_POST['assigned_staff_id'] : null;
$redirect = preg_match('/^[a-zA-Z0-9_\-\.\/\?=&]+$/', $_POST['redirect'] ?? '') ? $_POST['redirect'] : 'appointments.php';

if ($id && in_array($action, ['confirm', 'decline'], true)) {
    $status = $action === 'confirm' ? 'confirmed' : 'cancelled';
    $stmt = $pdo->prepare('UPDATE appointments SET status = ?, assigned_staff_id = ? WHERE id = ?');
    $stmt->execute([$status, $assignedStaffId, $id]);
    admin_flash_set('success', $action === 'confirm' ? 'Appointment confirmed and staff notified.' : 'Appointment declined.');
}

header('Location: ../' . ltrim(str_replace('..', '', $redirect), '/')); // handlers live in admin/ajax/, pages in admin/
exit;