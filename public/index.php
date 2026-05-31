<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// 判断是否需要启动框架...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// 注册自动加载...
require __DIR__.'/../vendor/autoload.php';

// 启动应用...
$app = require_once __DIR__.'/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$response = $kernel->handle(
    $request = Request::capture()
)->send();

$kernel->terminate($request, $response);