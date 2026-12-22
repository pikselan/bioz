<?php

declare(strict_types=1);

namespace Bioz\Core;

/**
 * Strict validation of user supplied destination URLs: http(s) only (blocks
 * javascript:, data:, file: ...), no credentials, no private/loopback hosts.
 */
final class UrlGuard
{
    const MAX_LENGTH = 2048;

    /** @throws ValidationException */
    public static function normalize(string $url, string $field = 'url'): string
    {
        $url = trim($url);
        if ($url === '') {
            self::fail($field, 'URL wajib diisi.');
        }
        if (strlen($url) > self::MAX_LENGTH) {
            self::fail($field, 'URL terlalu panjang (maksimal ' . self::MAX_LENGTH . ' karakter).');
        }
        if (preg_match('/[\x00-\x20\x7F]/', $url) || strpos($url, '\\') !== false) {
            self::fail($field, 'URL tidak boleh berisi spasi, backslash, atau karakter kontrol.');
        }
        if (!preg_match('#^[a-z][a-z0-9+.\-]*:#i', $url)) {
            // "shopee.co.id/abc" -> "https://shopee.co.id/abc"
            if (!preg_match('#^[^/?\#:]+\.[a-z]{2,}(?::\d{1,5})?(?:[/?\#]|$)#iu', $url)) {
                self::fail($field, 'URL tidak valid. Contoh: https://shopee.co.id/produk');
            }
            $url = 'https://' . $url;
        }
        if (!preg_match('#^https?://#i', $url)) {
            self::fail($field, 'Hanya URL http:// atau https:// yang diizinkan.');
        }
        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['host'])) {
            self::fail($field, 'URL tidak valid.');
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            self::fail($field, 'URL tidak boleh berisi username atau password.');
        }
        self::assertPublicHost(strtolower(rtrim($parts['host'], '.')), $field);

        return $url;
    }

    private static function assertPublicHost(string $host, string $field): void
    {
        $bare = trim($host, '[]');
        if (filter_var($bare, FILTER_VALIDATE_IP)) {
            if (!IpRange::isPublic($bare)) {
                self::fail($field, 'Alamat IP lokal atau privat tidak diizinkan.');
            }
            return;
        }
        if (preg_match('/[^\x00-\x7F]/', $host)) {
            $ascii = function_exists('idn_to_ascii') ? idn_to_ascii($host, 0, INTL_IDNA_VARIANT_UTS46) : false;
            if ($ascii === false) {
                self::fail($field, 'Gunakan bentuk punycode (xn--) untuk domain non-ASCII.');
            }
            $host = (string) $ascii;
        }
        if (!preg_match('/^(?=.{1,253}$)(?:[a-z0-9_](?:[a-z0-9_-]{0,61}[a-z0-9_])?\.)+(?:[a-z]{2,63}|xn--[a-z0-9-]{2,59})$/', $host)) {
            self::fail($field, 'Nama domain tidak valid.');
        }
        if (preg_match('/(?:^|\.)(?:localhost|local|internal|localdomain|home\.arpa|invalid|test)$/', $host)) {
            self::fail($field, 'Domain lokal tidak diizinkan.');
        }
    }

    public static function host(string $url): string
    {
        return strtolower(rtrim((string) parse_url($url, PHP_URL_HOST), '.'));
    }

    /** Append query parameters that are not already present, keeping the fragment. */
    public static function withQuery(string $url, array $params): string
    {
        $fragment = '';
        $hash = strpos($url, '#');
        if ($hash !== false) {
            $fragment = substr($url, $hash);
            $url = substr($url, 0, $hash);
        }
        $existing = [];
        parse_str((string) parse_url($url, PHP_URL_QUERY), $existing);
        $add = [];
        foreach ($params as $key => $value) {
            if ($value !== null && $value !== '' && !array_key_exists($key, $existing)) {
                $add[] = rawurlencode((string) $key) . '=' . rawurlencode((string) $value);
            }
        }
        if ($add !== []) {
            if (strpos($url, '?') === false) {
                $url .= '?';
            } elseif (!in_array(substr($url, -1), ['?', '&'], true)) {
                $url .= '&';
            }
            $url .= implode('&', $add);
        }
        return $url . $fragment;
    }

    private static function fail(string $field, string $message): void
    {
        throw ValidationException::single($field, $message);
    }
}
