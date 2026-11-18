<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();
require_admin_role();

$action = $_POST['action'] ?? '';
$redirect = preg_match('/^[a-zA-Z0-9_\-\.\/\?=&]+$/', $_POST['redirect'] ?? '') ? $_POST['redirect'] : 'staff.php';

if ($action === 'add_staff') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = in_array($_POST['role'] ?? '', ['staff', 'admin'], true) ? $_POST['role'] : 'staff';

    if ($msg = name_error($name, 'full name')) {
        admin_flash_set('error', $msg);
    } elseif ($email !== '' && strlen($password) >= 6) {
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
} elseif ($action === 'remove_staff') {
    require_admin_role(); // only full Admin accounts may remove staff

    $targetId = (int) ($_POST['staff_id'] ?? 0);
    $me = current_admin();

    if ($targetId === (int) $me['id']) {
        admin_flash_set('error', 'You cannot remove your own account.');
    } else {
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$targetId]);
        $target = $stmt->fetch();

        if (!$target) {
            admin_flash_set('error', 'Account not found.');
        } elseif ($target['role'] === 'admin') {
            $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
            if ($adminCount <= 1) {
                admin_flash_set('error', 'Cannot remove the last remaining Admin account.');
            } else {
                $pdo->prepare('UPDATE appointments SET assigned_staff_id = NULL WHERE assigned_staff_id = ?')->execute([$targetId]);
                $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$targetId]);
                admin_flash_set('success', 'Account removed.');
            }
        } else {
            $pdo->prepare('UPDATE appointments SET assigned_staff_id = NULL WHERE assigned_staff_id = ?')->execute([$targetId]);
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$targetId]);
            admin_flash_set('success', 'Staff account removed.');
        }
    }
}

header('Location: ../' . ltrim(str_replace('..', '', $redirect), '/')); // handlers live in admin/ajax/, pages in admin/
exit;