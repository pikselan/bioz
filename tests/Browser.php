<?php

declare(strict_types=1);

namespace Bioz\Tests;

use Bioz\Core\Application;
use Bioz\Core\Request;
use Bioz\Core\Response;

/** Drives the real HTTP kernel with one persistent in-memory session. */
final class Browser
{
    /** @var Application */
    private $app;
    /** @var array session data */
    public $store = [];
    /** @var string */
    public $ip = '203.0.113.10';
    /** @var string */
    public $host = 'bioz.test';

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    public function get(string $uri, array $headers = []): Response
    {
        return $this->send('GET', $uri, [], $headers);
    }

    public function post(string $uri, array $data = [], array $headers = [], bool $csrf = true): Response
    {
        if ($csrf) {
            $data['_token'] = $this->token();
        }
        return $this->send('POST', $uri, $data, $headers);
    }

    /** API style request with a JSON body (no cookies, no CSRF). */
    public function json(string $method, string $uri, ?array $body = null, array $headers = []): Response
    {
        $headers += ['accept' => 'application/json'];
        if ($body !== null) {
            $headers += ['content-type' => 'application/json'];
        }
        return $this->send($method, $uri, [], $headers, ['body' => $body === null ? '' : (string) json_encode($body)]);
    }

    /** multipart/form-data POST with UploadedFile objects. */
    public function upload(string $uri, array $data, array $files): Response
    {
        $data['_token'] = $this->token();
        return $this->send('POST', $uri, $data, [], ['files' => $files]);
    }

    public function token(): string
    {
        if (empty($this->store['_csrf'])) {
            $this->send('GET', '/login', [], []);
        }
        return (string) ($this->store['_csrf'] ?? '');
    }

    /** Flash data written by the last request (consumed by the next one). */
    public function flash(string $key)
    {
        return $this->store['_flash'][$key] ?? null;
    }

    private function send(string $method, string $uri, array $data, array $headers, array $options = []): Response
    {
        $this->app->useArraySession($this->store);
        $request = new Request($method, $uri, $options + [
            'post' => $data,
            'headers' => $headers,
            'server' => [
                'REMOTE_ADDR' => $this->ip,
                'HTTP_HOST' => $this->host,
                'HTTPS' => 'on',
                'HTTP_USER_AGENT' => 'BiozTest/1.0',
                'REQUEST_URI' => $uri,
            ],
        ]);
        $response = $this->app->handle($request);
        $this->app->runDeferred(); // as public/index.php does after sending
        return $response;
    }
}
