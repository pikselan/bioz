<?php

declare(strict_types=1);

namespace Bioz\Core;

use Throwable;

/** Service container and HTTP kernel. */
final class Application
{
    /** @var Application */
    private static $instance;

    /** @var Config */
    private $config;
    /** @var Database */
    private $db;
    /** @var Logger */
    private $logger;
    /** @var Mailer */
    private $mailer;
    /** @var View */
    private $view;
    /** @var Session|null */
    private $session;
    /** @var Csrf|null */
    private $csrf;
    /** @var Auth|null */
    private $auth;
    /** @var Router */
    private $router;
    /** @var Request|null */
    private $request;
    /** @var HttpClient|null */
    private $http;
    /** @var DnsResolver|null */
    private $resolver;
    /** @var array<string, object> */
    private $instances = [];
    /** @var callable[] */
    private $deferred = [];
    /** @var array<string, string> added by middleware, e.g. rate-limit headers */
    private $responseHeaders = [];
    /** @var array|null session storage for the test-suite */
    private $sessionStore;
    /** @var array|null|false customer domain serving this request */
    private $customDomain = false;

    public function __construct(array $config)
    {
        self::$instance = $this;
        $this->config = new Config($config);
    }

    public static function instance(): self
    {
        return self::$instance;
    }

    /** Use an in-memory session backed by $store (tests). */
    public function useArraySession(array &$store): void
    {
        $this->sessionStore = &$store;
    }

    public function config(): Config
    {
        return $this->config;
    }

    public function db(): Database
    {
        return $this->db ?? ($this->db = new Database($this->config->get('db')));
    }

    public function logger(): Logger
    {
        return $this->logger ?? ($this->logger = new Logger($this->config->get('logging.path')));
    }

    public function mailer(): Mailer
    {
        return $this->mailer ?? ($this->mailer = new Mailer($this->config->get('mail'), $this->logger()));
    }

    public function http(): HttpClient
    {
        return $this->http ?? ($this->http = new HttpClient());
    }

    public function setHttpClient(HttpClient $client): void
    {
        $this->http = $client;
    }

    public function resolver(): DnsResolver
    {
        return $this->resolver ?? ($this->resolver = new DnsResolver());
    }

    public function setResolver(DnsResolver $resolver): void
    {
        $this->resolver = $resolver;
    }

    public function view(): View
    {
        if ($this->view === null) {
            $this->view = new View($this->config->get('base_path') . '/views');
            $this->view->share('app', $this);
        }
        return $this->view;
    }

    public function session(): Session
    {
        if ($this->session === null) {
            $secureSetting = strtolower((string) $this->config->get('session.secure', 'auto'));
            $secure = $secureSetting === 'auto'
                ? ($this->request !== null && $this->request->isSecure())
                : in_array($secureSetting, ['1', 'true', 'yes', 'on'], true);
            if ($this->sessionStore !== null) {
                $this->session = new Session($this->config->get('session'), $secure, 'array', $this->sessionStore);
            } else {
                $this->session = new Session($this->config->get('session'), $secure);
            }
        }
        return $this->session;
    }

    public function csrf(): Csrf
    {
        return $this->csrf ?? ($this->csrf = new Csrf($this->session()));
    }

    public function auth(): Auth
    {
        return $this->auth ?? ($this->auth = new Auth($this));
    }

    public function request(): Request
    {
        return $this->request ?? ($this->request = new Request('GET', '/'));
    }

    public function rateLimiter(): RateLimiter
    {
        return $this->make(RateLimiter::class, function () {
            return new RateLimiter($this->db());
        });
    }

    /**
     * Shared instance of a service or model. Models receive the database,
     * services receive the application.
     *
     * @return mixed
     */
    public function get(string $class)
    {
        return $this->make($class, function () use ($class) {
            if (strpos($class, 'Bioz\\Models\\') === 0) {
                return new $class($this->db());
            }
            return new $class($this);
        });
    }

    private function make(string $key, callable $factory)
    {
        return $this->instances[$key] ?? ($this->instances[$key] = $factory());
    }

    public function router(): Router
    {
        if ($this->router === null) {
            $this->router = new Router();
            $define = require $this->config->get('base_path') . '/config/routes.php';
            $define($this->router);
        }
        return $this->router;
    }

