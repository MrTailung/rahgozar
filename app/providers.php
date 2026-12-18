<?php

if (!defined('AUTO_FASTEST'))   define('AUTO_FASTEST', true);
if (!defined('FORCE_PROVIDER')) define('FORCE_PROVIDER', '');
if (!defined('BENCH_TTL'))      define('BENCH_TTL', 600);
if (!defined('BENCH_TIMEOUT'))  define('BENCH_TIMEOUT', 7);
if (!defined('VERIFY_TLS'))    define('VERIFY_TLS', true); 
if (!defined('GOOGLE_IP'))      define('GOOGLE_IP', '216.239.38.120');

function provider_config(){
    static $cfg = null;
    if ($cfg !== null) return $cfg;
    $cfg = ['apps_script_id'=>'', 'apps_script_token'=>'', 'custom'=>[]];
    $f = DATA_DIR.'/providers.json';
    if (file_exists($f)){
        $j = json_decode(file_get_contents($f), true);
        if (is_array($j)) $cfg = array_merge($cfg, $j);
    }
    if (!is_array($cfg['custom'])) $cfg['custom'] = [];
    return $cfg;
}

function tg_image_host($host){
    return is_translate_goog($host) ? strtolower($host) : str_replace('.', '-', $host).'.translate.goog';
}

function gt_request($kind, $target, $ip, $hosts){
    if ($kind == 'page'){
        $front = $hosts[array_rand($hosts)];
        $sep   = (strpos($target,'?')===false) ? '?' : '&';
        return [
            'url'          => 'https://'.$front.'/s/'.$target.$sep.'_x_tr_sl=el&_x_tr_tl=en&_x_tr_hl=en&_x_tr_pto=wapp',
            'headers'      => ['Host: t-me.translate.goog'],
            'ip'           => $ip,
            'resolve_host' => $front,
        ];
    }
    $host = parse_url($target, PHP_URL_HOST);
    if (!$host) return null;
    return [
        'url'          => str_ireplace($host, 'www.google.com', $target),
        'headers'      => ['Host: '.tg_image_host($host)],
        'ip'           => $ip,
        'resolve_host' => 'www.google.com',
    ];
}

function custom_translate_request($kind, $target, $base_host, $base_path = ''){
    $base_host = strtolower(preg_replace('/:\d+$/', '', $base_host));
    if ($base_host === '') return null;
    if ($kind === 'page'){
        $channel = preg_replace('/[^a-zA-Z0-9_+-]/', '', (string)$target);
        if ($channel === '') return null;
        $path = rtrim($base_path, '/').'/s/'.$channel;
        return [
            'url' => 'https://'.$base_host.$path.'?_x_tr_sl=auto&_x_tr_tl=en&_x_tr_hl=en&_x_tr_pto=wapp',
            'headers' => ['Host: '.$base_host],
            'ip' => null,
            'resolve_host' => null,
        ];
    }
    if (substr($base_host, -14) !== 'translate.goog') return null;
    $original_host = parse_url($target, PHP_URL_HOST);
    if (!$original_host) return null;
    $image_host = tg_image_host($original_host);
    $path = parse_url($target, PHP_URL_PATH) ?: '/';
    $query = parse_url($target, PHP_URL_QUERY);
    return [
        'url' => 'https://www.google.com'.$path.($query !== null ? '?'.$query : ''),
        'headers' => ['Host: '.$image_host],
        'ip' => null,
        'resolve_host' => null,
    ];
}

function is_google_front($host){
    return (bool)preg_match('/(^|\.)google\.(com|[a-z]{2}|com?\.[a-z]{2})$/i', $host);
}

function is_translate_goog($host){
    return (bool)preg_match('/(^|\.)translate\.goog$/i', $host);
}

function relay_request($tpl, $full, $ip = null, $host_header = null){
    $url  = str_replace(['{url}','{rawurl}'], [rawurlencode($full), $full], $tpl);
    $host = parse_url($url, PHP_URL_HOST);
    return [
        'url'          => $url,
        'headers'      => $host_header ? ['Host: '.$host_header] : [],
        'ip'           => $ip ?: null,
        'resolve_host' => $ip ? $host : null,
    ];
}

