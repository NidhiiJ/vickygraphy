<?php

/** Settings from the config file above the web root, or null if there is none. */
function vg_config(): ?array
{
    static $config = false;
    if ($config === false) {
        $file = getenv('VG_CONFIG') ?: dirname(BASE_PATH) . '/vickygraphy-config.php';
        $config = is_file($file) ? require $file : null;
    }
    return $config;
}

/** Database connection. Throws PDOException if the database can't be reached. */
function vg_db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = vg_config();
        if (!$c) {
            throw new RuntimeException('The database is not configured.');
        }
        $pdo = new PDO(
            "mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4",
            $c['db_user'],
            $c['db_pass'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
    return $pdo;
}

function vg_query(string $sql, array $params = []): PDOStatement
{
    $st = vg_db()->prepare($sql);
    $st->execute($params);
    return $st;
}

/** True once setup has created the tables and copied the original content in. */
function vg_installed(): bool
{
    static $installed = false;
    if (!$installed) {
        try {
            $installed = (bool) vg_query("SELECT 1 FROM settings WHERE name = 'seeded'")->fetchColumn();
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') { // anything but "table doesn't exist"
                throw $e;
            }
        }
    }
    return $installed;
}
