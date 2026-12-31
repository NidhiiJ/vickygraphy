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

foreach (glob(__DIR__ . '/*_test.php') as $file) require $file;

$failed = 0;
foreach ($tests as $name => $fn) {
    try { $fn(); echo "ok   $name\n"; }
    catch (Throwable $ex) { $failed++; echo "FAIL $name: {$ex->getMessage()}\n"; }
}
echo count($tests) - $failed, ' passed, ', $failed, " failed\n";
exit($failed ? 1 : 0);
