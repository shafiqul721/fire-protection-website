<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/captcha.php';   // math question + honeypot anti-bot check

/* =====================================================================
 * Email validation helpers
 * ===================================================================== */

// Typos of very common providers -> the address people almost certainly meant.
const EMAIL_TYPOS = [
    'gmal.com' => 'gmail.com', 'gmial.com' => 'gmail.com', 'gamil.com' => 'gmail.com',
    'gmail.con' => 'gmail.com', 'gmail.cmo' => 'gmail.com', 'gmail.co' => 'gmail.com',
    'gmai.com' => 'gmail.com', 'gmaill.com' => 'gmail.com', 'gnail.com' => 'gmail.com',
    'gmil.com' => 'gmail.com', 'gimail.com' => 'gmail.com', 'gmail.om' => 'gmail.com',
    'yaho.com' => 'yahoo.com', 'yahooo.com' => 'yahoo.com', 'yahoo.con' => 'yahoo.com',
    'yahoo.cmo' => 'yahoo.com', 'yhoo.com' => 'yahoo.com', 'yahou.com' => 'yahoo.com',
    'hotmal.com' => 'hotmail.com', 'hotmial.com' => 'hotmail.com', 'hotmail.con' => 'hotmail.com',
    'hotmai.com' => 'hotmail.com', 'hotmil.com' => 'hotmail.com', 'hotmail.cmo' => 'hotmail.com',
    'outlok.com' => 'outlook.com', 'outloo.com' => 'outlook.com', 'outlook.con' => 'outlook.com',
    'outlook.cmo' => 'outlook.com', 'outllook.com' => 'outlook.com',
    'iclod.com' => 'icloud.com', 'icloud.con' => 'icloud.com', 'icoud.com' => 'icloud.com',
];

// Providers we compare against to catch one-character typos not listed above.
const EMAIL_POPULAR = ['gmail.com', 'yahoo.com', 'hotmail.com', 'outlook.com', 'icloud.com'];

// Real domains that happen to be one character away from a popular one (never flag these).
const EMAIL_SAFE = [
    'mail.com', 'email.com', 'cloud.com', 'gmx.com', 'aol.com', 'live.com', 'msn.com',
    'me.com', 'ymail.com', 'rocketmail.com', 'proton.me', 'protonmail.com', 'pm.me',
    'zoho.com', 'yandex.com', 'qq.com', '163.com', '126.com',
];

// Throw-away mailbox providers.
const EMAIL_DISPOSABLE = [
    'mailinator.com', 'tempmail.com', 'temp-mail.org', '10minutemail.com', 'guerrillamail.com',
    'yopmail.com', 'trashmail.com', 'throwawaymail.com', 'sharklasers.com', 'getnada.com',
    'maildrop.cc', 'dispostable.com', 'fakeinbox.com',
];

// Typos of the ending (".con" instead of ".com") -> the correct ending.
const EMAIL_TLD_TYPOS = [
    'con' => 'com', 'cmo' => 'com', 'ocm' => 'com', 'vom' => 'com', 'xom' => 'com', 'cim' => 'com',
    'cpm' => 'com', 'comm' => 'com', 'coom' => 'com', 'comn' => 'com', 'cok' => 'com', 'clm' => 'com',
    'ney' => 'net', 'nte' => 'net', 'ent' => 'net', 'nett' => 'net',
    'ogr' => 'org', 'rog' => 'org', 'orgg' => 'org',
];

// Basic format check. Returns an error message, or '' if the format is fine.
// 150 matches the users.email column (VARCHAR(150)).
function email_error(string $email): string {
    if ($email === '') return 'Please enter your email address.';
    if (strlen($email) > 150) return 'Email address is too long (max 150 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/\.[A-Za-z]{2,}$/', $email)) {
        return "That email address doesn't look valid.";
    }
    return '';
}

