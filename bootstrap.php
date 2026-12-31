<?php
define('BASE_PATH', __DIR__);

require_once BASE_PATH . '/includes/db.php';
require_once BASE_PATH . '/includes/video.php';
require_once BASE_PATH . '/includes/content.php';

// Auto page key (can override per page)
$current_page ??= basename($_SERVER['SCRIPT_NAME'], '.php');
?>