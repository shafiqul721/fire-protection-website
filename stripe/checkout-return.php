<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/cart.php';
require_once __DIR__ . '/../config/stripe.php';

$sessionId = $_GET['session_id'] ?? '';
if ($sessionId === '') { header('Location: ../sale.php'); exit; }

$ch = curl_init('https://api.stripe.com/v1/checkout/sessions/' . urlencode($sessionId));
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . STRIPE_SECRET_KEY],
]);
$response = curl_exec($ch);
//curl_close($ch);
$session = json_decode($response, true);

if (!empty($session['payment_status']) && $session['payment_status'] === 'paid') {
    $stmt = $pdo->prepare('UPDATE orders SET status = "paid" WHERE stripe_session_id = ? AND user_id = ?');
    $stmt->execute([$sessionId, current_user()['id']]);
    cart_clear();
    header('Location: ../success.php?type=order');
    exit;
}

header('Location: ../sale.php?payment=failed');
exit;
