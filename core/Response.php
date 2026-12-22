<?php

declare(strict_types=1);

namespace Bioz\Core;

final class Response
{
    /** @var int */
    private $status;
    /** @var array<string, string> */
    private $headers = [];
    /** @var string */
    private $body;
    /** @var string|null file streamed instead of $body */
    private $file;

    public function __construct(string $body = '', int $status = 200, array $headers = [])
    {
        $this->body = $body;
        $this->status = $status;
        foreach ($headers as $name => $value) {
            $this->header($name, $value);
        }
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self($body, $status, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public static function text(string $body, int $status = 200): self
    {
        return new self($body, $status, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public static function json($data, int $status = 200): self
    {
        $body = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        return new self((string) $body, $status, ['Content-Type' => 'application/json; charset=UTF-8']);
    }

    public static function redirect(string $url, int $status = 302): self
    {
        // Header injection is impossible (header() rejects newlines) but strip anyway.
        return new self('', $status, ['Location' => str_replace(["\r", "\n", "\0"], '', $url)]);
    }

    public static function noContent(): self
    {
        return new self('', 204);
    }

    public static function download(string $content, string $filename, string $mime): self
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename);
        return new self($content, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="' . $safe . '"',
            'Content-Length' => (string) strlen($content),
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public static function file(string $path, array $headers = []): self
    {
        $response = new self('', 200, $headers);
        $response->file = $path;
        $response->header('Content-Length', (string) filesize($path));
        return $response;
    }

    public function header(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function hasHeader(string $name): bool
    {
        return isset($this->headers[$name]);
    }

    public function getHeader(string $name): ?string
    {
        return $this->headers[$name] ?? null;
    }

    public function headers(): array
    {
        return $this->headers;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        if ($this->file !== null) {
            return (string) file_get_contents($this->file);
        }
        return $this->body;
    }

    public function send(bool $headOnly = false): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value, strcasecmp($name, 'Set-Cookie') !== 0);
            }
            header_remove('X-Powered-By');
            // With a known length the client is done even if deferred work
            // keeps the script running (mod_php has no fastcgi_finish_request).
            if ($this->file === null && !$headOnly && !in_array($this->status, [204, 304], true)
                && !isset($this->headers['Content-Length']) && !ini_get('zlib.output_compression')) {
                header('Content-Length: ' . strlen($this->body));
            }
        }
        if ($headOnly || $this->status === 204 || $this->status === 304) {
            return;
        }
        if ($this->file !== null) {
            readfile($this->file);
            return;
        }
        echo $this->body;
    }
}
