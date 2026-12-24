<?php

declare(strict_types=1);

namespace Bioz\Services;

use Bioz\Core\Application;
use Bioz\Core\Database;

abstract class Service
{
    /** @var Application */
    protected $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    protected function db(): Database
    {
        return $this->app->db();
    }

    /**
     * @template T
     * @param class-string<T> $class
     * @return T
     */
    protected function model(string $class)
    {
        return $this->app->get($class);
    }
}
