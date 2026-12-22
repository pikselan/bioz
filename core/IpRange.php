<?php

declare(strict_types=1);

namespace Bioz\Core;

/** CIDR matching for IPv4 and IPv6. */
final class IpRange
{
    public static function contains(string $range, string $ip): bool
    {
        if (strpos($range, '/') === false) {
            return $range === $ip;
        }
        list($network, $bits) = explode('/', $range, 2);
        $networkBin = @inet_pton($network);
        $ipBin = @inet_pton($ip);
        if ($networkBin === false || $ipBin === false || strlen($networkBin) !== strlen($ipBin)) {
            return false;
        }
        $bits = (int) $bits;
        $bytes = intdiv($bits, 8);
        if (substr($networkBin, 0, $bytes) !== substr($ipBin, 0, $bytes)) {
            return false;
        }
        $remainder = $bits % 8;
        if ($remainder === 0) {
            return true;
        }
        $mask = (0xFF << (8 - $remainder)) & 0xFF;
        return (ord($networkBin[$bytes]) & $mask) === (ord($ipBin[$bytes]) & $mask);
    }

    /** True only for publicly routable addresses (false for loopback, private, link-local, multicast, reserved). */
    public static function isPublic(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }
        $blocked = ['0.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16', '192.0.0.0/24', '192.0.2.0/24',
            '198.18.0.0/15', '198.51.100.0/24', '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4',
            '::/128', '::1/128', 'fc00::/7', 'fe80::/10', 'ff00::/8', '64:ff9b::/96', '2001:db8::/32'];
        foreach ($blocked as $range) {
            if (self::contains($range, $ip)) {
                return false;
            }
        }
        // IPv4-mapped IPv6 (::ffff:10.0.0.1)
        $binary = inet_pton($ip);
        if ($binary !== false && strlen($binary) === 16 && substr($binary, 0, 12) === "\0\0\0\0\0\0\0\0\0\0\xff\xff") {
            return self::isPublic((string) inet_ntop(substr($binary, 12)));
        }
        return true;
    }
}
