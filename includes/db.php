<?php
defined('ROOT') || define('ROOT', dirname(__DIR__));

function load_config(): array {
    static $config;
    if ($config === null) {
        $file = getenv('VG_CONFIG') ?: ROOT . '/config.php';
        if (!is_file($file)) throw new PDOException('config.php is missing');
        $config = require $file;
    }
    return $config;
}

function db(): PDO {
    static $pdo, $failure;
    if ($failure) throw $failure; // during an outage, one timeout per request is enough
    if ($pdo === null) try {
        $c = load_config();
        $pdo = new PDO("mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4", $c['db_user'], $c['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 3, // public pages must not hang when the database is down
        ]);
    } catch (PDOException $ex) {
        throw $failure = $ex;
    }
    return $pdo;
}

function e(?string $v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }

function create_schema(): void {
    foreach (array_filter(array_map('trim', explode(';', file_get_contents(__DIR__ . '/schema.sql')))) as $sql) db()->exec($sql);
}
