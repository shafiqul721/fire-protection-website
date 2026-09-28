<?php
require_once __DIR__ . '/includes/auth.php';

$redirect = $_GET['redirect'] ?? 'home.php';
// only allow internal redirects (avoid open-redirect)
if (!preg_match('/^[a-zA-Z0-9_\-\.\/\?=&]+$/', $redirect)) { $redirect = 'home.php'; }

if (is_logged_in()) { header('Location: ' . $redirect); exit; }

$mode = ($_GET['mode'] ?? '') === 'register' ? 'register' : 'login';

// Per-field errors, keyed by form: $errors['login']['email'], $errors['register']['password'], etc.
$errors = ['login' => [], 'register' => []];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $redirect = $_POST['redirect'] ?? $redirect;

    if ($action === 'login') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '') {
            $errors['login']['email'] = 'Please enter your email address.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['login']['email'] = "That email address doesn't look valid.";
        }

        if ($password === '') {
            $errors['login']['password'] = 'Please enter your password.';
        }

        if (empty($errors['login'])) {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                login_user($user);
                header('Location: ' . $redirect);
                exit;
            } else {
                $errors['login']['password'] = 'Incorrect email or password.';
            }
        }
        $mode = 'login';
    }

    if ($action === 'register') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($name === '') {
            $errors['register']['name'] = 'Please enter your name.';
        } elseif (mb_strlen($name) < 2) {
            $errors['register']['name'] = 'Name looks too short.';
        }

        if ($email === '') {
            $errors['register']['email'] = 'Please enter your email address.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['register']['email'] = "That email address doesn't look valid.";
        }

        if ($password === '') {
            $errors['register']['password'] = 'Please enter a password.';
        } elseif (strlen($password) < 6) {
            $errors['register']['password'] = 'Password must be at least 6 characters.';
        }

        if (empty($errors['register']) && $email !== '') {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors['register']['email'] = 'An account with that email already exists.';
            }
        }

        if (empty($errors['register'])) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, "customer")');
            $stmt->execute([$name, $email, $hash]);
            $newUser = ['id' => $pdo->lastInsertId(), 'name' => $name, 'email' => $email, 'role' => 'customer'];
            login_user($newUser);
            header('Location: ' . $redirect);
            exit;
        }
        $mode = 'register';
    }
}

// Small helpers to keep the form markup below readable.
function field_error($errors, $key) {
    if (isset($errors[$key])) {
        echo '<div class="field-error-msg">⚠ ' . htmlspecialchars($errors[$key]) . '</div>';
    }
}
function field_class($errors, $key) {
    return isset($errors[$key]) ? 'has-error' : '';
}

$page_title = ($mode === 'register') ? 'Create Account' : 'Sign In';
include __DIR__ . '/includes/head.php';
?>
<body>
<div class="auth-shell">
  <div class="auth-card <?= $mode === 'register' ? 'right-panel-active mobile-signup' : '' ?>" id="authCard">

    <!-- SIGN UP -->
    <div class="auth-form-container sign-up-container">
      <form method="POST" action="login.php" id="registerForm" novalidate>
        <input type="hidden" name="action" value="register">
        <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
        <h2>Create Account</h2>
        <p class="form-note" style="margin-bottom:14px;">Fill in your details to register</p>
        <div class="field">
          <input type="text" name="name" placeholder="Name" class="<?= field_class($errors['register'], 'name') ?>" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
          <?php field_error($errors['register'], 'name'); ?>
        </div>
        <div class="field">
          <input type="email" name="email" placeholder="Email" class="<?= field_class($errors['register'], 'email') ?>" value="<?= $mode==='register' ? htmlspecialchars($_POST['email'] ?? '') : '' ?>">
          <?php field_error($errors['register'], 'email'); ?>
        </div>
        <div class="field">
          <input type="password" name="password" placeholder="Password" class="<?= field_class($errors['register'], 'password') ?>">
          <?php field_error($errors['register'], 'password'); ?>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Sign Up</button>
        <div class="auth-mobile-toggle">
          <span class="auth-small-link">Already have an account? <a href="#" data-auth-toggle="signin">Sign In</a></span>
        </div>
      </form>
    </div>

    <!-- SIGN IN -->
    <div class="auth-form-container sign-in-container">
      <form method="POST" action="login.php" id="loginForm" novalidate>
        <input type="hidden" name="action" value="login">
        <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
        <h2>Sign In</h2>
        <p class="form-note" style="margin-bottom:14px;">Enter your email and password to sign in</p>
        <div class="field">
          <input type="email" name="email" placeholder="Email" class="<?= field_class($errors['login'], 'email') ?>" value="<?= $mode==='login' ? htmlspecialchars($_POST['email'] ?? '') : '' ?>">
          <?php field_error($errors['login'], 'email'); ?>
        </div>
        <div class="field">
          <input type="password" name="password" placeholder="Password" class="<?= field_class($errors['login'], 'password') ?>">
          <?php field_error($errors['login'], 'password'); ?>
        </div>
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
<script>
  function setFieldError(fieldEl, message) {
    const wrap = fieldEl.closest('.field');
    let msgEl = wrap.querySelector('.field-error-msg');
    if (message) {
      fieldEl.classList.add('has-error');
      if (!msgEl) {
        msgEl = document.createElement('div');
        msgEl.className = 'field-error-msg';
        wrap.appendChild(msgEl);
      }
      msgEl.textContent = '⚠ ' + message;
    } else {
      fieldEl.classList.remove('has-error');
      if (msgEl) msgEl.remove();
    }
  }

  function wireValidation(form, rules) {
    if (!form) return;
    Object.keys(rules).forEach((name) => {
      const el = form.elements[name];
      if (!el) return;
      el.addEventListener('input', () => setFieldError(el, ''));
      el.addEventListener('blur', () => {
        const msg = rules[name](el.value);
        setFieldError(el, msg);
      });
    });
    form.addEventListener('submit', (e) => {
      let hasError = false;
      Object.keys(rules).forEach((name) => {
        const el = form.elements[name];
        if (!el) return;
        const msg = rules[name](el.value);
        setFieldError(el, msg);
        if (msg) hasError = true;
      });
      if (hasError) {
        e.preventDefault();
        form.querySelector('.has-error')?.focus();
      }
    });
  }

  wireValidation(document.getElementById('loginForm'), {
    email: (v) => v.trim() === '' ? 'Please enter your email address.'
      : (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()) ? "That email address doesn't look valid." : ''),
    password: (v) => v === '' ? 'Please enter your password.' : '',
  });

  wireValidation(document.getElementById('registerForm'), {
    name: (v) => v.trim().length < 2 ? 'Please enter your name.' : '',
    email: (v) => v.trim() === '' ? 'Please enter your email address.'
      : (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()) ? "That email address doesn't look valid." : ''),
    password: (v) => v.length < 6 ? 'Password must be at least 6 characters.' : '',
  });
</script>
</body>
</html>