    public function appHost(): string
    {
        $url = (string) $this->config->get('app.url');
        return $url === '' ? '' : strtolower((string) parse_url($url, PHP_URL_HOST));
    }

    /** The verified customer domain of this request, or null on the main site. */
    public function customDomain(): ?array
    {
        if ($this->customDomain === false) {
            $this->customDomain = $this->get(\Bioz\Services\DomainService::class)->forHost($this->request()->host());
        }
        return $this->customDomain;
    }

    public function baseUrl(): string
    {
        $url = (string) $this->config->get('app.url');
        if ($url !== '') {
            return $url;
        }
        $request = $this->request();
        return ($request->isSecure() ? 'https' : 'http') . '://' . $request->hostWithPort();
    }

    public function absoluteUrl(string $path = '/'): string
    {
        return $this->baseUrl() . '/' . ltrim($path, '/');
    }

    /** Header to attach to the response of the current request. */
    public function addResponseHeader(string $name, string $value): void
    {
        $this->responseHeaders[$name] = $value;
    }

    /** Run work after the response has been sent to the client. */
    public function defer(callable $task): void
    {
        $this->deferred[] = $task;
    }

    public function runDeferred(): void
    {
        while ($task = array_shift($this->deferred)) {
            try {
                $task();
            } catch (Throwable $exception) {
                $this->logger()->exception($exception);
            }
        }
    }

    public function handle(Request $request): Response
    {
        self::$instance = $this;
        $this->request = $request;
        $this->session = null;
        $this->csrf = null;
        $this->auth = null;
        $this->customDomain = false;
        $this->responseHeaders = [];
        // Plan lookups are cached per request only.
        if (isset($this->instances[\Bioz\Services\PlanService::class])) {
            $this->instances[\Bioz\Services\PlanService::class]->forget();
        }
        $request->setTrustedProxies($this->config->get('security.trusted_proxies', []));

        try {
            $response = $this->dispatch($request);
        } catch (HttpException $exception) {
            $response = $this->renderException($request, $exception);
        } catch (Throwable $exception) {
            $this->logger()->exception($exception);
            $response = $this->renderException($request, new HttpException(500), $exception);
        }

        foreach ($this->responseHeaders as $name => $value) {
            $response->header($name, $value);
        }
        $this->applySecurityHeaders($request, $response);
        return $response;
    }

    private function dispatch(Request $request): Response
    {
        if ($this->config->get('app.force_https') && !$request->isSecure()) {
            return Response::redirect('https://' . $request->hostWithPort() . $request->server('REQUEST_URI', '/'), 301);
        }
        if ($request->postTooLarge()) {
            throw new HttpException(413, 'Ukuran unggahan melebihi batas server.');
        }

        $path = $request->path();
        $match = $this->router()->match($request->method(), $path);
        $options = $match['options'];
        $isApi = $request->isApi();

        // Customer domains only serve public pages; everything else lives on the main site.
        if (empty($options['domain']) && !$isApi && $this->customDomain() !== null) {
            return Response::redirect($this->absoluteUrl($path), 302);
        }

        foreach ($options['middleware'] as $middleware) {
            $response = $this->runMiddleware($middleware, $request, $options);
            if ($response !== null) {
                return $response;
            }
        }

        if (!$isApi && $request->isUnsafe() && ($options['csrf'] ?? true) !== false && !$this->csrf()->verify($request)) {
            throw new HttpException(419);
        }

        list($class, $method) = $match['handler'];
        $controller = new $class($this);
        return $controller->{$method}($request, ...array_values($match['params']));
    }

    private function runMiddleware(string $middleware, Request $request, array $options): ?Response
    {
        switch ($middleware) {
            case 'auth':
                if (!$this->auth()->check()) {
                    if ($request->wantsJson()) {
                        throw new HttpException(401);
                    }
                    if ($request->method() === 'GET') {
                        $this->session()->put('intended', $request->path());
                    }
                    $this->session()->flash('warning', 'Silakan masuk untuk melanjutkan.');
                    return Response::redirect('/login');
                }
                return null;
            case 'guest':
                if ($this->auth()->check()) {
                    return Response::redirect('/dashboard');
                }
                return null;
            case 'admin':
                if (!$this->auth()->isSuperAdmin()) {
                    throw new HttpException(404);
                }
                return null;
            case 'api':
                $this->get(\Bioz\Services\ApiAuthService::class)->authenticate($request, $options['scope'] ?? null);
                return null;
        }
        throw new \InvalidArgumentException('Unknown middleware ' . $middleware);
    }

