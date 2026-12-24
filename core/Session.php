<?php

declare(strict_types=1);

namespace Bioz\Core;

/**
 * Lazily started session. The "array" driver keeps data in memory and is used
 * by the test-suite; flash data lives for exactly one following request.
 */
final class Session
{
    /** @var array */
    private $config;
    /** @var bool */
    private $secure;
    /** @var string php|array */
    private $driver;
    /** @var array */
    private $store = [];
    /** @var array flash data set by the previous request */
    private $flash = [];
    /** @var bool */
    private $started = false;

    public function __construct(array $config, bool $secure, string $driver = 'php', ?array &$store = null)
    {
        $this->config = $config;
        $this->secure = $secure;
        $this->driver = $driver;
        if ($driver === 'array' && $store !== null) {
            $this->store = &$store;
        }
    }

    public function isStarted(): bool
    {
        return $this->started;
    }

    /** True when the browser sent a session cookie (avoids creating sessions for anonymous reads). */
    public function exists(Request $request): bool
    {
        return $this->driver === 'array' ? $this->store !== [] : $request->cookie($this->config['name']) !== null;
    }

    public function start(): void
    {
        if ($this->started) {
            return;
        }
        $this->started = true;
        if ($this->driver === 'php') {
            $this->startNative();
        }
        $this->flash = $this->read('_flash', []);
        $this->remove('_flash');
    }

    private function startNative(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $lifetime = max(5, $this->config['lifetime']) * 60;
        $path = $this->config['path'];
        if (!is_dir($path)) {
            @mkdir($path, 0700, true);
        }
        if (is_dir($path) && is_writable($path)) {
            session_save_path($path);
            ini_set('session.gc_probability', '1');
            ini_set('session.gc_divisor', '200');
        }
        ini_set('session.gc_maxlifetime', (string) $lifetime);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        $sameSite = ucfirst(strtolower($this->config['samesite']));
        session_name($this->config['name']);
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path' => '/',
            'secure' => $this->secure || $sameSite === 'None',
            'httponly' => true,
            'samesite' => in_array($sameSite, ['Lax', 'Strict', 'None'], true) ? $sameSite : 'Lax',
        ]);
        session_start();
        if ($this->config['partitioned']) {
            $this->partitionCookie();
        }
    }

    /** PHP 7.3 has no "partitioned" cookie option; append the attribute to the header. */
    private function partitionCookie(): void
    {
        if (headers_sent()) {
            return;
        }
        $cookies = [];
        foreach (headers_list() as $header) {
            if (stripos($header, 'Set-Cookie:') === 0) {
                $cookie = trim(substr($header, strlen('Set-Cookie:')));
                if (stripos($cookie, $this->config['name'] . '=') === 0 && stripos($cookie, 'partitioned') === false) {
                    $cookie .= '; Partitioned';
                }
                $cookies[] = $cookie;
            }
        }
        header_remove('Set-Cookie');
        foreach ($cookies as $cookie) {
            header('Set-Cookie: ' . $cookie, false);
        }
    }

    private function read(string $key, $default = null)
    {
        if ($this->driver === 'php') {
            return $_SESSION[$key] ?? $default;
        }
        return $this->store[$key] ?? $default;
    }

    private function write(string $key, $value): void
    {
        if ($this->driver === 'php') {
            $_SESSION[$key] = $value;
        } else {
            $this->store[$key] = $value;
        }
    }

    private function remove(string $key): void
    {
        if ($this->driver === 'php') {
            unset($_SESSION[$key]);
        } else {
            unset($this->store[$key]);
        }
    }

    public function get(string $key, $default = null)
    {
        $this->start();
        return $this->read($key, $default);
    }

    public function put(string $key, $value): void
    {
        $this->start();
        $this->write($key, $value);
    }

    public function forget(string $key): void
    {
        $this->start();
        $this->remove($key);
    }

    public function flash(string $key, $value): void
    {
        $this->start();
        $flash = $this->read('_flash', []);
        $flash[$key] = $value;
        $this->write('_flash', $flash);
    }

    public function getFlash(string $key, $default = null)
    {
        $this->start();
        return $this->flash[$key] ?? $default;
    }

    public function regenerate(): void
    {
        $this->start();
        if ($this->driver === 'php') {
            session_regenerate_id(true);
            if ($this->config['partitioned']) {
                $this->partitionCookie();
            }
        }
    }

    public function invalidate(): void
    {
        $this->start();
        if ($this->driver === 'php') {
            $_SESSION = [];
            session_regenerate_id(true);
            if ($this->config['partitioned']) {
                $this->partitionCookie();
            }
        } else {
            $this->store = [];
        }
        $this->flash = [];
    }

    public function save(): void
    {
        if ($this->started && $this->driver === 'php' && session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }
}
