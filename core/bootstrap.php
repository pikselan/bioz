<?php

declare(strict_types=1);

use Bioz\Core\Application;
use Bioz\Core\Autoloader;
use Bioz\Core\Env;

$basePath = dirname(__DIR__);

require_once __DIR__ . '/Autoloader.php';
require_once __DIR__ . '/helpers.php';

Autoloader::register($basePath);

// Timestamps are stored in UTC; presentation uses APP_TIMEZONE.
date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');

/**
 * Build the application. $overrides is merged over the file configuration
 * (used by the test-suite to point at a test database).
 */
if (!function_exists('bioz_app')) {
    function bioz_app(array $overrides = [], ?string $envFile = null): Application
    {
        $basePath = dirname(__DIR__);
        Env::load($envFile ?? $basePath . '/.env');

        $factory = require $basePath . '/config/config.php';
        $config = $factory($basePath);
        if (is_file($basePath . '/config/local.php')) {
            $config = array_replace_recursive($config, require $basePath . '/config/local.php');
        }
        if ($overrides !== []) {
            $config = array_replace_recursive($config, $overrides);
        }

        return new Application($config);
    }
}
