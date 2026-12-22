<?php

declare(strict_types=1);

namespace Bioz\Core;

/** DNS lookups used for SSRF protection and domain verification. Replaceable in tests. */
class DnsResolver
{
    /** @return string[] IPv4 and IPv6 addresses of $host */
    public function ips(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }
        $ips = gethostbynamel($host) ?: [];
        if (function_exists('dns_get_record')) {
            foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $record) {
                if (!empty($record['ipv6'])) {
                    $ips[] = $record['ipv6'];
                }
            }
        }
        return array_values(array_unique($ips));
    }

    /** @return string[] TXT record values */
    public function txt(string $host): array
    {
        if (!function_exists('dns_get_record')) {
            return [];
        }
        $values = [];
        foreach (@dns_get_record($host, DNS_TXT) ?: [] as $record) {
            if (isset($record['txt'])) {
                $values[] = (string) $record['txt'];
            }
        }
        return $values;
    }
}
