<?php

declare(strict_types=1);

namespace Bioz\Core;

/** Fixed-window rate limiter backed by the rate_limits table (works on any host). */
final class RateLimiter
{
    /** @var Database */
    private $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * @return array{allowed: bool, limit: int, remaining: int, reset: int, retry_after: int}
     */
    public function hit(string $key, int $limit, int $windowSeconds): array
    {
        $bucket = hash('sha256', $key);
        $now = time();
        $window = $now - ($now % $windowSeconds);
        $reset = $window + $windowSeconds;

        // MySQL evaluates assignments left to right: hits is computed before window_start changes.
        $this->db->run(
            'INSERT INTO rate_limits (bucket, hits, window_start, expires_at) VALUES (?, 1, ?, ?)
             ON DUPLICATE KEY UPDATE
                hits = IF(window_start = ?, hits + 1, 1),
                window_start = ?,
                expires_at = ?',
            [$bucket, $window, $reset, $window, $window, $reset]
        );
        $hits = (int) $this->db->value('SELECT hits FROM rate_limits WHERE bucket = ?', [$bucket]);

        return [
            'allowed' => $hits <= $limit,
            'limit' => $limit,
            'remaining' => max(0, $limit - $hits),
            'reset' => $reset,
            'retry_after' => max(1, $reset - $now),
        ];
    }

    /** @throws HttpException 429 */
    public function enforce(string $key, int $limit, int $windowSeconds, string $message = ''): void
    {
        $result = $this->hit($key, $limit, $windowSeconds);
        if (!$result['allowed']) {
            $minutes = (int) ceil($result['retry_after'] / 60);
            throw new HttpException(
                429,
                $message !== '' ? $message : 'Terlalu banyak percobaan. Coba lagi dalam ' . $minutes . ' menit.',
                'rate_limited',
                [],
                ['Retry-After' => (string) $result['retry_after']]
            );
        }
    }

    public function clear(string $key): void
    {
        $this->db->delete('rate_limits', 'bucket = ?', [hash('sha256', $key)]);
    }

    public function purgeExpired(): int
    {
        return $this->db->delete('rate_limits', 'expires_at < ?', [time()]);
    }
}