// Catches typos like "gmal.com" and disposable addresses. Returns a message, or ''.
function email_domain_hint(string $email): string {
    $at = strrpos($email, '@');
    if ($at === false) return '';
    $local = substr($email, 0, $at);
    $domain = strtolower(substr($email, $at + 1));

    if (in_array($domain, EMAIL_DISPOSABLE, true)) {
        return 'Please use a permanent email address, not a temporary one.';
    }

    // Wrong ending, e.g. "name@school.con"
    $lastDot = strrpos($domain, '.');
    if ($lastDot !== false) {
        $tld = substr($domain, $lastDot + 1);
        if (isset(EMAIL_TLD_TYPOS[$tld])) {
            return "Did you mean {$local}@" . substr($domain, 0, $lastDot + 1) . EMAIL_TLD_TYPOS[$tld] . '?';
        }
    }

    $suggest = EMAIL_TYPOS[$domain] ?? null;
    if ($suggest === null && !in_array($domain, EMAIL_SAFE, true) && !in_array($domain, EMAIL_POPULAR, true)) {
        // Split "gml.com" into name "gml" and ending "com"
        $dot = strpos($domain, '.');
        $name = $dot === false ? $domain : substr($domain, 0, $dot);
        $ending = $dot === false ? '' : substr($domain, $dot + 1);

        foreach (EMAIL_POPULAR as $popular) {
            $pDot = strpos($popular, '.');
            $pName = substr($popular, 0, $pDot);
            $pEnding = substr($popular, $pDot + 1);

            // (a) whole domain is one character off, e.g. gmail.con, gmai.com
            // (b) same ending (.com) and the name is up to two characters off, e.g. gml.com
            if (
                levenshtein($domain, $popular) === 1 ||
                ($ending === $pEnding && strlen($name) >= 3 && levenshtein($name, $pName) <= 2)
            ) {
                $suggest = $popular;
                break;
            }
        }
    }
    return $suggest ? "Did you mean {$local}@{$suggest}?" : '';
}

// True if the domain has a mail server. If this server has no working DNS
// (for example, offline during a demo) we can't tell, so we don't block anyone.
function email_domain_resolves(string $domain): bool {
    if (!function_exists('checkdnsrr')) return true;
    static $dnsWorks = null;
    if ($dnsWorks === null) {
        $dnsWorks = @checkdnsrr('gmail.com.', 'MX') || @checkdnsrr('google.com.', 'A');
    }
    if (!$dnsWorks) return true;
    // A real mailbox domain must publish a mail server (MX record).
    return @checkdnsrr(rtrim($domain, '.') . '.', 'MX');
}

