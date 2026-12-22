<?php

declare(strict_types=1);

// Usage: php tests/run.php [name filter]
// Needs the DB credentials from .env and a database ending in "_test"
// (default bioz_test, override with TEST_DB_NAME). The database is wiped.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/core/bootstrap.php';

use Bioz\Tests\Harness;

$filter = $argv[1] ?? '';
$schemaDb = Harness::app()->db();
Harness::dropAllTables($schemaDb);
Harness::migrate($schemaDb);

$passed = 0;
$failures = [];
$assertions = 0;

foreach (glob(__DIR__ . '/*Test.php') ?: [] as $file) {
    $class = 'Bioz\\Tests\\' . basename($file, '.php');
    foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        $name = $method->getName();
        if (strncmp($name, 'test', 4) !== 0 || ($filter !== '' && stripos($class . '::' . $name, $filter) === false)) {
            continue;
        }
        $app = Harness::app();
        Harness::truncateData($app->db());
        $test = new $class($app);
        try {
            $test->$name();
            $passed++;
            echo '.';
        } catch (Throwable $exception) {
            $failures[] = $class . '::' . $name . "\n    " . get_class($exception) . ': ' . $exception->getMessage()
                . "\n    at " . $exception->getFile() . ':' . $exception->getLine();
            echo 'F';
        }
        $assertions += $test->assertions;
    }
}

echo "\n\n";
foreach ($failures as $index => $failure) {
    echo ($index + 1) . ') ' . $failure . "\n\n";
}
echo ($failures === [] ? 'OK' : 'FAILED') . ': ' . $passed . ' passed, ' . count($failures) . ' failed, '
    . $assertions . " assertions (PHP " . PHP_VERSION . ")\n";
exit($failures === [] && $passed > 0 ? 0 : 1);
