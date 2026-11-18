<?php
/**
 * Admin/staff auth bootstrap.
 *
 * IMPORTANT: this file expects to live at  <site-root>/admin/includes/admin-auth.php
 * so that ../../config/*.php resolves to the SAME config used by the customer
 * webpage (Module 1). That shared config is what "links" the two modules —
 * they are one PHP app with two front-ends, backed by one `kaiser_fire` database.
 */

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';

define('ADMIN_URL', SITE_URL . '/admin');

function admin_logged_in(): bool {
    return isset($_SESSION['admin_id']);
}

function current_admin(): ?array {
    if (!admin_logged_in()) return null;
    return [
        'id' => $_SESSION['admin_id'],
        'name' => $_SESSION['admin_name'],
        'email' => $_SESSION['admin_email'],
        'role' => $_SESSION['admin_role'], // 'admin' or 'staff'
    ];
}

function require_admin_login(): void {
    if (!admin_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

/** Reserve for actions only a full admin (not plain staff) should do. */
function require_admin_role(): void {
    require_admin_login();
    if (current_admin()['role'] !== 'admin') {
        http_response_code(403);
        die('This action is restricted to Admin accounts.');
    }
}

/**True when the signed-in account is full admin**/
function is_admin_role(): bool {
    return admin_logged_in() && ($_SESSION['admin_role'] ?? '') === 'admin';
}

/** Where each role lands after login / when bounced from a page they may not open. */
function admin_home_url(): string {
    return is_admin_role() ? 'dashboard.php' : 'my-dashboard.php';
}

/**
 * Page-level guard for admin-only screens (e.g. Staff Management).
 * Staff are redirected to their own dashboard with a friendly message instead of a bare 403.
 */
function require_admin_page(): void {
    require_admin_login();
    if (!is_admin_role()) {
        admin_flash_set('error', 'That page is only available to Admin accounts.');
        header('Location: my-dashboard.php');
        exit;
    }
}

function admin_login_user(array $user): void {
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $user['id'];
    $_SESSION['admin_name'] = $user['name'];
    $_SESSION['admin_email'] = $user['email'];
    $_SESSION['admin_role'] = $user['role'];
}

function admin_logout_user(): void {
    unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_email'], $_SESSION['admin_role']);
}

function admin_flash_set(string $key, string $message): void {
    $_SESSION['admin_flash'][$key] = $message;
}

function admin_flash_get(string $key): ?string {
    if (!empty($_SESSION['admin_flash'][$key])) {
        $msg = $_SESSION['admin_flash'][$key];
        unset($_SESSION['admin_flash'][$key]);
        return $msg;
    }
    return null;
}