function provider_defs(){
    static $defs = null;
    if ($defs !== null) return $defs;
    $cfg = provider_config();
    $google_hosts = ['safebrowsing.google.com','images.google.com','maps.google.com','news.google.com','scholar.google.com','meet.google.com','mail.google.com','drive.google.com','www.google.com'];
    $defs = [];

    $defs[] = ['name'=>'google_translate', 'note'=>'گوگل ترنسلیت - آی‌پی ثابت', 'pages'=>true, 'images'=>true,
        'req'=>function($kind,$t) use ($google_hosts){ return gt_request($kind,$t,GOOGLE_IP,$google_hosts); }];

    $defs[] = ['name'=>'google_translate_dns', 'note'=>'گوگل ترنسلیت - با DNS سیستم', 'pages'=>true, 'images'=>true,
        'req'=>function($kind,$t) use ($google_hosts){ return gt_request($kind,$t,null,$google_hosts); }];

    $defs[] = ['name'=>'google_com', 'note'=>'google.com', 'pages'=>true, 'images'=>true,
        'req'=>function($kind,$t){ return gt_request($kind,$t,null,['google.com']); }];

    $fronts = ['images','maps','news','scholar','meet','mail','drive','safebrowsing','play','docs','calendar','accounts'];
    foreach ($fronts as $sub){
        $h = $sub.'.google.com';
        $defs[] = ['hidden'=>true, 'name'=>'google_'.$sub, 'note'=>$h.' (تست‌نشده)', 'pages'=>true, 'images'=>true,
            'req'=>function($kind,$t) use ($h){ return gt_request($kind,$t,null,[$h]); }];
    }

    foreach (['telegram_me'=>'telegram.me', 'telegram_dog'=>'telegram.dog'] as $n=>$h){
        $defs[] = ['hidden'=>true, 'name'=>$n, 'note'=>$h.' (تست‌نشده)', 'pages'=>true, 'images'=>false,
            'req'=>function($kind,$t) use ($h){
                if ($kind != 'page') return null;
                return ['url'=>'https://'.$h.'/s/'.$t, 'headers'=>[], 'ip'=>null, 'resolve_host'=>null];
            }];
    }

    if (trim((string)$cfg['apps_script_id']) !== ''){
        $id  = trim($cfg['apps_script_id']);
        $tok = trim((string)$cfg['apps_script_token']);
        $defs[] = ['name'=>'google_apps_script', 'note'=>'گوگل اپس‌اسکریپت (ریلی شخصی خودت)', 'pages'=>true, 'images'=>false,
            'req'=>function($kind,$t) use ($id,$tok){
                if ($kind != 'page') return null;
                $u = 'https://www.google.com/macros/s/'.rawurlencode($id).'/exec?url='.rawurlencode('https://t.me/s/'.$t).($tok !== '' ? '&token='.rawurlencode($tok) : '');
                return ['url'=>$u, 'headers'=>['Host: script.google.com'], 'ip'=>GOOGLE_IP, 'resolve_host'=>'www.google.com'];
            }];
    }

    foreach ($cfg['custom'] as $c){
        if (!is_array($c) || empty($c['name'])) continue;
        $name = preg_replace('/[^a-z0-9_\-]/i', '', $c['name']);
        if ($name === '') continue;
        $type = isset($c['type']) ? $c['type'] : 'relay';
        $note = isset($c['note']) ? $c['note'] : 'سرویس دلخواه';
        if ($type == 'gt_front' && !empty($c['base_url'])){
            $base = parse_url(trim($c['base_url']));
            if (!$base || empty($base['host']) || strtolower($base['scheme'] ?? '') !== 'https') continue;
            $base_host = $base['host'];
            $base_path = isset($base['path']) ? $base['path'] : '';
            $supports_images = substr(strtolower($base_host), -14) === 'translate.goog';
            $front = null;
            if (is_google_front($base_host)) $front = strtolower($base_host);
            elseif (is_translate_goog($base_host)) $front = 'www.google.com';
            if ($front !== null){
                $defs[] = ['name'=>$name, 'note'=>$note, 'pages'=>true, 'images'=>true,
                    'req'=>function($kind,$t) use ($front){ return gt_request($kind,$t,GOOGLE_IP,[$front]); }];
            } else {
                $defs[] = ['name'=>$name, 'note'=>$note, 'pages'=>true, 'images'=>$supports_images,
                    'req'=>function($kind,$t) use ($base_host,$base_path){
                        return custom_translate_request($kind,$t,$base_host,$base_path);
                    }];
            }
        } elseif ($type == 'relay' && !empty($c['url'])){
            $tpl = $c['url']; $ip = isset($c['ip']) ? $c['ip'] : null; $hh = isset($c['host_header']) ? $c['host_header'] : null;
            $img = !empty($c['images']);
            $defs[] = ['name'=>$name, 'note'=>$note, 'pages'=>true, 'images'=>$img,
                'req'=>function($kind,$t) use ($tpl,$ip,$hh,$img){
                    if ($kind == 'image' && !$img) return null;
                    return relay_request($tpl, $kind=='page' ? 'https://t.me/s/'.$t : $t, $ip, $hh);
                }];
        } elseif ($type == 'front' && !empty($c['front_hosts']) && !empty($c['host_header'])){
            $hosts = (array)$c['front_hosts']; $ip = isset($c['ip']) ? $c['ip'] : null; $hh = $c['host_header'];
            $tp = isset($c['page_path']) ? $c['page_path'] : '/s/{chan}';
            $defs[] = ['name'=>$name, 'note'=>$note, 'pages'=>true, 'images'=>false,
                'req'=>function($kind,$t) use ($hosts,$ip,$hh,$tp){
                    if ($kind != 'page') return null;
                    $front = $hosts[array_rand($hosts)];
                    return ['url'=>'https://'.$front.str_replace('{chan}', $t, $tp), 'headers'=>['Host: '.$hh], 'ip'=>$ip ?: null, 'resolve_host'=>$front];
                }];
        }
    }
    $removed = (array)($cfg['removed'] ?? []);
    $defs = array_values(array_filter($defs, function($d) use ($removed){ return !in_array($d['name'], $removed, true); }));
    return $defs;
}

