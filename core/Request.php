<?php

declare(strict_types=1);

namespace Bioz\Core;

final class Request
{
    /** @var string */
    private $method;
    /** @var string */
    private $path;
    /** @var array */
    private $query;
    /** @var array */
    private $post;
    /** @var array */
    private $server;
    /** @var array */
    private $cookies;
    /** @var UploadedFile[] */
    private $files;
    /** @var array lower-cased header names */
    private $headers = [];
    /** @var string */
    private $rawBody;
    /** @var array|null */
    private $json;
    /** @var string[] */
    private $trustedProxies = [];

    public function __construct(string $method, string $uri, array $options = [])
    {
        $this->server = $options['server'] ?? [];
        $this->method = strtoupper($method);
        $parts = explode('?', $uri, 2);
        $this->path = self::normalizePath($parts[0]);
        $query = [];
        if (isset($parts[1])) {
            parse_str($parts[1], $query);
        }
        $this->query = $options['query'] ?? $query;
        $this->post = $options['post'] ?? [];
        $this->cookies = $options['cookies'] ?? [];
        $this->files = $options['files'] ?? [];
        $this->rawBody = $options['body'] ?? '';

        foreach ($this->server as $key => $value) {
            if (strpos($key, 'HTTP_') === 0) {
                $this->headers[strtolower(str_replace('_', '-', substr($key, 5)))] = (string) $value;
            }
        }
        foreach (['CONTENT_TYPE' => 'content-type', 'CONTENT_LENGTH' => 'content-length'] as $key => $header) {
            if (isset($this->server[$key])) {
                $this->headers[$header] = (string) $this->server[$key];
            }
        }
        foreach ($options['headers'] ?? [] as $name => $value) {
            $this->headers[strtolower($name)] = (string) $value;
        }

        // HTML forms cannot send PATCH/DELETE; some shared hosts block them too.
        $override = strtoupper($this->header('x-http-method-override', ''));
        if ($this->method === 'POST' && in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
            $this->method = $override;
        }
    }

    public static function capture(): self
    {
        $files = [];
        foreach ($_FILES as $key => $file) {
            if (is_array($file['name'])) {
                continue; // multi-file inputs are not used
            }
            $files[$key] = new UploadedFile((string) $file['tmp_name'], (string) $file['name'], (int) $file['error'], (int) $file['size']);
        }
        $method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');

        return new self($method, (string) ($_SERVER['REQUEST_URI'] ?? '/'), [
            'server' => $_SERVER,
            'query' => $_GET,
            'post' => $_POST,
            'cookies' => $_COOKIE,
            'files' => $files,
            'body' => in_array($method, ['GET', 'HEAD'], true) ? '' : (string) file_get_contents('php://input'),
        ]);
    }

    private static function normalizePath(string $path): string
    {
        // Absolute-form request targets ("http://host/path") are reduced to the path.
        if (preg_match('#^https?://[^/]+#i', $path)) {
            $path = (string) preg_replace('#^https?://[^/]+#i', '', $path);
        }
        $path = rawurldecode($path);
        if (strpos($path, "\0") !== false) {
            throw new HttpException(400);
        }
        $path = '/' . trim($path, '/');
        return $path;
    }

    public function setTrustedProxies(array $proxies): void
    {
        $this->trustedProxies = $proxies;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function isUnsafe(): bool
    {
        return !in_array($this->method, ['GET', 'HEAD', 'OPTIONS'], true);
    }

    public function header(string $name, string $default = ''): string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    public function server(string $key, string $default = ''): string
    {
        return isset($this->server[$key]) ? (string) $this->server[$key] : $default;
    }

    public function cookie(string $name): ?string
    {
        return isset($this->cookies[$name]) && is_string($this->cookies[$name]) ? $this->cookies[$name] : null;
    }

    /** Query string value as trimmed string (arrays are ignored). */
    public function query(string $key, string $default = ''): string
    {
        return isset($this->query[$key]) && is_scalar($this->query[$key]) ? trim((string) $this->query[$key]) : $default;
    }

    public function queryAll(): array
    {
        return $this->query;
    }

    /** Form (or JSON body) value as trimmed string. */
    public function input(string $key, string $default = ''): string
    {
        $value = $this->raw($key);
        return is_scalar($value) ? trim((string) $value) : $default;
    }

    /** Untrimmed value, for passwords. */
    public function secret(string $key): string
    {
        $value = $this->raw($key);
        return is_string($value) ? $value : '';
    }

    public function boolean(string $key): bool
    {
        return in_array($this->raw($key), [true, 1, '1', 'on', 'true', 'yes'], true);
    }

    /** @return mixed */
    public function raw(string $key)
    {
        if (array_key_exists($key, $this->post)) {
            return $this->post[$key];
        }
        if ($this->isJson()) {
            $body = $this->json();
            if (array_key_exists($key, $body)) {
                return $body[$key];
            }
        }
        return null;
    }

    /** All submitted fields (form + JSON body). */
    public function all(): array
    {
        return $this->isJson() ? array_merge($this->post, $this->json()) : $this->post;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->all());
    }

