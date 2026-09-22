<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

$action = $_POST['action'] ?? '';
$redirect = preg_match('/^[a-zA-Z0-9_\-\.\/\?=&]+$/', $_POST['redirect'] ?? '') ? $_POST['redirect'] : 'inventory.php';

if ($action === 'add_item') {
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? 'General');
    $price = (float) ($_POST['price'] ?? 0);
    $stock = (int) ($_POST['stock'] ?? 0);
    $reorderLevel = (int) ($_POST['reorder_level'] ?? 5);

    if ($name !== '') {
        $stmt = $pdo->prepare('INSERT INTO products (name, category, description, price, stock, reorder_level) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$name, $category, '', $price, $stock, $reorderLevel]);
        admin_flash_set('success', 'Item added to inventory.');
    }
} elseif ($action === 'reorder') {
    $productId = (int) ($_POST['product_id'] ?? 0);
    $qty = max(1, (int) ($_POST['qty'] ?? 20));
    $stmt = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
    $stmt->execute([$qty, $productId]);
    admin_flash_set('success', 'Stock replenished (+' . $qty . ').');
} elseif ($action === 'log_maintenance') {
    $productId = !empty($_POST['product_id']) ? (int) $_POST['product_id'] : null;
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    if ($title !== '') {
        $stmt = $pdo->prepare('INSERT INTO maintenance_tickets (product_id, title, description) VALUES (?,?,?)');
        $stmt->execute([$productId, $title, $description]);
        admin_flash_set('success', 'Maintenance ticket logged.');
    }
} elseif ($action === 'resolve_ticket') {
    $ticketId = (int) ($_POST['ticket_id'] ?? 0);
    $stmt = $pdo->prepare("UPDATE maintenance_tickets SET status = 'resolved' WHERE id = ?");
    $stmt->execute([$ticketId]);
    admin_flash_set('success', 'Ticket marked resolved.');
}

header('Location: ' . $redirect);
exit;
