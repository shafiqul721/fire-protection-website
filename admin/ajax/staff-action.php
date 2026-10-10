<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

$action = $_POST['action'] ?? '';
$redirect = preg_match('/^[a-zA-Z0-9_\-\.\/\?=&]+$/', $_POST['redirect'] ?? '') ? $_POST['redirect'] : 'staff.php';

if ($action === 'add_staff') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = in_array($_POST['role'] ?? '', ['staff', 'admin'], true) ? $_POST['role'] : 'staff';

    if ($name !== '' && $email !== '' && strlen($password) >= 6) {
        $exists = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $exists->execute([$email]);
        if (!$exists->fetch()) {
            $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
            admin_flash_set('success', 'Staff account created.');
        } else {
            admin_flash_set('error', 'An account with that email already exists.');
        }
    } else {
        admin_flash_set('error', 'Please fill in all fields (password min. 6 characters).');
    }
}

header('Location: ' . $redirect);
exit;

