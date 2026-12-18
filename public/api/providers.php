<?php
require dirname(__DIR__, 2).'/app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

function reply($data, $status = 200){
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function save_config($cfg){
    $json = json_encode($cfg, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    if (file_put_contents(DATA_DIR.'/providers.json', $json, LOCK_EX) === false) reply(['error'=>t('nosave')], 500);
    @unlink(bench_path());
}

$cfg = provider_config();
$custom = array_column($cfg['custom'], 'name');
$visible = [];
foreach (provider_defs() as $p) if (empty($p['hidden'])) $visible[] = $p['name'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST'){
    $current = $_COOKIE['rahgozar_provider'] ?? 'auto';
    if (!in_array($current, $visible, true)) $current = 'auto';
    $list = [];
    foreach ($visible as $n) $list[] = ['name'=>$n, 'custom'=>in_array($n, $custom, true)];
    reply(['current'=>$current, 'list'=>$list, 'removed'=>count((array)($cfg['removed'] ?? []))]);
}

$action = $_POST['action'] ?? '';
$name = preg_replace('/[^a-z0-9_\-]/i', '', (string)($_POST['name'] ?? ''));

if ($action === 'select'){
    if ($name !== 'auto' && !in_array($name, $visible, true)) reply(['error'=>t('nosv')], 400);
    setcookie('rahgozar_provider', $name, ['expires'=>time()+31536000, 'path'=>'/', 'samesite'=>'Lax']);
    reply(['ok'=>true]);
}

if ($action === 'delete'){
    $cfg['custom'] = array_values(array_filter($cfg['custom'], function($c) use ($name){ return preg_replace('/[^a-z0-9_\-]/i', '', $c['name'] ?? '') !== $name; }));
    if (!in_array($name, $custom, true) && in_array($name, $visible, true)) $cfg['removed'][] = $name;
    save_config($cfg);
    reply(['ok'=>true]);
}

if ($action === 'restore'){
    unset($cfg['removed']);
    save_config($cfg);
    reply(['ok'=>true]);
}

if ($action === 'add'){
    $url = trim((string)($_POST['url'] ?? ''));
    if ($url !== '' && strpos($url, '://') === false) $url = 'https://'.$url;
    $u = parse_url($url);
    $host = strtolower($u['host'] ?? '');
    if (strtolower($u['scheme'] ?? '') !== 'https' || strpos($host, '.') === false || isset($u['user']) || filter_var($host, FILTER_VALIDATE_IP) || substr($host, -10) === '.localhost') reply(['error'=>t('badurl')], 400);
    if ($name === '') $name = substr(str_replace('.', '_', $host), 0, 40);
    foreach (provider_defs() as $p) if (strcasecmp($p['name'], $name) === 0) reply(['error'=>t('dupname')], 409);
    $cfg['custom'][] = ['name'=>$name, 'type'=>'gt_front', 'note'=>$host, 'base_url'=>rtrim($url, '/')];
    save_config($cfg);
    reply(['ok'=>true]);
}

reply(['error'=>t('badreq')], 400);
