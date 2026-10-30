<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/admin/includes/ensure-schema.php';
ensure_admin_schema($pdo);

$user = current_user();
$orderId = (int)($_POST['order_id'] ?? 0);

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
// A customer can only *request* cancellation: the order must be paid, not yet delivered,
// and must not already have a cancellation request. The admin makes the final call.
$cancelStatus = $order['cancel_status'] ?? 'none';
if ($order['status'] !== 'paid' || $order['delivery_status'] === 'delivered') {
    flash_set('order_error', 'This order can no longer be cancelled online — it is already ' . $order['delivery_status'] . '. Please contact us directly.');
    header('Location: order.php?id=' . $orderId);
    exit;
}
if ($cancelStatus !== 'none') {
    flash_set('order_error', $cancelStatus === 'requested'
        ? 'You have already submitted a cancellation request for this order. Please wait for our team to review it.'
        : 'A cancellation request for this order has already been reviewed. Please contact us directly.');
    header('Location: order.php?id=' . $orderId);
    exit;
}

// A strict, mandatory reason: pick a category AND explain it in your own words.
$allowedCategories = [
    'Ordered by mistake',
    'Found a better price elsewhere',
    'No longer needed',
    'Ordered wrong item or quantity',
    'Delivery taking too long',
    'Payment or billing issue',
    'Other (explain below)',
];
$category = trim($_POST['reason_category'] ?? '');
$details = trim(preg_replace('/\s+/', ' ', $_POST['reason_details'] ?? ''));

$error = null;
if (!in_array($category, $allowedCategories, true)) {
    $error = 'Please choose a reason for cancelling this order.';
} elseif (mb_strlen($details) < 15 || count(explode(' ', $details)) < 3) {
    $error = 'Please explain your reason in at least 15 characters (a short sentence) so our team can review your request.';
} elseif (mb_strlen($details) > 200) {
    $error = 'Please keep your explanation under 200 characters.';
}
if ($error) {
    flash_set('order_error', $error);
    header('Location: order.php?id=' . $orderId);
    exit;
}

$reason = $category . ' — ' . $details;

// No refund yet. Money only moves once an admin approves (see admin/ajax/order-action.php).
// The WHERE clause re-checks the rules atomically so a double-click can't create two requests.
$stmt = $pdo->prepare(
    'UPDATE orders SET cancel_status = "requested", cancel_reason = ?, cancel_requested_at = NOW(), cancel_reject_reason = NULL
     WHERE id = ? AND status = "paid" AND delivery_status <> "delivered" AND cancel_status = "none"'
);
$stmt->execute([$reason, $orderId]);

if ($stmt->rowCount() === 0) {
    flash_set('order_error', 'Your request could not be submitted because the order status just changed. Please refresh and try again.');
} else {
    flash_set('order_success', 'Your cancellation request has been submitted. Our team will review it — a refund is only issued if the request is approved before the item is delivered.');
}
header('Location: order.php?id=' . $orderId);
exit;