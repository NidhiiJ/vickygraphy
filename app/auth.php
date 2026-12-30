<?php

const VG_SESSION_HOURS = 8;
const VG_MIN_PASSWORD = 10;

function vg_start_session(): void
{
    $https = ($_SERVER['HTTPS'] ?? 'off') !== 'off' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', (string) (VG_SESSION_HOURS * 3600));
    session_name('vg_admin');
    session_set_cookie_params(['path' => '/admin', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/** The signed-in person, or null. */
function vg_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    $s = $_SESSION['login'] ?? null;
    if ($s && $s['seen'] > time() - VG_SESSION_HOURS * 3600) {
        $row = vg_query('SELECT * FROM users WHERE id = ?', [$s['id']])->fetch();
        // Changing a password signs out every other device.
        if ($row && hash_equals($s['check'], hash('sha256', $row['password_hash']))) {
            $_SESSION['login']['seen'] = time();
            $user = $row;
        }
    }
    return $user;
}

function vg_sign_in(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['login'] = ['id' => $user['id'], 'check' => hash('sha256', $user['password_hash']), 'seen' => time()];
}

function vg_sign_out(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

/** Check an email and password. Throws VgUserError with a message to show. */
function vg_attempt_login(string $email, string $password): array
{
    $email = mb_strtolower(trim($email));
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    vg_query('DELETE FROM login_attempts WHERE attempted_at < UTC_TIMESTAMP() - INTERVAL 15 MINUTE');
    // Recorded before checking, so many guesses sent at once can't slip past the limit.
    vg_query('INSERT INTO login_attempts (email, ip, attempted_at) VALUES (?,?,UTC_TIMESTAMP())', [mb_substr($email, 0, 190), $ip]);
    $tries = vg_query(
        'SELECT COALESCE(SUM(email = ? AND ip = ?), 0) AS pair, COALESCE(SUM(ip = ?), 0) AS ip, COALESCE(SUM(email = ?), 0) AS email FROM login_attempts',
        [$email, $ip, $ip, $email]
    )->fetch();
    if ($tries['pair'] > 5 || $tries['ip'] > 20 || $tries['email'] > 50) {
        throw new VgUserError('Too many attempts. Wait 15 minutes, then try again.');
    }

    $user = vg_query('SELECT * FROM users WHERE email = ?', [$email])->fetch();
    // Always do the slow check, so response time doesn't reveal which emails exist.
    $hash = $user['password_hash'] ?? '$2y$12$C6UzMDM.H6dfI/f/IKcEeO7ZBpUwBpDqfRz0q7a3Yk8V5x1rJ3l2W';
    if (!password_verify($password, $hash) || !$user) {
        throw new VgUserError('That email and password don\'t match.');
    }
    vg_query('DELETE FROM login_attempts WHERE email = ? AND ip = ?', [$email, $ip]);
    vg_query('UPDATE users SET last_login_at = UTC_TIMESTAMP() WHERE id = ?', [$user['id']]);
    return $user;
}

function vg_check_password(string $password): void
{
    if (mb_strlen($password) < VG_MIN_PASSWORD) {
        throw new VgUserError('Use a password of at least ' . VG_MIN_PASSWORD . ' characters.');
    }
    if (strlen($password) > 72) {
        throw new VgUserError('Use a password of 72 characters or fewer.');
    }
}

function vg_create_user(string $name, string $email, string $password): array
{
    $name = mb_substr(trim($name), 0, 100);
    $email = mb_strtolower(trim($email));
    if ($name === '') {
        throw new VgUserError('Enter a name.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        throw new VgUserError('Enter a valid email address.');
    }
    vg_check_password($password);
    if (vg_query('SELECT 1 FROM users WHERE email = ?', [$email])->fetchColumn()) {
        throw new VgUserError('Someone already signs in with this email.');
    }
    vg_query('INSERT INTO users (name, email, password_hash) VALUES (?,?,?)', [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
    return vg_query('SELECT * FROM users WHERE email = ?', [$email])->fetch();
}

function vg_csrf(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
