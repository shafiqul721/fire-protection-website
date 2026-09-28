<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();
$orderId = (int)($_POST['order_id'] ?? 0);
$rating = (int)($_POST['rating'] ?? 0);
$comment = trim($_POST['comment'] ?? '');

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

$eligible = $order['status'] === 'paid' && $order['delivery_status'] === 'delivered';
if (!$eligible) {
    flash_set('order_error', 'Feedback can only be left once an order has been delivered.');
    header('Location: order.php?id=' . $orderId);
    exit;
}

if ($rating < 1 || $rating > 5) {
    flash_set('order_error', 'Please select a star rating between 1 and 5.');
    header('Location: order.php?id=' . $orderId);
    exit;
}

// order_feedback.order_id is UNIQUE — INSERT ... ON DUPLICATE KEY UPDATE lets a
// customer revise their feedback if they submit again.
$stmt = $pdo->prepare(
    'INSERT INTO order_feedback (order_id, rating, comment) VALUES (?, ?, ?)
     ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)'
);
$stmt->execute([$orderId, $rating, $comment !== '' ? $comment : null]);

flash_set('order_success', 'Thanks for your feedback!');
header('Location: order.php?id=' . $orderId);
exit;