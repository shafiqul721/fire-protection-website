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
$ref = '#ORD-' . str_pad($id, 4, '0', STR_PAD_LEFT);

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    admin_flash_set('error', 'Order not found.');
    header('Location: ' . $redirect);
    exit;
}

$cancelStatus = $order['cancel_status'] ?? 'none';

// ---------------------------------------------------------------
// Cancellation requests: approve (refund) or reject
// ---------------------------------------------------------------
if (in_array($action, ['approve_cancel', 'reject_cancel'], true)) {
    if ($cancelStatus !== 'requested' || $order['status'] !== 'paid') {
        admin_flash_set('error', "$ref has no open cancellation request.");
        header('Location: ' . $redirect);
        exit;
    }

    if ($action === 'reject_cancel') {
        $why = trim($_POST['cancel_reject_reason'] ?? '');
        if (mb_strlen($why) < 10) {
            admin_flash_set('error', 'Please give the customer a clear reason (at least 10 characters) for declining the cancellation.');
        } else {
            $pdo->prepare('UPDATE orders SET cancel_status = "rejected", cancel_reject_reason = ? WHERE id = ? AND cancel_status = "requested"')
                ->execute([mb_substr($why, 0, 255), $id]);
            admin_flash_set('success', "Cancellation request for $ref declined. The customer will see your reason.");
        }
        header('Location: ' . $redirect);
        exit;
    }

    // --- approve_cancel: only allowed while the item has NOT been delivered ---
    if ($order['delivery_status'] === 'delivered') {
        admin_flash_set('error', "$ref has already been delivered, so the cancellation cannot be approved. You can only decline it.");
        header('Location: ' . $redirect);
        exit;
    }
    if (empty($order['stripe_payment_intent_id'])) {
        admin_flash_set('error', "Could not find the original Stripe payment for $ref to refund. Nothing was changed.");
        header('Location: ' . $redirect);
        exit;
    }

    // Idempotency key stops a double-click from refunding the same order twice.
    $ch = curl_init('https://api.stripe.com/v1/refunds');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'payment_intent' => $order['stripe_payment_intent_id'],
            'reason' => 'requested_by_customer',
        ]),
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . STRIPE_SECRET_KEY,
            'Idempotency-Key: cancel-order-' . $id,
        ],
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $refund = json_decode((string) $response, true);

    if ($httpCode !== 200 || empty($refund['id'])) {
        $msg = $refund['error']['message'] ?? 'Unknown Stripe error';
        admin_flash_set('error', "Refund for $ref failed ($msg). The order was NOT cancelled.");
        header('Location: ' . $redirect);
        exit;
    }

    // Stripe has accepted the refund; it is "processing" until the money actually settles.
    $pdo->prepare('UPDATE orders SET status = "cancelled", refund_status = "processing", cancel_status = "approved" WHERE id = ?')
        ->execute([$id]);
    admin_flash_set('success', "Cancellation approved for $ref. A refund of RM " . number_format($order['total'], 2) . ' has been initiated.');
    header('Location: ' . $redirect);
    exit;
}

// ---------------------------------------------------------------
// Normal fulfilment actions
// ---------------------------------------------------------------
if (in_array($action, ['approve', 'reject', 'dispatch', 'deliver'], true)) {
    if ($order['status'] === 'cancelled') {
        admin_flash_set('error', "$ref was cancelled and can no longer be changed.");
    } elseif ($cancelStatus === 'requested') {
        admin_flash_set('error', "$ref has an open cancellation request. Approve or decline it first.");
    } elseif ($action === 'deliver' && $order['fulfillment_status'] !== 'dispatched') {
        admin_flash_set('error', "$ref must be dispatched before it can be marked delivered.");
    } else {
        $map = ['approve' => 'approved', 'reject' => 'rejected', 'dispatch' => 'dispatched', 'deliver' => 'dispatched'];
        // Keep the customer's delivery tracker in step with what the admin does.
        $delivery = ['dispatch' => 'shipped', 'deliver' => 'delivered'][$action] ?? $order['delivery_status'];
        $pdo->prepare('UPDATE orders SET fulfillment_status = ?, rejection_reason = ?, delivery_status = ? WHERE id = ?')
            ->execute([$map[$action], $action === 'reject' ? $reason : null, $delivery, $id]);
        admin_flash_set('success', $action === 'deliver'
            ? "$ref marked as delivered."
            : "$ref marked as " . $map[$action] . '.');
    }
}

header('Location: ' . $redirect);
exit;