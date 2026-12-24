<?php

declare(strict_types=1);

namespace Bioz\Core;

/** Small curl wrapper for payment gateways and outgoing webhooks. Replaceable in tests. */
class HttpClient
{
    /**
     * @param array $headers "Name: value" strings
     * @param array $options timeout (seconds), resolve (CURLOPT_RESOLVE entries)
     * @return array{status: int, body: string, error: ?string}
     */
    public function request(string $method, string $url, array $headers = [], ?string $body = null, array $options = []): array
    {
        if (!function_exists('curl_init')) {
            return ['status' => 0, 'body' => '', 'error' => 'Ekstensi curl tidak tersedia'];
        }
        $handle = curl_init($url);
        curl_setopt_array($handle, [
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => (int) ($options['timeout'] ?? 15),
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_USERAGENT => 'Bioz/1.0 (+https://bioz.my.id)',
        ]);
        if ($body !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
        }
        if (!empty($options['resolve'])) {
            curl_setopt($handle, CURLOPT_RESOLVE, $options['resolve']);
        }
        $response = curl_exec($handle);
        $error = $response === false ? curl_error($handle) : null;
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        return ['status' => $status, 'body' => $response === false ? '' : (string) $response, 'error' => $error];
    }
}
