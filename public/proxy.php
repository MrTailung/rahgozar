<?php
    require dirname(__DIR__).'/app/bootstrap.php';

    if (isset($_GET['next']) && isset($_GET['chid'])){
        html_parse(preg_replace('/[^a-z0-9_]/i','',$_GET['chid']),(int)$_GET['next']);
    }
    if (isset($_GET['info'])){
        json_info(preg_replace('/[^a-z0-9_]/i','',$_GET['info']));
    }
    if (!isset($_GET['url'])) {
        http_response_code(404);die;
    }
    $pic = @hex2bin($_GET['url']);
    $host = $pic === false ? '' : (string)parse_url('https://'.$pic, PHP_URL_HOST);
    if (!preg_match('/(^|\.)(t\.me|telegram\.org|cdn-telegram\.org|telesco\.pe|translate\.goog)$/i', $host)){
        http_response_code(400);die;
    }
    $hash = md5($pic);
    if (curl_download("https://".$pic,$hash.'.jpg')===false){
        http_response_code(400);
    }else{
        header('Content-Type: image/jpeg');
        header('Location: cache/'.$hash.'.jpg');
    }