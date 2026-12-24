<?php

declare(strict_types=1);

namespace Bioz\Core;

use Throwable;

final class Logger
{
    /** @var string */
    private $directory;

    public function __construct(string $directory)
    {
        $this->directory = $directory;
    }

    public function error(string $message, array $context = []): void
    {
        $this->write('ERROR', $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->write('INFO', $message, $context);
    }

    public function exception(Throwable $exception): void
    {
        $this->write('ERROR', get_class($exception) . ': ' . $exception->getMessage(), [
            'file' => $exception->getFile() . ':' . $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
        ]);
    }

    public function write(string $level, string $message, array $context = [], string $channel = 'app'): void
    {
        $line = '[' . gmdate('Y-m-d H:i:s') . ' UTC] ' . $level . ' ' . $message;
        if ($context !== []) {
            $line .= ' ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        }
        if (!is_dir($this->directory)) {
            @mkdir($this->directory, 0750, true);
        }
        $file = $this->directory . '/' . $channel . '-' . gmdate('Y-m-d') . '.log';
        if (@file_put_contents($file, $line . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            error_log($line);
        }
    }
}