function provider_fetch($p, $kind, $target, $try = 0, $timeout = 30){
    $out = ['ok'=>false, 'body'=>'', 'err'=>'', 'ms'=>0, 'code'=>0];
    $r = $p['req']($kind, $target);
    if (!$r){ $out['err'] = 'unsupported'; return $out; }
    $ch = curl_init($r['url']);
    curl_setopts($ch, $r['headers'], $r['ip'], $r['resolve_host']);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    if ($try > 0){
        curl_setopt($ch, CURLOPT_SSLVERSION, CURL_SSLVERSION_TLSv1_2);
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
        $ciphers = ['ECDHE-ECDSA-AES128-GCM-SHA256','ECDHE-RSA-AES128-GCM-SHA256','ECDHE-ECDSA-AES256-GCM-SHA384','ECDHE-RSA-AES256-GCM-SHA384'];
        shuffle($ciphers);
        curl_setopt($ch, CURLOPT_SSL_CIPHER_LIST, implode(':', array_slice($ciphers, 0, rand(1, count($ciphers)))));
    }
    $body = curl_exec($ch);
    $out['code'] = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $out['ms']   = (int)round(curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000);
    if ($body === false){
        $out['err'] = 'cURL error ('.$p['name'].'): '.curl_error($ch);
        return $out;
    }
    return provider_judge($out, $body, $kind, $p['name']);
}

function provider_judge($out, $body, $kind, $name){
    if ($kind == 'page'){
        if (trim($body) !== '' && stripos($body, 'tgme_') !== false){
            $out['ok'] = true; $out['body'] = $body;
        } else {
            $out['err'] = 'bad response ('.$name.') HTTP '.$out['code'];
        }
    } else {
        if ($out['code'] == 200 && strlen($body) > 100 && substr($body, 0, 1) !== '<'){
            $out['ok'] = true; $out['body'] = $body;
        } else {
            $out['err'] = 'bad image response ('.$name.') HTTP '.$out['code'];
        }
    }
    return $out;
}

function bench_path(){ return STORE_DIR.'/provider_rank.json'; }

