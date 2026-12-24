<?php

declare(strict_types=1);

namespace Bioz\Tests\Fakes;

use Bioz\Core\DnsResolver;

final class FakeDnsResolver extends DnsResolver
{
    /** @var array<string, string[]> */
    public $addresses = [];
    /** @var array<string, string[]> */
    public $records = [];

    public function ips(string $host): array
    {
        return $this->addresses[$host] ?? ['93.184.215.14'];
    }

    public function txt(string $host): array
    {
        return $this->records[$host] ?? [];
    }
}
