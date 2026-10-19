<?php
/**
 * Session bootstrap + auth helpers.
 *
 * NOTE on "auto logout when the user closes the webpage":
 * Browsers do not reliably fire an event on tab/browser close, so there is
 * no way to guarantee a server-side logout at that exact moment. The closest
 * reliable equivalent is a SESSION cookie (cookie_lifetime = 0), which
 * expires automatically the moment the browser itself is fully closed,
 * rather than a "remember me" persistent cookie. That's what's implemented
 * below. If you actually meant "log out after N minutes of inactivity"
 * instead, let me know and I'll switch this to an idle-timeout model.
 */

// Session cookie dies when the browser closes (not a persistent cookie)
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function current_user(): ?array {
    if (!is_logged_in()) return null;
    return [
        'id' => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'],
        'email' => $_SESSION['user_email'],
        'role' => $_SESSION['user_role'],
    ];
}

/**
 * Call at the top of any page that requires login.
 * Redirects to login.php, remembering where to send the user back to.
 *
 * Uses the full SITE_URL so it also works when called from a subfolder
 * (e.g. stripe/create-checkout-session.php), where a plain "login.php"
 * would point at a file that doesn't exist.
 */
function require_login(): void {
    if (!is_logged_in()) {
        $redirect = urlencode($_SERVER['REQUEST_URI'] ?? 'home.php');
        header('Location: ' . SITE_URL . '/login.php?redirect=' . $redirect);
        exit;
    }
}

function login_user(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
}

function logout_user(): void {
    $_SESSION = [];
    session_destroy();
}

function flash_set(string $key, string $message): void {
    $_SESSION['flash'][$key] = $message;
}

function flash_get(string $key): ?string {
    if (!empty($_SESSION['flash'][$key])) {
        $msg = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $msg;
    }
    return null;
}