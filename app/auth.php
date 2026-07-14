<?php
/**
 * AUTH — sessions, registration, login, CSRF.
 *
 * Rules this file enforces:
 *  - Passwords are hashed with password_hash() and never stored or logged raw.
 *  - The session id is regenerated on login, so a fixated id is useless.
 *  - Login failure never says WHICH half was wrong (that leaks valid emails).
 *  - Every state-changing POST must carry a valid CSRF token.
 */

require_once __DIR__ . '/db.php';

function boot_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'httponly' => true,               // JS can't read the session cookie
        'samesite' => 'Lax',              // blocks cross-site POSTs riding the cookie
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

/* ---------------- CSRF ---------------- */

function csrf_token(): string
{
    boot_session();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Call at the top of every POST handler. Dies rather than guessing. */
function csrf_check(): void
{
    boot_session();
    $sent = (string) ($_POST['csrf'] ?? '');
    if ($sent === '' || !hash_equals((string) ($_SESSION['csrf'] ?? ''), $sent)) {
        // 403, not 419 — Apache doesn't pass 419 through and it surfaced as a
        // 500, which would hide real server errors in the log.
        http_response_code(403);
        exit('Session expired. Go back, reload the page and try again.');
    }
}

/* ---------------- Current user ---------------- */

function current_user(): ?array
{
    boot_session();
    if (empty($_SESSION['uid'])) {
        return null;
    }
    static $u;
    return $u ??= q1('SELECT id, name, email, role FROM users WHERE id = ?', [$_SESSION['uid']]);
}

function is_logged_in(): bool { return current_user() !== null; }
function is_admin(): bool     { return (current_user()['role'] ?? '') === 'admin'; }

/** Gate a page. Sends the user to login, then back where they were headed. */
function require_login(): void
{
    if (!is_logged_in()) {
        $back = urlencode($_SERVER['REQUEST_URI'] ?? 'account.php');
        header('Location: login.php?next=' . $back);
        exit;
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('403 — admins only.');
    }
}

/* ---------------- Register / login ---------------- */

/** @return array{0:bool,1:string} [ok, message] */
function register_user(string $name, string $email, string $pass, string $pass2): array
{
    $name  = trim($name);
    $email = trim($email);

    if ($name === '' || mb_strlen($name) < 2) {
        return [false, 'Enter your name.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return [false, 'Enter a valid email address.'];
    }
    if (strlen($pass) < 8) {
        return [false, 'Password must be at least 8 characters.'];
    }
    if ($pass !== $pass2) {
        return [false, 'Passwords do not match.'];
    }
    if (q1('SELECT id FROM users WHERE email = ?', [$email])) {
        return [false, 'An account with that email already exists.'];
    }

    $st = db()->prepare(
        'INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)'
    );
    $st->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);

    login_session((int) db()->lastInsertId());
    return [true, 'Welcome to the family, ' . $name . '.'];
}

/** @return array{0:bool,1:string} */
function login_user(string $email, string $pass): array
{
    $u = q1('SELECT id, password_hash FROM users WHERE email = ?', [trim($email)]);

    // Same message either way — telling the user "no such email" hands an
    // attacker a list of which addresses are registered.
    if (!$u || !password_verify($pass, $u['password_hash'])) {
        return [false, 'Email or password is incorrect.'];
    }

    login_session((int) $u['id']);
    return [true, 'Signed in.'];
}

function login_session(int $uid): void
{
    boot_session();
    session_regenerate_id(true);   // kill the pre-login id
    $_SESSION['uid'] = $uid;
}

function logout(): void
{
    boot_session();
    $_SESSION = [];
    session_destroy();
}
