<?php
/**
 * Creates a Stripe Checkout Session using Stripe's plain REST API via cURL.
 * (No composer/stripe-php dependency needed — just your secret key.)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/cart.php';
require_once __DIR__ . '/../config/stripe.php';

$cart = cart_summary($pdo);
if (empty($cart['items'])) {
    header('Location: ../sale.php');
    exit;
}

$user = current_user();

// Build the Stripe line_items[] array (form-encoded, Stripe's native format)
$fields = [
    'mode' => 'payment',
    'success_url' => SITE_URL . '/stripe/checkout-return.php?session_id={CHECKOUT_SESSION_ID}',
    'cancel_url' => SITE_URL . '/sale.php',
    'customer_email' => $user['email'],
];

$i = 0;
foreach ($cart['items'] as $item) {
    $fields["line_items[$i][price_data][currency]"] = 'myr';
    $fields["line_items[$i][price_data][product_data][name]"] = $item['name'];
    $fields["line_items[$i][price_data][unit_amount]"] = (int) round($item['price'] * 100);
    $fields["line_items[$i][quantity]"] = $item['qty'];
    $i++;
}
if ($cart['delivery'] > 0) {
    $fields["line_items[$i][price_data][currency]"] = 'myr';
    $fields["line_items[$i][price_data][product_data][name]"] = 'Delivery Fee';
    $fields["line_items[$i][price_data][unit_amount]"] = (int) round($cart['delivery'] * 100);
    $fields["line_items[$i][quantity]"] = 1;
    $i++;
}
if ($cart['tax'] > 0) {
    $fields["line_items[$i][price_data][currency]"] = 'myr';
    $fields["line_items[$i][price_data][product_data][name]"] = 'Service Tax (SST)';
    $fields["line_items[$i][price_data][unit_amount]"] = (int) round($cart['tax'] * 100);
    $fields["line_items[$i][quantity]"] = 1;
    $i++;
}

$ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($fields),
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . STRIPE_SECRET_KEY],
]);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
// curl_close($ch);

$session = json_decode($response, true);

if ($httpCode !== 200 || empty($session['url'])) {
    // Common cause: STRIPE_SECRET_KEY still set to the placeholder in config/stripe.php
    http_response_code(500);
    echo '<h2>Stripe checkout could not be started.</h2>';
    echo '<p>Make sure you\'ve added a valid Stripe TEST secret key in <code>config/stripe.php</code>.</p>';
    echo '<pre>' . htmlspecialchars($response ?: 'No response from Stripe API') . '</pre>';
    echo '<p><a href="../sale.php">&larr; Back to cart</a></p>';
    exit;
}

// Save a pending order now; it's marked "paid" only after Stripe confirms on return.
$stmt = $pdo->prepare('INSERT INTO orders (user_id, subtotal, delivery_fee, tax, total, status, stripe_session_id) VALUES (?,?,?,?,?,"pending",?)');
$stmt->execute([$user['id'], $cart['subtotal'], $cart['delivery'], $cart['tax'], $cart['total'], $session['id']]);
$orderId = $pdo->lastInsertId();

$itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?,?,?,?)');
foreach ($cart['items'] as $item) {
    $itemStmt->execute([$orderId, $item['id'], $item['qty'], $item['price']]);
}

header('Location: ' . $session['url']);
exit;
