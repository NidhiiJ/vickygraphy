<?php
// Admin sessions, login and CSRF protection.
require_once __DIR__ . '/db.php';

const SESSION_IDLE_SECONDS = 7200;
const LOGIN_FAILURES_ALLOWED = 5;
const LOGIN_WINDOW_MINUTES = 15;
const PASSWORD_MIN_LENGTH = 10;

function is_action_request(): bool {
    return basename($_SERVER['SCRIPT_NAME'] ?? '') === 'action.php';
}

/** Last resort for the admin: log the problem, show a plain sentence. */
function admin_failure(Throwable $ex): void {
    error_log('Admin error: ' . $ex);
    $message = $ex instanceof PDOException
        ? 'The database is not answering. Wait a minute, then try again.'
        : 'Something went wrong. Reload the page and try again.';
    if (!headers_sent()) http_response_code($ex instanceof PDOException ? 503 : 500);
    if (is_action_request()) {
        if (!headers_sent()) header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => $message]);
    } else {
        echo '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">',
            '<title>Something went wrong</title><p style="font: 16px/1.5 Inter, sans-serif; padding: 24px">', e($message), '</p>';
    }
    exit;
}

function session_expired(?int $seen, int $now): bool {
    return $seen !== null && $now - $seen > SESSION_IDLE_SECONDS;
}

function start_session(): void {
    if (PHP_SAPI === 'cli') { $_SESSION ??= []; return; } // tests have no cookies
    if (session_status() === PHP_SESSION_ACTIVE) return;
    set_exception_handler('admin_failure');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string) SESSION_IDLE_SECONDS);
    session_name('vg_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
    if (session_expired($_SESSION['seen'] ?? null, time())) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['seen'] = time();
}

/** Ties a session to the password it was opened with, so changing the password ends other sessions. */
function password_mark(string $hash): string { return hash('sha256', $hash); }

function current_user(): ?array {
    start_session();
    if (empty($_SESSION['user'])) return null;
    $query = db()->prepare('SELECT id, username, password_hash FROM users WHERE id = ?');
    $query->execute([$_SESSION['user']]);
    $user = $query->fetch();
    return $user && hash_equals(password_mark($user['password_hash']), $_SESSION['mark'] ?? '') ? $user : null;
}

/** Call first in every admin screen and in action.php. */
function require_login(): array {
    if ($user = current_user()) return $user;
    if (is_action_request()) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => 'You have been logged out. Log in again.']);
    } else {
        header('Location: /admin/login');
    }
    exit;
}

/** Returns 'ok', 'bad' or 'locked'. */
function attempt_login(string $username, string $password, string $ip): string {
    start_session();
    $cutoff = gmdate('Y-m-d H:i:s', time() - LOGIN_WINDOW_MINUTES * 60);
    db()->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')->execute([$cutoff]);

    // Recorded before checking, so that parallel guesses cannot slip past the limit
    db()->prepare('INSERT INTO login_attempts (ip, attempted_at) VALUES (?, ?)')->execute([$ip, gmdate('Y-m-d H:i:s')]);
    $attempt = db()->lastInsertId();
    $count = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ?');
    $count->execute([$ip]);
    if ($count->fetchColumn() > LOGIN_FAILURES_ALLOWED) {
        db()->prepare('DELETE FROM login_attempts WHERE id = ?')->execute([$attempt]); // a lock must not extend itself
        return 'locked';
    }

    $query = db()->prepare('SELECT id, password_hash FROM users WHERE username = ?');
    $query->execute([$username]);
    $user = $query->fetch();
    // An unknown name takes as long as a wrong password
    $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringforsalt$';
    if (!password_verify($password, $hash) || !$user) return 'bad';

    db()->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([$ip]);
    if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);
    $_SESSION['user'] = $user['id'];
    $_SESSION['mark'] = password_mark($user['password_hash']);
    return 'ok';
}

function log_out(): void {
    start_session();
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => 1] + array_diff_key($cookie, ['lifetime' => 0]));
        session_destroy();
    }
}

function csrf_token(): string {
    start_session();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function check_csrf(?string $token): bool {
    return $token !== null && hash_equals(csrf_token(), $token);
}

/** What is wrong with a new password, or null if it will do. */
function password_problem(string $password): ?string {
    return mb_strlen($password) < PASSWORD_MIN_LENGTH ? 'Use at least ' . PASSWORD_MIN_LENGTH . ' characters.' : null;
}

function create_user(string $username, string $password): void {
    db()->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)')
        ->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
}

/** Returns what went wrong, or null once the password is changed. */
function change_password(int $id, string $current, string $new): ?string {
    $query = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $query->execute([$id]);
    if (!password_verify($current, (string) $query->fetchColumn())) return 'That is not your current password.';
    if ($problem = password_problem($new)) return $problem;
    $hash = password_hash($new, PASSWORD_DEFAULT);
    db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $id]);
    start_session();
    if (($_SESSION['user'] ?? null) === $id) {
        if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);
        $_SESSION['mark'] = password_mark($hash);
    }
    return null;
}