function bench_load(){
    $f = bench_path();
    if (!file_exists($f)) return null;
    $j = json_decode(@file_get_contents($f), true);
    return (is_array($j) && isset($j['ts'])) ? $j : null;
}

function bench_fresh($rank){
    if (!$rank) return false;
    $ttl = empty($rank['order']) ? 30 : BENCH_TTL; 
    return (time() - $rank['ts']) < $ttl;
}

function bench_invalidate(){
    $r = bench_load();
    if ($r && time() - $r['ts'] > 60){
        $r['ts'] = 0;
        @file_put_contents(bench_path(), json_encode($r, JSON_UNESCAPED_UNICODE));
    }
}

function bench_run($force = false){
    if (!is_dir(IMG_DIR)) @mkdir(IMG_DIR);
    $lock = @fopen(STORE_DIR.'/provider_rank.lock', 'c');
    if ($lock) flock($lock, LOCK_EX);
    if (!$force){
        $old = bench_load();
        if (bench_fresh($old)){
            if ($lock){ flock($lock, LOCK_UN); fclose($lock); }
            return $old;
        }
    }
    $chan = 'telegram';
    if (file_exists(channels_file()) || file_exists(DATA_DIR.'/channels.txt')){
        $list = file_parse();
        if (count($list) > 0) $chan = $list[0];
    }
    $mh = curl_multi_init();
    $handles = []; $results = [];
    foreach (provider_defs() as $p){
        if (empty($p['pages'])) continue;
        $r = $p['req']('page', $chan);
        if (!$r) continue;
        $ch = curl_init($r['url']);
        curl_setopts($ch, $r['headers'], $r['ip'], $r['resolve_host']);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
        curl_setopt($ch, CURLOPT_TIMEOUT, BENCH_TIMEOUT);
        curl_multi_add_handle($mh, $ch);
        $handles[$p['name']] = [$ch, $p];
    }
    do {
        $st = curl_multi_exec($mh, $running);
        if ($running) curl_multi_select($mh, 0.2);
    } while ($running > 0 && $st == CURLM_OK);
    while (curl_multi_info_read($mh) !== false) { }

    foreach ($handles as $name => $hp){
        list($ch, $p) = $hp;
        $out = ['ok'=>false, 'body'=>'', 'err'=>'', 'ms'=>0, 'code'=>0];
        $out['code'] = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $out['ms']   = (int)round(curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000);
        if (curl_errno($ch)){
            $out['err'] = curl_error($ch);
        } else {
            $out = provider_judge($out, (string)curl_multi_getcontent($ch), 'page', $name);
        }
        curl_multi_remove_handle($mh, $ch);
        $results[$name] = ['ok'=>$out['ok'], 'ms'=>$out['ms'], 'code'=>$out['code'], 'err'=>$out['ok'] ? '' : $out['err'], 'note'=>$p['note'], 'hidden'=>!empty($p['hidden'])];
    }
    $okms = [];
    foreach ($results as $n => $r) if ($r['ok']) $okms[$n] = $r['ms'];
    asort($okms);
    $rank = ['ts'=>time(), 'channel'=>$chan, 'order'=>array_keys($okms), 'results'=>$results];
    @file_put_contents(bench_path(), json_encode($rank, JSON_UNESCAPED_UNICODE));
    if ($lock){ flock($lock, LOCK_UN); fclose($lock); }
    return $rank;
}

function provider_order(){
    static $cache = null;
    if ($cache !== null) return $cache;
    $byname = [];
    foreach (provider_defs() as $d) $byname[$d['name']] = $d;
    $rank = AUTO_FASTEST ? bench_run(false) : null;
    $ordered = [];
    if ($rank){
        foreach ($rank['order'] as $n){
            if (!isset($byname[$n])) continue;
            $d = $byname[$n]; $d['bench_ok'] = true; $ordered[] = $d; unset($byname[$n]);
        }
    }
    foreach ($byname as $d){
        $d['bench_ok'] = $rank ? false : null;
        $ordered[] = $d;
    }
    if (FORCE_PROVIDER !== ''){
        foreach ($ordered as $i => $d){
            if ($d['name'] === FORCE_PROVIDER){
                unset($ordered[$i]);
                $d['bench_ok'] = null;
                array_unshift($ordered, $d);
                $ordered = array_values($ordered);
                break;
            }
        }
    }
    $selected = isset($_COOKIE['rahgozar_provider']) ? (string)$_COOKIE['rahgozar_provider'] : 'auto';
    $selected = preg_replace('/[^a-z0-9_\-]/i', '', $selected);
    if ($selected !== '' && $selected !== 'auto'){
        foreach ($ordered as $i => $d){
            if ($d['name'] === $selected){
                unset($ordered[$i]);
                $d['bench_ok'] = null;
                array_unshift($ordered, $d);
                $ordered = array_values($ordered);
                break;
            }
        }
    }
    return $cache = $ordered;
}

