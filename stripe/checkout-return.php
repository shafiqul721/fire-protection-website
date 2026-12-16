<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/cart.php';
require_once __DIR__ . '/../config/stripe.php';

$sessionId = $_GET['session_id'] ?? '';
if ($sessionId === '') { header('Location: ../sale.php'); exit; }

// Writes problems to stripe/stripe-return.log so a failed "mark as paid" is never silent again.
function stripe_log(string $msg): void {
    @file_put_contents(__DIR__ . '/stripe-return.log', '[' . date('Y-m-d H:i:s') . '] ' . $msg . "\n", FILE_APPEND);
}

$ch = curl_init('https://api.stripe.com/v1/checkout/sessions/' . urlencode($sessionId));
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . STRIPE_SECRET_KEY],
]);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
if ($response === false) {
    stripe_log('cURL error: ' . curl_error($ch));   // e.g. "SSL certificate problem" on XAMPP
} elseif ($httpCode !== 200) {
    stripe_log("Stripe returned HTTP $httpCode: $response");
}
$session = json_decode((string) $response, true);

if (is_array($session) && ($session['payment_status'] ?? '') === 'paid') {
    $stmt = $pdo->prepare("UPDATE orders SET status = 'paid' WHERE stripe_session_id = ? AND user_id = ?");
    $stmt->execute([$sessionId, current_user()['id']]);

    // rowCount() is 0 on a page refresh (already paid), so check the real state instead
    $check = $pdo->prepare('SELECT id, status FROM orders WHERE stripe_session_id = ? AND user_id = ?');
    $check->execute([$sessionId, current_user()['id']]);
    $row = $check->fetch();
    if (!$row) {
        stripe_log("Paid session $sessionId has no matching order row.");
    } elseif ($row['status'] !== 'paid') {
        stripe_log("Session $sessionId is paid at Stripe but the order is still '{$row['status']}' (logged-in user did not match the order owner?).");
    }

    cart_clear();
    if ($row) {
        header('Location: ../order.php?id=' . (int) $row['id'] . '&new=1');
    } else {
        header('Location: ../order-history.php');
    }
    exit;
}

header('Location: ../sale.php?payment=failed');
exit;