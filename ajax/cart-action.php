<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart.php';
header('Content-Type: application/json');

// Guests may build a cart; login is enforced at checkout (stripe/create-checkout-session.php).

$action = $_POST['action'] ?? '';
$productId = (int)($_POST['product_id'] ?? 0);
$qty = (int)($_POST['qty'] ?? 1);

switch ($action) {
    case 'add':
        cart_add($productId, max(1, $qty));
        break;
    case 'update':
        cart_update($productId, $qty);
        break;
    case 'remove':
        cart_remove($productId);
        break;
    case 'clear':
        cart_clear();
        break;
}

echo json_encode(cart_summary($pdo));