/* ===================================================================== */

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
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        // Anti-bot check first. If it fails, the password is never even checked.
        if ($msg = captcha_check('login', $_POST['captcha'] ?? '', $_POST['hp_check'] ?? '')) {
            $errors['login']['captcha'] = $msg;
        }

        if ($msg = email_error($email)) {
            $errors['login']['email'] = $msg;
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
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        // Anti-bot check first. If it fails, nothing is looked up or saved.
        if ($msg = captcha_check('register', $_POST['captcha'] ?? '', $_POST['hp_check'] ?? '')) {
            $errors['register']['captcha'] = $msg;
        }

        if ($name === '') {
            $errors['register']['name'] = 'Please enter your name.';
        } elseif (mb_strlen($name) < 2) {
            $errors['register']['name'] = 'Name looks too short.';
        }

        // 1) format, 2) typo / disposable domain, 3) domain can receive mail
        if ($msg = email_error($email)) {
            $errors['register']['email'] = $msg;
        } elseif ($msg = email_domain_hint($email)) {
            $errors['register']['email'] = $msg;
        } elseif (empty($errors['register']['captcha']) && !email_domain_resolves(substr($email, strrpos($email, '@') + 1))) {
            $errors['register']['email'] = "We couldn't find that email domain. Please check the spelling.";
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
        <?php captcha_render('register', $errors['register']); ?>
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
        <?php captcha_render('login', $errors['login']); ?>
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
  // Same typo / disposable lists as the PHP above, so the browser and server always agree.
  const EMAIL_CFG = <?= json_encode([
      'typos' => EMAIL_TYPOS,
      'popular' => EMAIL_POPULAR,
      'safe' => EMAIL_SAFE,
      'disposable' => EMAIL_DISPOSABLE,
      'tldTypos' => EMAIL_TLD_TYPOS,
  ], JSON_UNESCAPED_SLASHES) ?>;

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

  // Basic format check (used on sign in AND sign up).
  function emailError(v) {
    v = v.trim();
    if (v === '') return 'Please enter your email address.';
    if (v.length > 150) return 'Email address is too long (max 150 characters).';
    if (!/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/.test(v)) return "That email address doesn't look valid.";
    return '';
  }

  // Edit distance between two strings.
  function levenshtein(a, b) {
    const dp = Array.from({ length: a.length + 1 }, (_, i) => [i]);
    for (let j = 1; j <= b.length; j++) dp[0][j] = j;
    for (let i = 1; i <= a.length; i++) {
      for (let j = 1; j <= b.length; j++) {
        dp[i][j] = Math.min(
          dp[i - 1][j] + 1,
          dp[i][j - 1] + 1,
          dp[i - 1][j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1)
        );
      }
    }
    return dp[a.length][b.length];
  }

  // Typo / disposable check (sign up only).
  function emailDomainHint(v) {
    v = v.trim().toLowerCase();
    const at = v.lastIndexOf('@');
    if (at < 0) return '';
    const local = v.slice(0, at);
    const domain = v.slice(at + 1);

    if (EMAIL_CFG.disposable.includes(domain)) {
      return 'Please use a permanent email address, not a temporary one.';
    }
    // Wrong ending, e.g. "name@school.con"
    const lastDot = domain.lastIndexOf('.');
    const tld = domain.slice(lastDot + 1);
    if (lastDot > -1 && Object.prototype.hasOwnProperty.call(EMAIL_CFG.tldTypos, tld)) {
      return 'Did you mean ' + local + '@' + domain.slice(0, lastDot + 1) + EMAIL_CFG.tldTypos[tld] + '?';
    }

    let suggest = Object.prototype.hasOwnProperty.call(EMAIL_CFG.typos, domain) ? EMAIL_CFG.typos[domain] : null;
    if (!suggest && !EMAIL_CFG.safe.includes(domain) && !EMAIL_CFG.popular.includes(domain)) {
      // Split "gml.com" into name "gml" and ending "com"
      const dot = domain.indexOf('.');
      const name = dot === -1 ? domain : domain.slice(0, dot);
      const ending = dot === -1 ? '' : domain.slice(dot + 1);
      suggest = EMAIL_CFG.popular.find((p) => {
        const pDot = p.indexOf('.');
        const pName = p.slice(0, pDot);
        const pEnding = p.slice(pDot + 1);
        // (a) whole domain one character off, e.g. gmail.con, gmai.com
        // (b) same ending (.com) and name up to two characters off, e.g. gml.com
        return levenshtein(domain, p) === 1 ||
          (ending === pEnding && name.length >= 3 && levenshtein(name, pName) <= 2);
      }) || null;
    }
    return suggest ? 'Did you mean ' + local + '@' + suggest + '?' : '';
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

  // Math answer: digits only, and it must not be empty.
  const captchaRule = (v) => /^\d{1,3}$/.test(v.trim()) ? '' : 'Please answer the math question.';
  document.querySelectorAll('input[name="captcha"]').forEach((el) => {
    el.addEventListener('input', () => { el.value = el.value.replace(/\D/g, '').slice(0, 3); });
  });

  wireValidation(document.getElementById('loginForm'), {
    email: (v) => emailError(v),
    password: (v) => v === '' ? 'Please enter your password.' : '',
    captcha: captchaRule,
  });

  wireValidation(document.getElementById('registerForm'), {
    name: (v) => v.trim().length < 2 ? 'Please enter your name.' : '',
    email: (v) => emailError(v) || emailDomainHint(v),
    password: (v) => v.length < 6 ? 'Password must be at least 6 characters.' : '',
    captcha: captchaRule,
  });
</script>
</body>
</html>