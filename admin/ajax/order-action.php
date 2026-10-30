<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_once __DIR__ . '/../includes/ensure-schema.php';
require_once __DIR__ . '/../../config/stripe.php';
require_admin_login();
ensure_admin_schema($pdo);

$id = (int) ($_POST['order_id'] ?? 0);
$action = $_POST['action'] ?? '';
$reason = trim($_POST['rejection_reason'] ?? '');
$redirect = preg_match('/^[a-zA-Z0-9_\-\.\/\?=&]+$/', $_POST['redirect'] ?? '') ? $_POST['redirect'] : 'sales.php';

if ($id && in_array($action, ['approve', 'reject', 'dispatch'], true)) {
    if (in_array($action, ['approve', 'dispatch'], true)) {
        $chk = $pdo->prepare('SELECT status FROM orders WHERE id = ?');
        $chk->execute([$id]);
        if (($chk->fetchColumn() ?: '') !== 'paid') {
            admin_flash_set('error', 'This order has not been paid, so it cannot be approved or dispatched. Reject or delete it instead.');
            header('Location: ../' . ltrim(str_replace('..', '', $redirect), '/'));
            exit;
        }
    }
    $map = ['approve' => 'approved', 'reject' => 'rejected', 'dispatch' => 'dispatched'];
    $stmt = $pdo->prepare('UPDATE orders SET fulfillment_status = ?, rejection_reason = ? WHERE id = ?');
    $stmt->execute([$map[$action], $action === 'reject' ? $reason : null, $id]);
    admin_flash_set('success', 'Order #' . str_pad($id, 4, '0', STR_PAD_LEFT) . ' marked as ' . $map[$action] . '.');
} elseif ($id && $action === 'delete') {
    require_admin_role(); // only full Admin accounts may permanently delete an order

    $stmt = $pdo->prepare('SELECT fulfillment_status, status FROM orders WHERE id = ?');
    $stmt->execute([$id]);
    $order = $stmt->fetch();

    if (!$order) {
        admin_flash_set('error', 'Order not found.');
    } else {
        $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$id]); // order_items cascade automatically
        admin_flash_set('success', 'Order #' . str_pad($id, 4, '0', STR_PAD_LEFT) . ' deleted.');
    }
}

header('Location: ../' . ltrim(str_replace('..', '', $redirect), '/')); // handlers live in admin/ajax/, pages in admin/
exit;