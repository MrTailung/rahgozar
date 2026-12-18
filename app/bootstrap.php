<?php
define('ROOT_DIR', dirname(__DIR__));
define('DATA_DIR', ROOT_DIR.'/data');
define('STORE_DIR', DATA_DIR.'/cache');
define('IMG_DIR', ROOT_DIR.'/public/cache');
foreach ([DATA_DIR, STORE_DIR, IMG_DIR] as $dir) if (!is_dir($dir)) @mkdir($dir, 0775, true);
require_once __DIR__.'/lang.php';
require_once __DIR__.'/libs.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !empty($_SERVER['HTTP_ORIGIN'])){
    $o = parse_url($_SERVER['HTTP_ORIGIN']);
    if (($o['host'] ?? '').(isset($o['port']) ? ':'.$o['port'] : '') !== ($_SERVER['HTTP_HOST'] ?? '')){ http_response_code(403); exit; }
}
