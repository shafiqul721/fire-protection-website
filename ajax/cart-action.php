<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart.php';
header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Please log in.']);
    exit;
}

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
