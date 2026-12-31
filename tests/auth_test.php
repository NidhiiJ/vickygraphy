<?php
require_once __DIR__ . '/../includes/auth.php';

/** A browser with a cookie jar: get/post return [status, headers, body] without following redirects. */
final class Visitor {
    private array $cookies = [];
    public function __construct(private string $base) {}
    public function get(string $path): array { return $this->send('GET', $path, null); }
    public function post(string $path, array $fields): array { return $this->send('POST', $path, http_build_query($fields)); }
    /** The CSRF token from the form on $path. */
    public function token(string $path): string {
        preg_match('/name="csrf" value="([^"]+)"/', $this->get($path)[2], $m);
        return $m[1] ?? '';
    }
    private function send(string $method, string $path, ?string $body): array {
        $jar = implode('; ', array_map(fn($k, $v) => "$k=$v", array_keys($this->cookies), $this->cookies));
        $header = "Cookie: $jar\r\n" . ($body === null ? '' : "Content-Type: application/x-www-form-urlencoded\r\n");
        $out = file_get_contents($this->base . $path, false, stream_context_create(['http' => [
            'method' => $method, 'header' => $header, 'content' => $body ?? '', 'ignore_errors' => true, 'follow_location' => 0,
        ]]));
        foreach ($http_response_header as $line) {
            if (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)/i', $line, $m)) $this->cookies[$m[1]] = $m[2];
        }
        return [(int) explode(' ', $http_response_header[0])[1], implode("\n", $http_response_header), (string) $out];
    }
}
function sent_to(array $response): string {
    return preg_match('/^Location: (.+)$/mi', $response[1], $m) ? trim($m[1]) : '';
}

