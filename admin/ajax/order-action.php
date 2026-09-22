<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

$id = (int) ($_POST['order_id'] ?? 0);
$action = $_POST['action'] ?? '';
$reason = trim($_POST['rejection_reason'] ?? '');
$redirect = preg_match('/^[a-zA-Z0-9_\-\.\/\?=&]+$/', $_POST['redirect'] ?? '') ? $_POST['redirect'] : 'sales.php';

if ($id && in_array($action, ['approve', 'reject', 'dispatch'], true)) {
    $map = ['approve' => 'approved', 'reject' => 'rejected', 'dispatch' => 'dispatched'];
    $stmt = $pdo->prepare('UPDATE orders SET fulfillment_status = ?, rejection_reason = ? WHERE id = ?');
    $stmt->execute([$map[$action], $action === 'reject' ? $reason : null, $id]);
    admin_flash_set('success', 'Order #' . str_pad($id, 4, '0', STR_PAD_LEFT) . ' marked as ' . $map[$action] . '.');
}

header('Location: ' . $redirect);
exit;
