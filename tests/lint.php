<?php

declare(strict_types=1);

// Parse every PHP file and load every class with the running PHP version.
// Usage: php tests/lint.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/core/bootstrap.php';

$root = dirname(__DIR__);
$filter = static function (SplFileInfo $file): bool {
    return !in_array($file->getFilename(), ['node_modules', '.git', 'storage', 'vendor'], true);
};
$iterator = new RecursiveIteratorIterator(
    new RecursiveCallbackFilterIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), $filter)
);

$files = [];
foreach ($iterator as $file) {
    if ($file->getExtension() === 'php') {
        $files[] = $file->getPathname();
    }
}
sort($files);

$failed = 0;
foreach ($files as $path) {
    try {
        token_get_all((string) file_get_contents($path), TOKEN_PARSE);
    } catch (ParseError $error) {
        $failed++;
        echo 'PARSE ' . substr($path, strlen($root) + 1) . ':' . $error->getLine() . ' ' . $error->getMessage() . PHP_EOL;
    }
}

if ($failed === 0) {
    // Class files are PascalCase; loading them surfaces compile-time errors.
    foreach ($files as $path) {
        $relative = substr($path, strlen($root) + 1);
        if (preg_match('#^(core|controllers|models|services|tests)/.*?[A-Z][A-Za-z0-9]*\.php$#', $relative)) {
            require_once $path;
        }
    }
}

echo ($failed === 0 ? 'OK' : 'FAILED') . ': ' . count($files) . ' PHP files checked with PHP ' . PHP_VERSION . PHP_EOL;
exit($failed === 0 ? 0 : 1);
