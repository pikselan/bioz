<?php

declare(strict_types=1);

// Router for PHP's built-in development server:
//   php -S 127.0.0.1:8000 -t public public/router.php
$path = (string) parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . rawurldecode($path);

if ($path !== '/' && strpos(rawurldecode($path), '..') === false && is_file($file) && substr($file, -4) !== '.php') {
    return false; // serve static asset as-is
}

require __DIR__ . '/index.php';
