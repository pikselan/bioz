<?php

declare(strict_types=1);

namespace Bioz\Core;

/** Minimal PSR-4 autoloader (no Composer required on shared hosting). */
final class Autoloader
{
    const NAMESPACES = [
        'Bioz\\Core\\' => 'core/',
        'Bioz\\Controllers\\' => 'controllers/',
        'Bioz\\Models\\' => 'models/',
        'Bioz\\Services\\' => 'services/',
        'Bioz\\Tests\\' => 'tests/',
    ];

    public static function register(string $basePath): void
    {
        spl_autoload_register(static function (string $class) use ($basePath): void {
            foreach (self::NAMESPACES as $prefix => $directory) {
                if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
                    continue;
                }
                $file = $basePath . '/' . $directory . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                if (is_file($file)) {
                    require $file;
                }
                return;
            }
        });
    }
}