    private function renderException(Request $request, HttpException $exception, ?Throwable $previous = null): Response
    {
        $status = $exception->status();

        if ($request->wantsJson()) {
            $payload = ['code' => $exception->errorCode(), 'message' => $exception->getMessage()];
            if ($exception->errors() !== []) {
                $payload['errors'] = $exception->errors();
            }
            if ($previous !== null && $this->config->get('app.debug')) {
                $payload['debug'] = get_class($previous) . ': ' . $previous->getMessage();
            }
            $response = Response::json($payload, $status);
        } elseif ($exception instanceof ValidationException && $request->isUnsafe()) {
            $old = $request->all();
            foreach (array_keys($old) as $key) {
                if (stripos((string) $key, 'password') !== false || $key === '_token') {
                    unset($old[$key]);
                }
            }
            $this->session()->flash('_errors', $exception->errors());
            $this->session()->flash('_old', $old);
            $errors = $exception->errors();
            $first = reset($errors);
            $this->session()->flash('error', is_array($first) ? $first[0] : $exception->getMessage());
            $response = Response::redirect($this->previousPath($request, $this->formFallback($request)), 303);
        } else {
            try {
                $body = $this->view()->render('errors/error', [
                    'status' => $status,
                    'message' => $exception->getMessage(),
                    'title' => 'Galat ' . $status,
                    'debug' => $previous !== null && $this->config->get('app.debug') ? (string) $previous : null,
                ], 'public');
            } catch (Throwable $renderError) {
                $this->logger()->exception($renderError);
                $body = '<!doctype html><meta charset="utf-8"><title>Galat ' . $status . '</title><h1>' . $status . '</h1><p>' . e($exception->getMessage()) . '</p>';
            }
            $response = Response::html($body, $status);
        }

        foreach ($exception->headers() as $name => $value) {
            $response->header($name, $value);
        }
        return $response;
    }

    /** Where to show validation errors when there is no usable Referer. */
    private function formFallback(Request $request): string
    {
        try {
            $this->router()->match('GET', $request->path());
            return $request->path();
        } catch (HttpException $exception) {
            return '/';
        }
    }

    /** Path of the Referer when it is on this host, otherwise "/". */
    public function previousPath(Request $request, string $fallback = '/'): string
    {
        $referer = $request->header('referer');
        if ($referer === '') {
            return $fallback;
        }
        $parts = parse_url($referer);
        if (!is_array($parts) || !isset($parts['path']) || strtolower($parts['host'] ?? '') !== $request->host()) {
            return $fallback;
        }
        $path = '/' . ltrim($parts['path'], '/');
        return isset($parts['query']) ? $path . '?' . $parts['query'] : $path;
    }

    private function applySecurityHeaders(Request $request, Response $response): void
    {
        $ancestors = (string) $this->config->get('security.frame_ancestors', "'self'");
        $defaults = [
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
            'Cross-Origin-Opener-Policy' => 'same-origin-allow-popups',
            'Content-Security-Policy' => "default-src 'self'; base-uri 'self'; object-src 'none'; "
                . "script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self'; "
                . "connect-src 'self'; form-action 'self' https: http:; "
                . "frame-src 'self' https://www.youtube-nocookie.com https://open.spotify.com https://player.vimeo.com; "
                . 'frame-ancestors ' . $ancestors,
        ];
        // X-Frame-Options cannot express an allow-list, so only send it for the strict settings.
        if ($ancestors === "'self'") {
            $defaults['X-Frame-Options'] = 'SAMEORIGIN';
        } elseif ($ancestors === "'none'") {
            $defaults['X-Frame-Options'] = 'DENY';
        }
        if ($request->isSecure()) {
            $defaults['Strict-Transport-Security'] = 'max-age=31536000';
        }
        if ($this->session !== null && $this->session->isStarted()) {
            $defaults['Cache-Control'] = 'private, no-store';
        }
        foreach ($defaults as $name => $value) {
            if (!$response->hasHeader($name)) {
                $response->header($name, $value);
            }
        }
    }
}
