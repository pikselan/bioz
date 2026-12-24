<?php

declare(strict_types=1);

// Front controller: every request that is not an existing file ends up here.
require dirname(__DIR__) . '/core/bootstrap.php';

use Bioz\Core\HttpException;
use Bioz\Core\Request;

try {
    $app = bioz_app();
    try {
        $request = Request::capture();
    } catch (HttpException $exception) {
        http_response_code($exception->status());
        exit;
    }
    $response = $app->handle($request);
} catch (Throwable $exception) {
    error_log((string) $exception);
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Bioz sedang mengalami gangguan. Coba lagi beberapa saat.\n";
    exit;
}

$app->session()->save();
$response->send($request->method() === 'HEAD');

// Release the client before doing analytics / webhook work.
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
} elseif (function_exists('litespeed_finish_request')) {
    litespeed_finish_request();
} else {
    while (ob_get_level() > 0 && @ob_end_flush()) {
        // drain every output buffer
    }
    flush();
}
ignore_user_abort(true);
$app->runDeferred();
