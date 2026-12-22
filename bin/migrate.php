<?php

declare(strict_types=1);

// Usage: php bin/migrate.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/core/bootstrap.php';

$app = bioz_app();
$migrator = new \Bioz\Core\Migrator($app->db(), dirname(__DIR__) . '/database/migrations');

try {
    $applied = $migrator->migrate();
} catch (Throwable $exception) {
    fwrite(STDERR, 'Migration failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}

echo $applied === []
    ? "Database sudah terbaru.\n"
    : "Migrasi diterapkan:\n  - " . implode("\n  - ", $applied) . "\n";
