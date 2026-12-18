<?php
require dirname(__DIR__, 2).'/app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

function reply($data, $status = 200){
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(['error'=>t('badreq')], 405);

$action = $_POST['action'] ?? '';
$name = strtolower(trim((string)($_POST['name'] ?? '')));
$name = preg_replace('~^(https?://)?(www\.)?((t|telegram)\.(me|dog)/)?(s/)?@?~', '', $name);
$name = explode('/', explode('?', $name)[0])[0];
if (!preg_match('/^[a-z][a-z0-9_]{3,31}$/', $name)) reply(['error'=>t('badch')], 400);

$channels = file_parse();
if ($action === 'add'){
    if (in_array($name, $channels, true)) reply(['error'=>t('dup')], 409);
    $channels[] = $name;
} elseif ($action === 'delete'){
    $channels = array_values(array_diff($channels, [$name]));
} else {
    reply(['error'=>t('badreq')], 400);
}
if (!channels_save($channels)) reply(['error'=>t('nosave')], 500);
@unlink(bench_path());
reply(['ok'=>true, 'name'=>$name, 'html'=>$action === 'add' ? channel_row($name, info_load($name)) : '']);