test('login locks after five failures from one address', function () {
    fresh_db(); create_user('studio', 'correct horse battery');
    for ($i = 0; $i < 5; $i++) same('bad', attempt_login('studio', 'wrong', '1.1.1.1'));
    same('locked', attempt_login('studio', 'correct horse battery', '1.1.1.1'));
    same('ok', attempt_login('studio', 'correct horse battery', '2.2.2.2'));
});
test('a lock ends 15 minutes after the last failure, even if tries continue', function () {
    fresh_db(); create_user('studio', 'correct horse battery');
    for ($i = 0; $i < 8; $i++) attempt_login('studio', 'wrong', '1.1.1.1');
    same('5', (string) db()->query('SELECT COUNT(*) FROM login_attempts')->fetchColumn());
    db()->exec('UPDATE login_attempts SET attempted_at = attempted_at - INTERVAL 16 MINUTE');
    same('ok', attempt_login('studio', 'correct horse battery', '1.1.1.1'));
});
test('a successful login forgets earlier mistakes', function () {
    fresh_db(); create_user('studio', 'correct horse battery');
    for ($i = 0; $i < 4; $i++) attempt_login('studio', 'wrong', '1.1.1.1');
    same('ok', attempt_login('studio', 'correct horse battery', '1.1.1.1'));
    same('bad', attempt_login('nobody', 'wrong', '1.1.1.1'));
    same('1', (string) db()->query('SELECT COUNT(*) FROM login_attempts')->fetchColumn());
});
test('csrf token must match', function () { ok(check_csrf(csrf_token())); ok(!check_csrf('x')); ok(!check_csrf(null)); });
test('a session expires after two idle hours', function () {
    ok(!session_expired(null, 100000)); ok(!session_expired(100000 - 7200, 100000)); ok(session_expired(100000 - 7201, 100000));
});
test('changing the password needs the current one and ten characters', function () {
    fresh_db(); create_user('studio', 'correct horse battery');
    $id = (int) db()->query('SELECT id FROM users')->fetchColumn();
    ok(is_string(change_password($id, 'wrong', 'a brand new password')));
    ok(is_string(change_password($id, 'correct horse battery', 'short')));
    same('ok', attempt_login('studio', 'correct horse battery', '3.3.3.3'));
    same(null, change_password($id, 'correct horse battery', 'a brand new password'));
    same('bad', attempt_login('studio', 'correct horse battery', '3.3.3.3'));
    same('ok', attempt_login('studio', 'a brand new password', '3.3.3.3'));
});
test('the admin action endpoint answers 401 as JSON when logged out', function () {
    $code = '$_SERVER["SCRIPT_NAME"] = "/admin/action.php"; require "includes/auth.php"; require_login(); echo "let in";';
    $run = proc_open([PHP_BINARY, '-r', $code], [1 => ['pipe', 'w']], $pipes, ROOT, getenv());
    $out = stream_get_contents($pipes[1]);
    proc_close($run);
    same(false, json_decode($out, true)['ok'] ?? null, $out);
});
test('setup needs the key, creates the login once and imports the content', function () {
    fresh_db();
    db()->exec('SET FOREIGN_KEY_CHECKS=0');
    db()->exec('DROP TABLE users, login_attempts, galleries, photos, films, home_photos, reviews');
    db()->exec('SET FOREIGN_KEY_CHECKS=1');
    with_site(getenv('VG_CONFIG'), function (string $base) {
        $v = new Visitor($base);
        $form = ['csrf' => $v->token('/admin/setup'), 'key' => 'guess', 'username' => 'studio', 'password' => 'dev-password-123'];
        ok(str_contains($v->post('/admin/setup', $form)[2], 'setup key is not right'));
        same([], db()->query('SHOW TABLES')->fetchAll(), 'a wrong key must change nothing');
        ok(str_contains($v->post('/admin/setup', ['password' => 'short', 'key' => 'test-key'] + $form)[2], 'at least 10 characters'));
        $done = $v->post('/admin/setup', ['key' => 'test-key'] + $form);
        same('/admin/login', sent_to($done), $done[2]);
        same('1', (string) db()->query('SELECT COUNT(*) FROM users')->fetchColumn());
        same('13', (string) db()->query('SELECT COUNT(*) FROM films')->fetchColumn());
        same(403, $v->get('/admin/setup')[0]);
        same(403, $v->post('/admin/setup', ['key' => 'test-key', 'username' => 'other'] + $form)[0]);
        same('1', (string) db()->query('SELECT COUNT(*) FROM users')->fetchColumn());
    });
});
test('admin pages open only after logging in and close on log out', function () {
    fresh_db(); create_user('studio', 'dev-password-123');
    with_site(getenv('VG_CONFIG'), function (string $base) {
        $v = new Visitor($base);
        same('/admin/login', sent_to($v->get('/admin/account')));
        $form = ['username' => 'studio', 'password' => 'dev-password-123'];
        ok(str_contains($v->post('/admin/login', $form)[2], 'name="password"'), 'a login without a token must not work');
        same('/admin/login', sent_to($v->get('/admin/account')));
        same('/admin/', sent_to($v->post('/admin/login', $form + ['csrf' => $v->token('/admin/login')])));
        [$status, $headers] = $v->get('/admin/account');
        same(200, $status);
        ok(preg_match('/^Cache-Control: no-store/mi', $headers) && preg_match('/^X-Frame-Options: DENY/mi', $headers), 'headers');
        $v->get('/admin/logout');
        same(200, $v->get('/admin/account')[0], 'a plain link must not log you out');
        same('/admin/login', sent_to($v->post('/admin/logout', ['csrf' => $v->token('/admin/account')])));
        same('/admin/login', sent_to($v->get('/admin/account')));
    });
});
test('a changed password signs out other sessions but not this one', function () {
    fresh_db(); create_user('studio', 'dev-password-123');
    with_site(getenv('VG_CONFIG'), function (string $base) {
        [$here, $there] = [new Visitor($base), new Visitor($base)];
        foreach ([$here, $there] as $v) $v->post('/admin/login', ['username' => 'studio', 'password' => 'dev-password-123', 'csrf' => $v->token('/admin/login')]);
        $form = ['csrf' => $here->token('/admin/account'), 'current' => 'dev-password-123', 'new' => 'another-password-456', 'repeat' => 'another-password-456'];
        ok(str_contains($here->post('/admin/account', ['repeat' => 'different-1234'] + $form)[2], 'do not match'));
        same('/admin/account', sent_to($here->post('/admin/account', $form)));
        same(200, $here->get('/admin/account')[0]);
        same('/admin/login', sent_to($there->get('/admin/account')));
    });
});
