<?php

declare(strict_types=1);

namespace Bioz\Tests\Fakes;

use Bioz\Core\HttpClient;

/** Records outgoing requests and replies with queued responses. */
final class FakeHttpClient extends HttpClient
{
    /** @var array[] */
    public $requests = [];
    /** @var array[] */
    public $responses = [];

    public function request(string $method, string $url, array $headers = [], ?string $body = null, array $options = []): array
    {
        $this->requests[] = compact('method', 'url', 'headers', 'body', 'options');
        return array_shift($this->responses) ?? ['status' => 200, 'body' => '{}', 'error' => null];
    }

    public function queue(int $status, array $body = []): void
    {
        $this->responses[] = ['status' => $status, 'body' => (string) json_encode($body), 'error' => null];
    }
}
