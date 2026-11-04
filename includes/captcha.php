<?php
/**
 * Simple anti-bot check for the login / register forms.
 *
 * What it does
 *  1. Math question  - "What is 7 + 5 ?". The correct answer is kept in the PHP SESSION,
 *                      never sent to the browser, so a bot cannot read it from the page.
 *  2. Single use     - every question is thrown away after one attempt (right or wrong) and a
 *                      new one is generated, so an answer cannot be replayed.
 *  3. Honeypot       - a hidden extra input that people never see. Bots that fill in every
 *                      field give themselves away.
 *  4. Speed check    - an answer that arrives less than 2 seconds after the question was
 *                      created is treated as a bot.
 *  5. Expiry         - a question is valid for 15 minutes.
 *  6. Lock-out       - after 5 wrong answers the form is locked for 60 seconds (per session).
 *
 * Login and Register each get their own question ($form = 'login' | 'register'), because
 * both forms are on the same page at the same time.
 *
 * Usage:
 *   captcha_render('login', $errors['login']);              // inside the <form>
 *   $msg = captcha_check('login', $_POST['captcha'] ?? '', $_POST['hp_check'] ?? '');
 *   // $msg === ''  -> passed.  Otherwise it is the error text to show the user.
 */

const CAPTCHA_MIN_SECONDS  = 2;    // faster than this = bot
const CAPTCHA_MAX_SECONDS  = 900;  // question expires after 15 minutes
const CAPTCHA_MAX_FAILS    = 5;    // wrong answers before lock-out
const CAPTCHA_LOCK_SECONDS = 60;   // lock-out length

/** Create a new question for this form and remember its answer in the session. */
function captcha_generate(string $form): array {
    $type = random_int(0, 2);
    if ($type === 0) {            // addition
        $a = random_int(2, 15); $b = random_int(2, 9);
        $answer = $a + $b;  $question = $a . ' + ' . $b;
    } elseif ($type === 1) {      // subtraction (never negative)
        $a = random_int(10, 20); $b = random_int(2, 9);
        $answer = $a - $b;  $question = $a . ' − ' . $b;
    } else {                      // small multiplication
        $a = random_int(2, 9); $b = random_int(2, 5);
        $answer = $a * $b;  $question = $a . ' × ' . $b;
    }
    $entry = ['answer' => $answer, 'question' => $question, 'created' => time()];
    if (!isset($_SESSION['captcha']) || !is_array($_SESSION['captcha'])) {
        $_SESSION['captcha'] = [];
    }
    $_SESSION['captcha'][$form] = $entry;
    return $entry;
}

/** The question text to show. Keeps the current one on page refresh, makes a new one when needed. */
function captcha_question(string $form): string {
    $entry = $_SESSION['captcha'][$form] ?? null;
    if (!is_array($entry) || (time() - (int)$entry['created']) > CAPTCHA_MAX_SECONDS) {
        $entry = captcha_generate($form);
    }
    return $entry['question'];
}

/** Count a wrong answer and lock the form after too many. */
function captcha_register_fail(string $form): void {
    $fails = (int)($_SESSION['captcha_fails'][$form] ?? 0) + 1;
    if ($fails >= CAPTCHA_MAX_FAILS) {
        $_SESSION['captcha_lock'][$form] = time() + CAPTCHA_LOCK_SECONDS;
        $fails = 0;
    }
    $_SESSION['captcha_fails'][$form] = $fails;
}

/**
 * Check the submitted answer.
 * Returns '' when it passes, otherwise the message to show under the field.
 * The stored question is always consumed, so the next page view shows a fresh one.
 */
function captcha_check(string $form, string $answer, string $honeypot = ''): string {
    // Locked out?
    $lockedUntil = (int)($_SESSION['captcha_lock'][$form] ?? 0);
    if ($lockedUntil > time()) {
        $wait = $lockedUntil - time();
        return "Too many wrong answers. Please wait {$wait} seconds and try again.";
    }

    $entry = $_SESSION['captcha'][$form] ?? null;
    unset($_SESSION['captcha'][$form]);              // single use

    // Honeypot filled in = a bot (people can't see this field)
    if ($honeypot !== '') {
        captcha_register_fail($form);
        return 'Security check failed. Please try again.';
    }

    if (!is_array($entry)) {
        return 'Your security check expired. Please answer the new question.';
    }

    $age = time() - (int)$entry['created'];
    if ($age > CAPTCHA_MAX_SECONDS) {
        return 'Your security check expired. Please answer the new question.';
    }
    if ($age < CAPTCHA_MIN_SECONDS) {
        captcha_register_fail($form);
        return 'That was too fast. Please answer the new question.';
    }

    $answer = trim($answer);
    if (!preg_match('/^\d{1,3}$/', $answer)) {
        return 'Please answer the math question with a number.';
    }

    if ((int)$answer !== (int)$entry['answer']) {
        captcha_register_fail($form);
        return 'Wrong answer. Please try the new question.';
    }

    unset($_SESSION['captcha_fails'][$form]);        // passed: reset the counter
    return '';
}

/** Print the question + answer box + hidden honeypot. Put this inside the <form>. */
function captcha_render(string $form, array $formErrors = []): void {
    $question = captcha_question($form);
    $id = $form . '_captcha';
    $hasError = isset($formErrors['captcha']);

    echo '<div class="field captcha-field">';
    echo '<label for="' . htmlspecialchars($id) . '">Security check: what is <span class="captcha-q">'
        . htmlspecialchars($question) . '</span> ?</label>';
    echo '<input type="text" id="' . htmlspecialchars($id) . '" name="captcha" inputmode="numeric" '
        . 'autocomplete="off" maxlength="3" placeholder="Your answer"'
        . ($hasError ? ' class="has-error"' : '') . '>';
    if ($hasError) {
        echo '<div class="field-error-msg">⚠ ' . htmlspecialchars($formErrors['captcha']) . '</div>';
    }
    echo '</div>';
    // Honeypot: hidden with CSS (.hp-field). Real people never fill it in.
    echo '<input type="text" name="hp_check" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">';
}