    public function isJson(): bool
    {
        return stripos($this->header('content-type'), 'application/json') !== false
            || stripos($this->header('content-type'), '+json') !== false;
    }

    public function json(): array
    {
        if ($this->json === null) {
            if (trim($this->rawBody) === '') {
                return $this->json = [];
            }
            $decoded = json_decode($this->rawBody, true, 32);
            if (!is_array($decoded)) {
                throw new HttpException(400, 'Body JSON tidak valid.', 'invalid_json');
            }
            $this->json = $decoded;
        }
        return $this->json;
    }

    public function rawBody(): string
    {
        return $this->rawBody;
    }

    public function file(string $key): ?UploadedFile
    {
        $file = $this->files[$key] ?? null;
        return $file !== null && $file->isPresent() ? $file : null;
    }

    /** True when the body exceeded post_max_size (PHP then empties $_POST/$_FILES). */
    public function postTooLarge(): bool
    {
        $length = (int) $this->header('content-length', '0');
        return $this->method === 'POST' && $length > 0 && $this->post === [] && $this->files === []
            && stripos($this->header('content-type'), 'multipart/form-data') !== false;
    }

    public function bearerToken(): ?string
    {
        $header = $this->header('authorization');
        if ($header === '') {
            // Apache + CGI often strips Authorization; .htaccess copies it here.
            $header = $this->server('REDIRECT_HTTP_AUTHORIZATION');
        }
        if (preg_match('/^Bearer\s+(\S+)$/i', $header, $matches)) {
            return $matches[1];
        }
        return null;
    }

    /** True when the direct peer is one of the configured TRUSTED_PROXIES. */
    public function viaTrustedProxy(): bool
    {
        if ($this->trustedProxies === []) {
            return false;
        }
        $remote = $this->server('REMOTE_ADDR');
        foreach ($this->trustedProxies as $proxy) {
            if ($proxy === '*' || IpRange::contains($proxy, $remote)) {
                return true;
            }
        }
        return false;
    }

    public function ip(): string
    {
        $remote = $this->server('REMOTE_ADDR', '0.0.0.0');
        if (!$this->viaTrustedProxy()) {
            return $remote;
        }
        $cloudflare = $this->header('cf-connecting-ip');
        if (filter_var($cloudflare, FILTER_VALIDATE_IP)) {
            return $cloudflare;
        }
        // Walk X-Forwarded-For from the right, skipping trusted hops.
        $chain = array_reverse(array_map('trim', explode(',', $this->header('x-forwarded-for'))));
        foreach ($chain as $candidate) {
            if (!filter_var($candidate, FILTER_VALIDATE_IP)) {
                break;
            }
            $trusted = false;
            foreach ($this->trustedProxies as $proxy) {
                if ($proxy !== '*' && IpRange::contains($proxy, $candidate)) {
                    $trusted = true;
                    break;
                }
            }
            if (!$trusted) {
                return $candidate;
            }
        }
        return $remote;
    }

    public function isSecure(): bool
    {
        $https = strtolower($this->server('HTTPS'));
        if ($https !== '' && $https !== 'off') {
            return true;
        }
        return $this->viaTrustedProxy() && strtolower(trim(explode(',', $this->header('x-forwarded-proto'))[0])) === 'https';
    }

    /** Lower-cased Host header, without port. */
    public function host(): string
    {
        $host = strtolower($this->hostWithPort());
        if (substr($host, 0, 1) === '[') {
            return (string) preg_replace('/\]:\d+$/', ']', $host);
        }
        return (string) preg_replace('/:\d+$/', '', $host);
    }

    public function hostWithPort(): string
    {
        $host = $this->viaTrustedProxy() ? trim(explode(',', $this->header('x-forwarded-host'))[0]) : '';
        if ($host === '') {
            $host = $this->header('host', $this->server('SERVER_NAME', 'localhost'));
        }
        // Reject anything that is not a plausible host[:port].
        return preg_match('/^(\[[0-9a-f:.]+\]|[a-z0-9._-]+)(:\d{1,5})?$/i', $host) ? $host : 'localhost';
    }

    public function userAgent(): string
    {
        return substr($this->header('user-agent'), 0, 500);
    }

    public function isApi(): bool
    {
        return $this->path === '/api' || strpos($this->path, '/api/') === 0;
    }

    public function wantsJson(): bool
    {
        return $this->isApi()
            || stripos($this->header('accept'), 'application/json') !== false
            || strtolower($this->header('x-requested-with')) === 'xmlhttprequest';
    }
}
