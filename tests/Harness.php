<?php

declare(strict_types=1);

namespace Bioz\Tests;

use Bioz\Core\Application;
use Bioz\Core\Database;
use Bioz\Core\Migrator;
use RuntimeException;

/** Test configuration and database lifecycle. */
final class Harness
{
    public static function databaseName(): string
    {
        $name = getenv('TEST_DB_NAME') ?: 'bioz_test';
        if (substr($name, -5) !== '_test') {
            throw new RuntimeException('TEST_DB_NAME must end with "_test" because the database is wiped.');
        }
        return $name;
    }

    public static function app(array $overrides = []): Application
    {
        $temp = sys_get_temp_dir() . '/bioz-tests';
        return bioz_app(array_replace_recursive([
            'app' => ['env' => 'testing', 'debug' => true, 'url' => 'https://bioz.test', 'force_https' => false],
            'db' => ['name' => self::databaseName()],
            'mail' => ['driver' => 'array'],
            'security' => [
                'require_email_verification' => true,
                'registration_enabled' => true,
                'trusted_proxies' => [],
                'frame_ancestors' => "'self'",
            ],
            'session' => ['secure' => 'auto', 'samesite' => 'Lax', 'partitioned' => false],
            'logging' => ['path' => $temp . '/logs'],
            'uploads' => ['path' => $temp . '/uploads'],
        ], $overrides));
    }

    public static function dropAllTables(Database $db): void
    {
        $db->pdo()->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($db->all('SHOW TABLES') as $row) {
            $db->pdo()->exec('DROP TABLE `' . current($row) . '`');
        }
        $db->pdo()->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    public static function migrate(Database $db): array
    {
        return (new Migrator($db, dirname(__DIR__) . '/database/migrations'))->migrate();
    }

    /** Empty every table except the migration log and the seeded plans. */
    public static function truncateData(Database $db): void
    {
        $db->pdo()->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($db->all('SHOW TABLES') as $row) {
            $table = (string) current($row);
            if (!in_array($table, ['schema_migrations', 'plans'], true)) {
                $db->pdo()->exec('TRUNCATE TABLE `' . $table . '`');
            }
        }
        $db->pdo()->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}
