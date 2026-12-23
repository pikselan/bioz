<?php

declare(strict_types=1);

namespace Bioz\Models;

/** Read-only access to the audiences in config/personas.php. */
final class Persona
{
    /** @var array|null */
    private static $all;

    /** @return array<string, array> keyed by the URL segment */
    public static function all(): array
    {
        if (self::$all === null) {
            self::$all = require dirname(__DIR__) . '/config/personas.php';
        }
        return self::$all;
    }

    public static function find(string $key): ?array
    {
        $all = self::all();
        return isset($all[$key]) ? $all[$key] + ['key' => $key] : null;
    }
}
