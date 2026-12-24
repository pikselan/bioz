<?php

declare(strict_types=1);

namespace Bioz\Core;

/** Read-only configuration with dot-notation access, e.g. get('app.url'). */
final class Config
{
    /** @var array */
    private $items;

    public function __construct(array $items)
    {
        $this->items = $items;
    }

    /** @return mixed */
    public function get(string $key, $default = null)
    {
        $value = $this->items;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    public function all(): array
    {
        return $this->items;
    }

    public function isLocal(): bool
    {
        return $this->get('app.env') === 'local';
    }
}
