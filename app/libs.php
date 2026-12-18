<?php
    ini_set('display_errors','0');
    include_once(__DIR__.'/providers.php');
    function html_parse($chid,$next){
        $html = curl_auto($next == 0 ? $chid : $chid.'?before='.$next);
        if (stripos($html,'</header>')===false || stripos($html,'</main>')===false){
            http_response_code(400);die;
        }
        if ($next == 0) info_save($chid,$html);
        $html = preg_replace_callback('~data-webp="https://([^"]+)"~', function($m){ return 'data-webp="proxy.php?url='.bin2hex($m[1]).'"'; }, $html);
        $html = str_ireplace("background-image:url('//","background-temp:url('//",$html);
        while (stripos($html,"background-image:url('https://")!==false){
            $pic = str_ireplace(['"',"'"],'',str_find($html,["background-image:url('https://"],')'));
            $html = str_ireplace("https://".$pic,"proxy.php?url=".bin2hex($pic),$html);
        }
        while (stripos($html,'<img src="https://')!==false){
            $pic = str_find($html,['<img src="https://'],'"');
            $html = str_ireplace("https://".$pic,"proxy.php?url=".bin2hex($pic),$html);
        }
        while (stripos($html,'<time datetime="')!==false){
            $time = str_find($html,['<time datetime="'],'"');
            $traw = str_find($html,['datetime="','*<time '],'</time>');
            $html = str_ireplace($traw,'class="time">'.date_easy_read($time),$html);
        }
        $chanpic = str_find($html,['tgme_page_photo_image','src="'],'"');
        $content = str_find($html,['</header>'],'</main>').'</main>';
        if (stripos($content,'messages_more_wrap')!==false){
            $link = str_find($content,['messages_more_wrap','>'],'</div>');
            $data = str_find($content,['messages_more_wrap','data-before="'],'"');
            $content = str_ireplace($link,'<a class="tme_messages_more" href="#" onclick="load_more('.$data.',\''.$chid.'\',this)"></a>',$content);
        }
        if (stripos($content,'data-after=')!==false){
            $content = str_ireplace('<a '.str_find($content,['data-after=','*<a'],'</a>').'</a>','',$content);
        }
        if ($next == 0){
            $subscribers = str_find($html,['<div class="tgme_header_counter">'],'</div>');
            $channelname = str_find($html,['<div class="tgme_header_title">'],'</div>');
            setcookie('lastread_'.$chid,(string)(info_load($chid)['last'] ?? 0),time() + 30*24*60*60,"/");
            $content = '<header class="tgme_header search_collapsed"><div class="menu_channel_header"><div class="menu_channel_avatar"><img src="'.$chanpic.'"></div><div class="menu_channel_info"><p>'.strip_tags($channelname).'</p><span>'.$subscribers.'</span></div></div></header>' . $content;
        }
        if (!empty($GLOBALS['ez_offline'])){
            $content = '<div class="ez-offline" dir="auto">'.t('offline').' '.date_convert('@'.$GLOBALS['ez_offline']).'</div>'.$content;
        }
        if (!empty($GLOBALS['ez_archive'])){
            $content = '<div class="ez-offline" dir="auto">'.t('archive').'</div>'.$content;
        }
        if (!auto_media()) $content = defer_media($content);
        echo $content;die;
    }
    function info_load($chid){
        $file = STORE_DIR.'/'.$chid.'.json';
        $data = file_exists($file) ? json_decode(file_get_contents($file), true) : null;
        return is_array($data) ? $data : [];
    }
    function info_save($chid,$html){
        if (stripos($html,'<meta property="og:title" content="')===false) return;
        $json = ['name'=>str_find($html,['<meta property="og:title" content="'],'"'), 'desc'=>'', 'avatar'=>'', 'date'=>0, 'last'=>0, 'verified'=>false];
        $pic  = str_find($html,['<meta property="og:image" content="https://'],'"');
        if ($pic){
            $hash = md5($pic);
            if (curl_download("https://".$pic,$hash.'.jpg')!==false) $json['avatar'] = 'cache/'.$hash.'.jpg';
        }
        if (stripos($html,'data-post="')!==false){
            $lastpost = str_find($html,['*data-post="'],false);
            $json['last'] = intval(str_find($lastpost,['/'],'"'));
            if (stripos($lastpost,'tgme_widget_message_text')!==false){
                $json['desc'] = strip_tags(str_find($lastpost,['tgme_widget_message_text','>'],'</div>'));
            }else{
                $json['desc'] = t('file');
            }
            if (stripos($lastpost,'<time datetime=')!==false){
                $json['date'] = intval(strtotime(str_find($lastpost,['<time datetime="'],'"')));
            }
        }
        $pos = stripos($html,'tgme_channel_info_header_title');
        $json['verified'] = $pos !== false && stripos(substr($html,$pos,600),'verified-icon') !== false;
        file_put_contents(STORE_DIR.'/'.$chid.'.json', json_encode($json), LOCK_EX);
    }
    function json_info($chid){
        if (isset($_GET['refresh'])){
            $html = curl_auto($chid);
            if (stripos($html,'<meta property="og:title" content="')===false){ http_response_code(400);die; }
            info_save($chid,$html);
        }
        $info = info_load($chid);
        $read = (int)($_COOKIE['lastread_'.$chid] ?? 0);
        $info['unread'] = $read > 0 ? max(0, min(($info['last'] ?? 0) - $read, 99)) : 0;
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode((object)$info);die;
    }
    function defer_media($html){
        $html = str_ireplace("background-image:url('proxy.php", "--media:url('proxy.php", $html);
        return preg_replace('~(<video\b[^>]*?)\ssrc=~i', '$1 preload="none" data-src=', $html);
    }
    function curl_setopts($ch,$headers=[],$resolve_ip=null,$resolve_host=null){
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_TIMEOUT       , 30);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, VERIFY_TLS);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, VERIFY_TLS ? 2 : 0);
        if (VERIFY_TLS && PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')){
            curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
        }
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        if ($resolve_ip !== null && $resolve_host !== null){
            curl_setopt($ch, CURLOPT_RESOLVE,[$resolve_host.':443:'.$resolve_ip]);
        }
        $headers[] = 'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36';
        $headers[] = 'Pragma: no-cache';
		$headers[] = 'Cache-Control: no-cache';
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }

    function str_find($str,$find,$end){
		$start = 0;
		for ($i=0;$i<count($find);$i++)
		{
			if (substr($find[$i],0,1)=='*'){
                $find[$i] = substr($find[$i],1);
                if ($start == 0){
                    $start = strrpos($str,$find[$i]);
                }else{
                    $start = strrpos($str,$find[$i],-(strlen($str)-$start));
                }
			}else{
				$start = stripos($str,$find[$i],$start);
			}
			if ($start === false) return false;
			$start += strlen($find[$i]);
		}
		if (is_bool($end)===true){
			if ($end == false){
				return trim(substr($str,$start));
			}else{
				return trim(substr($str,0,$start));
			}
		}else{
			$fin = stripos($str,$end,$start);
			if ($fin === false) return false;
			return trim(substr($str,$start,($fin-$start)));
		}
	}

    function channel_row($chid,$item){
        $colors = ['#2b8fe0','#9b30d0','#2fb844','#0b3f73','#fb7a0a','#45872b','#a52424','#048c84'];
        $esc    = function($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
        $title  = html_entity_decode($item['name'] ?? $chid, ENT_QUOTES, 'UTF-8');
        $desc   = isset($item['desc']) ? '' : 'data-t="notopened"';
        $text   = isset($item['desc']) ? html_entity_decode($item['desc'], ENT_QUOTES, 'UTF-8') : t('notopened');
        $avatar = !empty($item['avatar']) ? '<img src="'.$esc($item['avatar']).'" alt="">' : '';
        return '<div data-date="'.(int)($item['date'] ?? 0).'" class="menu_channel_wrapper'.(!empty($item['verified']) ? ' is-verified' : '').'" chid="'.$esc($chid).'">'
            .'<div class="menu_channel_avatar" style="background:'.$colors[abs(crc32($chid)) % count($colors)].'"><p>'.$esc(strtoupper(substr($chid,0,1))).'</p>'.$avatar.'</div>'
            .'<div class="menu_channel_info"><p dir="auto">'.$esc($title).'</p><span dir="auto" '.$desc.'>'.$esc($text).'</span></div>'
            .'<div class="menu_channel_stats"></div>'
            .'<button type="button" class="ch-del" data-name="'.$esc($chid).'" data-t-aria="delch" aria-label="'.$esc(t('delch')).'">✕</button>'
            .'</div>';
    }
    function channels_file(){ return DATA_DIR.'/channels.json'; }
    function channels_save($list){
        return file_put_contents(channels_file(), json_encode(array_values($list)), LOCK_EX) !== false;
    }
    function file_parse(){
        $old = DATA_DIR.'/channels.txt';
        if (!file_exists(channels_file()) && file_exists($old)){
            $names = preg_split('/\s+/', strtolower(file_get_contents($old)), -1, PREG_SPLIT_NO_EMPTY);
            $names = array_map(function($n){ return preg_replace('/[^a-z0-9_]/', '', basename(rtrim($n, '/'))); }, $names);
            if (channels_save(array_unique(array_filter($names)))) @unlink($old);
        }
        $list = file_exists(channels_file()) ? json_decode(file_get_contents(channels_file()), true) : [];
        return is_array($list) ? $list : [];
    }
    function date_easy_read($datetime){
        $date = date_convert($datetime);
        $today = substr(date_convert(date('Y-m-d H:i:s',strtotime('now'))),0,10);
        $yesterday = substr(date_convert(date('Y-m-d H:i:s',strtotime('-24 Hours'))),0,10);
        if (stripos($date,$today)!==false){
            return str_ireplace($today,'Today',$date);
        }
        if (stripos($date,$yesterday)!==false){
            return str_ireplace($yesterday,'Yesterday',$date);
        }else{
            return $date;
        }
    }
    function date_convert($datetime){
        $dt = new DateTime($datetime);
        $dt->setTimezone(new DateTimeZone('Asia/Tehran'));
        $gy = (int)$dt->format('Y');
        $gm = (int)$dt->format('m');
        $gd = (int)$dt->format('d');
        if (lang() === 'en') return $dt->format('Y-m-d H:i');
        $time = $dt->format('H:i');
        $g_d_m = array(0,31,59,90,120,151,181,212,243,273,304,334);
        if ($gy > 1600) {
            $jy = 979;
            $gy -= 1600;
        } else {
            $jy = 0;
            $gy -= 621;
        }
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = (365 * $gy) + floor(($gy2 + 3) / 4) - floor(($gy2 + 99) / 100) + floor(($gy2 + 399) / 400) - 80 + $gd + $g_d_m[$gm - 1];
        $jy += 33 * floor($days / 12053);
        $days %= 12053;
        $jy += 4 * floor($days / 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += floor(($days - 1) / 365);
            $days = ($days - 1) % 365;
        }
        $jm = ($days < 186) ? 1 + floor($days / 31) : 7 + floor(($days - 186) / 30);
        $jd = 1 + (($days < 186) ? ($days % 31) : (($days - 186) % 30));
        return sprintf('%04d-%02d-%02d %s', $jy, $jm, $jd, $time);
    }
