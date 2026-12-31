<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
// Usage: php -d extension=gd tests/run.php
$testConfig = sys_get_temp_dir() . '/vg_test_config.php';
file_put_contents($testConfig, "<?php return ['db_host'=>'127.0.0.1','db_name'=>'vickygraphy_test','db_user'=>'root','db_pass'=>'','setup_key'=>'test-key'];");
putenv('VG_CONFIG=' . $testConfig);
require __DIR__ . '/../includes/db.php';

$root = new PDO('mysql:host=127.0.0.1', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$root->exec('CREATE DATABASE IF NOT EXISTS vickygraphy_test CHARACTER SET utf8mb4');

$tests = [];
function test(string $name, callable $fn): void { global $tests; $tests[$name] = $fn; }
function same($expected, $actual, string $msg = ''): void {
    if ($expected !== $actual) throw new Exception($msg . ' expected ' . var_export($expected, true) . ' got ' . var_export($actual, true));
}
function ok($value, string $msg = 'not true'): void { if (!$value) throw new Exception($msg); }
function fresh_db(): void {
    db()->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach (db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) db()->exec("DROP TABLE `$t`");
    db()->exec('SET FOREIGN_KEY_CHECKS=1');
    create_schema();
}

/** Runs the site on a spare port with the given config while $fn($baseUrl) runs. */
function with_site(string $config, callable $fn): mixed {
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    $log = tempnam(sys_get_temp_dir(), 'vg');
    $server = proc_open(
        [PHP_BINARY, '-d', 'extension=gd', '-S', "127.0.0.1:$port", 'tests/router.php'],
        [1 => ['file', $log, 'w'], 2 => ['file', $log, 'a']],
        $pipes, ROOT, ['VG_CONFIG' => $config] + getenv()
    );
    try {
        for ($i = 0; $i < 100 && !($up = @fsockopen('127.0.0.1', $port)); $i++) usleep(50000);
        if (!$up) throw new Exception('test server did not start');
        fclose($up);
        return $fn("http://127.0.0.1:$port");
    } finally {
        proc_terminate($server);
        proc_close($server);
    }
}

foreach (glob(__DIR__ . '/*_test.php') as $file) require $file;

$failed = 0;
foreach ($tests as $name => $fn) {
    try { $fn(); echo "ok   $name\n"; }
    catch (Throwable $ex) { $failed++; echo "FAIL $name: {$ex->getMessage()}\n"; }
}
echo count($tests) - $failed, ' passed, ', $failed, " failed\n";
exit($failed ? 1 : 0);
