<?php
$root = dirname(__DIR__);
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$blocked = preg_match('#^/(includes|tests|docs|components|website-data)(/|$)#i', $path)
    || preg_match('#/(error_log|config(\.example)?\.php[^/]*|config\.php~|[^/]*\.(md|sql|bak|old|swp))$#i', $path)
    || preg_match('#/\.(?!well-known/)#i', $path)
    || (preg_match('#^/uploads(/|$)#i', $path) && !preg_match('#/[A-Za-z0-9_-]+\.(jpe?g|png|webp|mp4)$#iD', $path));
if ($blocked) { http_response_code(403); exit('Forbidden'); }
if (is_dir($root . $path) && is_file($root . rtrim($path, '/') . '/index.php')) $target = rtrim($path, '/') . '/index.php';
elseif (is_file($root . $path)) return false;
elseif (is_file($root . $path . '.php')) $target = $path . '.php';
else { http_response_code(404); $target = '/404.php'; }
$_SERVER['SCRIPT_NAME'] = $target;
chdir(dirname($root . $target));
require $root . $target;
