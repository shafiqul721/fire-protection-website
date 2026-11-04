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
$back = '../' . ltrim(str_replace('..', '', $redirect), '/'); // handlers live in admin/ajax/, pages in admin/

function go_back(string $back): void { header('Location: ' . $back); exit; }

/** Calls the Stripe REST API. Returns [httpCode, decodedJson|null, curlError]. */
function stripe_call(string $method, string $path, array $params = []): array {
    $ch = curl_init('https://api.stripe.com/v1/' . $path);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . STRIPE_SECRET_KEY],
    ];
    if ($method === 'POST') { $opts[CURLOPT_POST] = true; $opts[CURLOPT_POSTFIELDS] = http_build_query($params); }
    curl_setopt_array($ch, $opts);
    $resp = curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = $resp === false ? curl_error($ch) : '';
    return [$http, json_decode((string) $resp, true), $err];
}

$orderRef = '#ORD-' . str_pad($id, 4, '0', STR_PAD_LEFT);

// ---------------- Approve / reject / dispatch / deliver ----------------
if ($id && in_array($action, ['approve', 'reject', 'dispatch', 'deliver'], true)) {
    $chk = $pdo->prepare('SELECT status, fulfillment_status FROM orders WHERE id = ?');
    $chk->execute([$id]);
    $o = $chk->fetch();
    if (!$o) { admin_flash_set('error', 'Order not found.'); go_back($back); }

    if (in_array($action, ['approve', 'dispatch'], true) && $o['status'] !== 'paid') {
        admin_flash_set('error', 'This order has not been paid, so it cannot be approved or dispatched. Reject or delete it instead.');
        go_back($back);
    }

    if ($action === 'deliver') {
        $pdo->prepare("UPDATE orders SET delivery_status = 'delivered' WHERE id = ?")->execute([$id]);
        admin_flash_set('success', "Order $orderRef marked as delivered.");
    } elseif ($action === 'dispatch') {
        $pdo->prepare("UPDATE orders SET fulfillment_status = 'dispatched', delivery_status = 'shipped' WHERE id = ?")->execute([$id]);
        admin_flash_set('success', "Order $orderRef marked as dispatched.");
    } else {
        $map = ['approve' => 'approved', 'reject' => 'rejected'];
        $pdo->prepare('UPDATE orders SET fulfillment_status = ?, rejection_reason = ? WHERE id = ?')
            ->execute([$map[$action], $action === 'reject' ? $reason : null, $id]);
        admin_flash_set('success', "Order $orderRef marked as " . $map[$action] . '.');
    }
    go_back($back);
}

// ---------------- Customer cancellation: approve (refund) ----------------
if ($id && $action === 'approve_cancel') {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
    $stmt->execute([$id]);
    $o = $stmt->fetch();

    if (!$o || ($o['cancel_status'] ?? 'none') !== 'requested') {
        admin_flash_set('error', 'There is no open cancellation request for this order.');
        go_back($back);
    }
    if (($o['delivery_status'] ?? '') === 'delivered') {
        admin_flash_set('error', 'This order has already been delivered, so the cancellation cannot be approved.');
        go_back($back);
    }
    if ($o['status'] !== 'paid') {
        admin_flash_set('error', 'This order was never paid, so there is nothing to refund.');
        go_back($back);
    }
    if (!defined('STRIPE_SECRET_KEY') || STRIPE_SECRET_KEY === '') {
        admin_flash_set('error', 'Stripe secret key not found in config/stripe.php, so the refund could not be made.');
        go_back($back);
    }

    // A refund needs the PaymentIntent. Use the saved one, or look it up from the checkout session.
    $pi = $o['stripe_payment_intent_id'] ?? '';
    if ($pi === '' && !empty($o['stripe_session_id'])) {
        [$http, $sess, $err] = stripe_call('GET', 'checkout/sessions/' . urlencode($o['stripe_session_id']));
        if ($http === 200 && !empty($sess['payment_intent'])) {
            $pi = $sess['payment_intent'];
            $pdo->prepare('UPDATE orders SET stripe_payment_intent_id = ? WHERE id = ?')->execute([$pi, $id]);
        } elseif ($err) {
            admin_flash_set('error', 'Could not reach Stripe: ' . $err);
            go_back($back);
        }
    }
    if ($pi === '') {
        admin_flash_set('error', 'Could not find this order\'s Stripe payment, so it could not be refunded.');
        go_back($back);
    }

    [$http, $refund, $err] = stripe_call('POST', 'refunds', ['payment_intent' => $pi]);
    if ($err) {
        admin_flash_set('error', 'Could not reach Stripe: ' . $err);
    } elseif ($http !== 200 || empty($refund['id'])) {
        $msg = $refund['error']['message'] ?? ('Stripe returned HTTP ' . $http);
        admin_flash_set('error', 'Stripe could not refund this order: ' . $msg);
    } else {
        $refundStatus = ($refund['status'] ?? '') === 'succeeded' ? 'completed' : 'processing';
        $pdo->prepare("UPDATE orders SET status = 'cancelled', cancel_status = 'approved', refund_status = ? WHERE id = ?")
            ->execute([$refundStatus, $id]);
        admin_flash_set('success', "Cancellation approved. RM " . number_format((float) $o['total'], 2) . " refunded for order $orderRef (refund $refundStatus).");
    }
    go_back($back);
}

// ---------------- Customer cancellation: decline ----------------
if ($id && $action === 'reject_cancel') {
    $why = trim($_POST['cancel_reject_reason'] ?? '');
    if (mb_strlen($why) < 10) {
        admin_flash_set('error', 'Please give the customer a clear reason (at least 10 characters) for declining.');
        go_back($back);
    }
    $upd = $pdo->prepare("UPDATE orders SET cancel_status = 'rejected', cancel_reject_reason = ? WHERE id = ? AND cancel_status = 'requested'");
    $upd->execute([mb_substr($why, 0, 255), $id]);
    admin_flash_set($upd->rowCount() ? 'success' : 'error', $upd->rowCount() ? "Cancellation request for $orderRef declined." : 'There is no open cancellation request for this order.');
    go_back($back);
}

// ---------------- Delete (admins only) ----------------
if ($id && $action === 'delete') {
    require_admin_role();
    $stmt = $pdo->prepare('SELECT id FROM orders WHERE id = ?');
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        admin_flash_set('error', 'Order not found.');
    } else {
        $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$id]); // order_items cascade automatically
        admin_flash_set('success', "Order $orderRef deleted.");
    }
    go_back($back);
}

go_back($back);