<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/config/stripe.php';

$user = current_user();
$orderId = (int)($_POST['order_id'] ?? 0);
$reason = trim($_POST['reason'] ?? '');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $orderId <= 0) {
    header('Location: home.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$orderId, $user['id']]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: home.php');
    exit;
}

// Re-check eligibility server-side (never trust the button being shown client-side).
$canCancel = $order['status'] === 'paid' && in_array($order['delivery_status'], ['processing', 'shipped'], true);

if (!$canCancel) {
    flash_set('order_error', 'This order can no longer be cancelled online — it is already ' . $order['delivery_status'] . '. Please contact us directly.');
    header('Location: order.php?id=' . $orderId);
    exit;
}

if (empty($order['stripe_payment_intent_id'])) {
    flash_set('order_error', 'Could not find the original payment to refund. Please contact support.');
    header('Location: order.php?id=' . $orderId);
    exit;
}

// Issue the refund via Stripe's REST API.
// Note: Stripe accepting this request only means the refund has been *initiated* —
// the money typically takes 5–10 business days to actually reach the customer's
// original payment method. So we never tell the customer it's "refunded" yet.
$ch = curl_init('https://api.stripe.com/v1/refunds');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'payment_intent' => $order['stripe_payment_intent_id'],
        'reason' => 'requested_by_customer',
    ]),
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . STRIPE_SECRET_KEY],
]);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$refund = json_decode($response, true);

if ($httpCode !== 200 || empty($refund['id'])) {
    flash_set('order_error', 'The refund could not be processed automatically. Please contact support — no changes were made to your order.');
    header('Location: order.php?id=' . $orderId);
    exit;
}

// Order is cancelled now; the refund itself is still "processing" until Stripe
// actually settles it (a webhook or admin step would later flip this to "completed").
$stmt = $pdo->prepare('UPDATE orders SET status = "cancelled", refund_status = "processing", cancel_reason = ? WHERE id = ?');
$stmt->execute([$reason !== '' ? $reason : null, $orderId]);

flash_set('order_success', 'Your order has been cancelled. A refund of RM ' . number_format($order['total'], 2) . ' has been initiated and is being processed — it should appear in your original payment method within 5–10 business days.');
header('Location: order.php?id=' . $orderId);
exit;