<?php

declare(strict_types=1);

namespace Bioz\Core;

/** Reads KEY=VALUE pairs from a .env file. Real environment variables take precedence. */
final class Env
{
    /** @var array<string, string> */
    private static $values = [];

    public static function load(string $file): void
    {
        if (!is_file($file) || !is_readable($file)) {
            return;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                continue;
            }
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            $length = strlen($value);
            if ($length >= 2 && $value[0] === '"' && $value[$length - 1] === '"') {
                $value = str_replace(['\\n', '\\"'], ["\n", '"'], substr($value, 1, -1));
            } elseif ($length >= 2 && $value[0] === "'" && $value[$length - 1] === "'" && $key !== 'FRAME_ANCESTORS') {
                $value = substr($value, 1, -1);
            } else {
                // Strip trailing inline comments: VALUE   # comment
                $value = rtrim((string) preg_replace('/\s+#.*$/', '', $value));
            }
            self::$values[$key] = $value;
        }
    }

    public static function set(string $key, string $value): void
    {
        self::$values[$key] = $value;
    }

    public static function reset(): void
    {
        self::$values = [];
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $env = getenv($key);
        if ($env !== false && $env !== '') {
            return $env;
        }
        if (isset(self::$values[$key]) && self::$values[$key] !== '') {
            return self::$values[$key];
        }
        return $default;
    }

    public static function bool(string $key, bool $default): bool
    {
        $value = self::get($key);
        if ($value === null) {
            return $default;
        }
        return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
    }
}
