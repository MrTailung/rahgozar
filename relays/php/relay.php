<?php

const TOKEN = 'CHANGE_ME';
if (TOKEN === 'CHANGE_ME' || !hash_equals(TOKEN, (string)($_GET['token'] ?? ''))) { http_response_code(403); exit('forbidden'); }
$url = (string)($_GET['url'] ?? '');
$p = parse_url($url);
if (($p['scheme'] ?? '') !== 'https' || !preg_match('/(^|\.)(t\.me|telegram\.org|cdn-telegram\.org|telesco\.pe)$/i', $p['host'] ?? '')) { http_response_code(400); exit('bad url'); }
$ch = curl_init($url);
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>20, CURLOPT_USERAGENT=>'Mozilla/5.0', CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);
$body = curl_exec($ch);
if ($body === false) { http_response_code(502); exit('fetch failed'); }
http_response_code(curl_getinfo($ch, CURLINFO_HTTP_CODE));
header('Content-Type: '.(curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: 'text/html'));
echo $body;
