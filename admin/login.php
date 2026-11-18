<?php
require_once __DIR__ . '/includes/admin-auth.php';

if (admin_logged_in()) { header('Location: '. admin_home_url()); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role IN ('admin','staff') LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            admin_login_user($user);
            header('Location: ' . admin_home_url());
            exit;
        } else {
            $error = 'Incorrect email or password, or this account does not have admin/staff access.';
        }
    }
}

$page_title = 'Admin Login';
include __DIR__ . '/includes/admin-head.php';
?>
<div class="admin-login-shell">
  <div class="admin-login-card">
    <div class="logo-row">
      <img src="../assets/images/logo.png" alt="logo">
      <strong><?= htmlspecialchars(SITE_NAME) ?></strong>
    </div>
    <h2>Admin Panel</h2>
    <p class="sub">Sign in with your staff or admin account.</p>

    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="POST" action="login.php">
      <div class="mfield">
        <label>Email</label>
        <input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>
      <div class="mfield">
        <label>Password</label>
        <input type="password" name="password" required>
      </div>
      <button type="submit" class="abtn abtn-primary" style="width:100%; justify-content:center; padding:12px;">Sign In</button>
    </form>

    <div class="admin-demo-note">
      Demo accounts (change/remove before production): <code>admin@kaiser.com</code> or <code>alex@kaiser.com</code> — password <code>Password123!</code> for all seeded accounts.
    </div>
  </div>
</div>
</body>
</html>
