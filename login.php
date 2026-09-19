<?php
require_once __DIR__ . '/includes/auth.php';

$redirect = $_GET['redirect'] ?? 'home.php';
// only allow internal redirects (avoid open-redirect)
if (!preg_match('/^[a-zA-Z0-9_\-\.\/\?=&]+$/', $redirect)) { $redirect = 'home.php'; }

if (is_logged_in()) { header('Location: ' . $redirect); exit; }

$mode = ($_GET['mode'] ?? '') === 'register' ? 'register' : 'login';
$errors = ['login' => '', 'register' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $redirect = $_POST['redirect'] ?? $redirect;

    if ($action === 'login') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $errors['login'] = 'Please enter both email and password.';
        } else {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                login_user($user);
                header('Location: ' . $redirect);
                exit;
            } else {
                $errors['login'] = 'Incorrect email or password.';
            }
        }
        $mode = 'login';
    }

    if ($action === 'register') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($name === '' || $email === '' || $password === '') {
            $errors['register'] = 'Please fill in all fields.';
        } elseif (strlen($password) < 6) {
            $errors['register'] = 'Password must be at least 6 characters.';
        } else {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors['register'] = 'An account with that email already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, "customer")');
                $stmt->execute([$name, $email, $hash]);
                $newUser = ['id' => $pdo->lastInsertId(), 'name' => $name, 'email' => $email, 'role' => 'customer'];
                login_user($newUser);
                header('Location: ' . $redirect);
                exit;
            }
        }
        $mode = 'register';
    }
}

$page_title = ($mode === 'register') ? 'Create Account' : 'Sign In';
include __DIR__ . '/includes/head.php';
?>
<body>
<div class="auth-shell">
  <div class="auth-card <?= $mode === 'register' ? 'right-panel-active mobile-signup' : '' ?>" id="authCard">

    <!-- SIGN UP -->
    <div class="auth-form-container sign-up-container">
      <form method="POST" action="login.php">
        <input type="hidden" name="action" value="register">
        <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
        <h2>Create Account</h2>
        <div class="social-row">
          <a href="#" title="Google">G+</a>
          <a href="#" title="Facebook">f</a>
          <a href="#" title="GitHub">gh</a>
          <a href="#" title="LinkedIn">in</a>
        </div>
        <p class="form-note" style="margin-bottom:14px;">or use your email for registration</p>
        <?php if ($errors['register']): ?><div class="alert alert-error"><?= htmlspecialchars($errors['register']) ?></div><?php endif; ?>
        <div class="field"><input type="text" name="name" placeholder="Name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"></div>
        <div class="field"><input type="email" name="email" placeholder="Email" required value="<?= $mode==='register' ? htmlspecialchars($_POST['email'] ?? '') : '' ?>"></div>
        <div class="field"><input type="password" name="password" placeholder="Password" required></div>
        <button type="submit" class="btn btn-primary btn-block">Sign Up</button>
        <div class="auth-mobile-toggle">
          <span class="auth-small-link">Already have an account? <a href="#" data-auth-toggle="signin">Sign In</a></span>
        </div>
      </form>
    </div>

    <!-- SIGN IN -->
    <div class="auth-form-container sign-in-container">
      <form method="POST" action="login.php">
        <input type="hidden" name="action" value="login">
        <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
        <h2>Sign In</h2>
        <div class="social-row">
          <a href="#" title="Google">G+</a>
          <a href="#" title="Facebook">f</a>
          <a href="#" title="GitHub">gh</a>
          <a href="#" title="LinkedIn">in</a>
        </div>
        <p class="form-note" style="margin-bottom:14px;">or use your email password</p>
        <?php if ($errors['login']): ?><div class="alert alert-error"><?= htmlspecialchars($errors['login']) ?></div><?php endif; ?>
        <div class="field"><input type="email" name="email" placeholder="Email" required value="<?= $mode==='login' ? htmlspecialchars($_POST['email'] ?? '') : '' ?>"></div>
        <div class="field"><input type="password" name="password" placeholder="Password" required></div>
        <p class="auth-small-link" style="margin-top:-8px;"><a href="#">Forgot Your Password?</a></p>
        <button type="submit" class="btn btn-primary btn-block">Sign In</button>
        <div class="auth-mobile-toggle">
          <span class="auth-small-link">New here? <a href="#" data-auth-toggle="signup">Create an Account</a></span>
        </div>
      </form>
    </div>

    <!-- OVERLAY -->
    <div class="auth-overlay-container">
      <div class="auth-overlay">
        <div class="overlay-panel overlay-left">
          <h2>Welcome Back!</h2>
          <p>Sign in to keep your appointments, orders and job applications in one place.</p>
          <button type="button" class="btn btn-outline-white" data-auth-toggle="signin">Sign In</button>
        </div>
        <div class="overlay-panel overlay-right">
          <h2>Hello, Friend!</h2>
          <p>Register with your details to make appointments, place orders and apply for jobs.</p>
          <button type="button" class="btn btn-outline-white" data-auth-toggle="signup">Sign Up</button>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