function snapshot_path($chid){ return STORE_DIR.'/page_'.$chid.'.html'; }
function snapshot_load($params){
    if (strpos($params,'?') !== false) return false;
    $f = snapshot_path(preg_replace('/[^a-z0-9_]/i', '', $params));
    if (!file_exists($f)) return false;
    $GLOBALS['ez_offline'] = filemtime($f);
    if (!headers_sent()) header('X-Rahgozar-Provider: offline');
    return file_get_contents($f);
}

function curl_auto($params){
    $order = provider_order();
    $res   = 'cURL error: no providers configured';
    $laps  = AUTO_FASTEST ? 1 : 2;
    $rank = AUTO_FASTEST ? bench_load() : null;
    if ($rank && empty($rank['order']) && bench_fresh($rank)){
        $snap = snapshot_load($params);
        if ($snap !== false) return $snap;
    }
    for ($lap = 0; $lap < $laps; $lap++){
        foreach ($order as $i => $p){
            if (empty($p['pages'])) continue;
            $known_bad = ($p['bench_ok'] === false);
            for ($try = 0; $try <= 1; $try++){
                $r = provider_fetch($p, 'page', $params, $try, $known_bad ? 8 : 30);
                if ($r['ok']){
                    if (!headers_sent()) header('X-Rahgozar-Provider: '.$p['name']);
                    if ($i > 0 && $order[0]['bench_ok'] === true) bench_invalidate();
                    if (strpos($params,'?') === false){
                        @file_put_contents(snapshot_path(preg_replace('/[^a-z0-9_]/i', '', $params)), $r['body']);
                    }
                    return $r['body'];
                }
                $res = $r['err'];
                if ($known_bad) break;
                if (stripos($res, 'timed out') === false && stripos($res, 'timeout') === false) break;
            }
        }
    }
    $snap = snapshot_load($params);
    if ($snap !== false) return $snap;
    if (strpos($params,'?') === false){
        $p = ['name'=>'wayback', 'req'=>function($kind,$t){
            return ['url'=>'https://web.archive.org/web/2id_/https://t.me/s/'.$t, 'headers'=>[], 'ip'=>null, 'resolve_host'=>null];
        }];
        $r = provider_fetch($p, 'page', preg_replace('/[^a-z0-9_]/i','',$params), 0, 12);
        if ($r['ok']){
            $GLOBALS['ez_archive'] = true;
            if (!headers_sent()) header('X-Rahgozar-Provider: wayback');
            return $r['body'];
        }
    }
    return $res;
}

function curl_download($url, $name){
    if (file_exists(IMG_DIR.'/'.$name)) return true;
    $host = parse_url($url, PHP_URL_HOST);
    if (!$host) return false;
    $tg_host = (bool)preg_match('/(^|\.)(telegram\.org|cdn-telegram\.org|telesco\.pe|t\.me)$/i', $host);
    $attempts = 0;
    foreach (provider_order() as $p){
        if (empty($p['images'])) continue;
        if (!$tg_host && strpos($p['name'], 'google_') !== 0) continue;
        if ($attempts++ >= 4) break;
        $r = provider_fetch($p, 'image', $url, 0, ($p['bench_ok'] === false) ? 8 : 30);
        if ($r['ok']){
            if (!is_dir(IMG_DIR)) @mkdir(IMG_DIR);
            file_put_contents(IMG_DIR.'/'.$name, $r['body']);
            return true;
        }
    }
    return false;
}
