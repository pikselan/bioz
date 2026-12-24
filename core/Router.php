<?php

declare(strict_types=1);

namespace Bioz\Core;

/**
 * Regex router. Patterns use {name} or {name:regex} placeholders.
 * Options: middleware (string[]), csrf (bool), scope (API scope).
 */
final class Router
{
    /** @var array */
    private $routes = [];
    /** @var array */
    private $group = ['prefix' => '', 'middleware' => [], 'options' => []];

    public function get(string $pattern, array $handler, array $options = []): void
    {
        $this->add(['GET', 'HEAD'], $pattern, $handler, $options);
    }

    public function post(string $pattern, array $handler, array $options = []): void
    {
        $this->add(['POST'], $pattern, $handler, $options);
    }

    public function put(string $pattern, array $handler, array $options = []): void
    {
        $this->add(['PUT'], $pattern, $handler, $options);
    }

    public function patch(string $pattern, array $handler, array $options = []): void
    {
        $this->add(['PATCH'], $pattern, $handler, $options);
    }

    public function delete(string $pattern, array $handler, array $options = []): void
    {
        $this->add(['DELETE'], $pattern, $handler, $options);
    }

    public function add(array $methods, string $pattern, array $handler, array $options = []): void
    {
        $path = rtrim($this->group['prefix'] . $pattern, '/');
        $options = array_merge($this->group['options'], $options);
        $options['middleware'] = array_merge($this->group['middleware'], $options['middleware'] ?? []);

        $this->routes[] = [
            'methods' => $methods,
            'regex' => self::compile($path === '' ? '/' : $path),
            'handler' => $handler,
            'options' => $options,
        ];
    }

    public function group(array $attributes, callable $callback): void
    {
        $previous = $this->group;
        $options = $attributes;
        unset($options['prefix'], $options['middleware']);

        $this->group = [
            'prefix' => $previous['prefix'] . ($attributes['prefix'] ?? ''),
            'middleware' => array_merge($previous['middleware'], $attributes['middleware'] ?? []),
            'options' => array_merge($previous['options'], $options),
        ];
        $callback($this);
        $this->group = $previous;
    }

    public static function compile(string $pattern): string
    {
        $regex = '';
        $offset = 0;
        // {name} or {name:regex}; the regex may contain one level of {m,n} quantifiers.
        preg_match_all('/\{(\w+)(?::((?:[^{}]|\{[0-9,]*\})+))?\}/', $pattern, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);
        foreach ($matches as $match) {
            $regex .= preg_quote(substr($pattern, $offset, $match[0][1] - $offset), '#');
            $expression = isset($match[2]) ? $match[2][0] : '[^/]+';
            $regex .= '(?P<' . $match[1][0] . '>' . str_replace('#', '\#', $expression) . ')';
            $offset = $match[0][1] + strlen($match[0][0]);
        }
        $regex .= preg_quote(substr($pattern, $offset), '#');
        return '#^' . $regex . '$#D';
    }

    /**
     * @return array{handler: array, params: array, options: array}
     * @throws HttpException 404 or 405
     */
    public function match(string $method, string $path): array
    {
        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }
            if (!in_array($method, $route['methods'], true)) {
                $allowed = array_merge($allowed, $route['methods']);
                continue;
            }
            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = $value;
                }
            }
            return ['handler' => $route['handler'], 'params' => $params, 'options' => $route['options']];
        }
        if ($allowed !== []) {
            throw new HttpException(405, '', '', [], ['Allow' => implode(', ', array_unique($allowed))]);
        }
        throw new HttpException(404);
    }
}
