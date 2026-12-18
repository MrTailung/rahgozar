<?php
require dirname(__DIR__, 2).'/app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
echo json_encode(bench_run(true), JSON_UNESCAPED_UNICODE);
