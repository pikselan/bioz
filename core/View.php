<?php

declare(strict_types=1);

namespace Bioz\Core;

use RuntimeException;

/** Plain PHP templates in views/. Always escape output with e(). */
final class View
{
    /** @var string */
    private $directory;
    /** @var array variables shared with every template */
    private $shared = [];

    public function __construct(string $directory)
    {
        $this->directory = $directory;
    }

    public function share(string $key, $value): void
    {
        $this->shared[$key] = $value;
    }

    public function render(string $template, array $data = [], ?string $layout = null): string
    {
        $data = array_merge($this->shared, $data);
        $content = $this->capture($template, $data);
        if ($layout !== null) {
            $content = $this->capture('layouts/' . $layout, array_merge($data, ['content' => $content]));
        }
        return $content;
    }

    public function partial(string $template, array $data = []): string
    {
        return $this->capture($template, array_merge($this->shared, $data));
    }

    private function capture(string $__template, array $__data): string
    {
        $__file = $this->directory . '/' . $__template . '.php';
        if (!preg_match('#^[a-z0-9_/-]+$#i', $__template) || !is_file($__file)) {
            throw new RuntimeException('View not found: ' . $__template);
        }
        extract($__data, EXTR_SKIP);
        $view = $this;
        $level = ob_get_level();
        ob_start();
        try {
            include $__file;
        } catch (\Throwable $exception) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            throw $exception;
        }
        return (string) ob_get_clean();
    }
}
