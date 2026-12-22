<?php

declare(strict_types=1);

namespace Bioz\Models;

/** Destination hosts that may not be linked (subdomains included). */
final class BlockedDomain extends Model
{
    protected $table = 'blocked_domains';

    public function match(string $host): ?array
    {
        $labels = explode('.', strtolower($host));
        $candidates = [];
        while (count($labels) >= 2) {
            $candidates[] = implode('.', $labels);
            array_shift($labels);
        }
        if ($candidates === []) {
            return null;
        }
        $marks = implode(', ', array_fill(0, count($candidates), '?'));
        return $this->db->one("SELECT * FROM blocked_domains WHERE domain IN ($marks) LIMIT 1", $candidates);
    }

    public function allOrdered(): array
    {
        return $this->db->all('SELECT * FROM blocked_domains ORDER BY domain');
    }
}
