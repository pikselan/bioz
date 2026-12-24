<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\Application;
use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Core\Response;

abstract class Controller
{
    const EDITORS = ['owner', 'admin', 'editor'];
    const MANAGERS = ['owner', 'admin'];

    /** @var Application */
    protected $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    protected function view(string $template, array $data = [], string $layout = 'app'): Response
    {
        return Response::html($this->app->view()->render($template, $data, $layout));
    }

    protected function redirect(string $url, string $type = '', string $message = ''): Response
    {
        if ($type !== '') {
            $this->app->session()->flash($type, $message);
        }
        return Response::redirect($url, 303);
    }

    protected function back(Request $request, string $fallback, string $type = '', string $message = ''): Response
    {
        return $this->redirect($this->app->previousPath($request, $fallback), $type, $message);
    }

    protected function user(): array
    {
        $user = $this->app->auth()->user();
        if ($user === null) {
            throw new HttpException(401);
        }
        return $user;
    }

    protected function workspace(): array
    {
        $workspace = $this->app->auth()->workspace();
        if ($workspace === null) {
            throw new HttpException(403, 'Akun Anda belum memiliki workspace.');
        }
        if ($workspace['status'] !== 'active') {
            throw new HttpException(403, 'Workspace ini sedang ditangguhkan. Hubungi dukungan Bioz.');
        }
        return $workspace;
    }

    protected function workspaceId(): int
    {
        return (int) $this->workspace()['id'];
    }

    protected function requireRole(array $roles): void
    {
        if (!in_array($this->workspace()['role'], $roles, true)) {
            throw new HttpException(403, 'Peran Anda di workspace ini tidak mengizinkan aksi tersebut.');
        }
    }

    protected function requireVerified(): void
    {
        if (!$this->app->auth()->isVerified()) {
            throw new HttpException(403, 'Verifikasi email Anda terlebih dahulu untuk menggunakan fitur ini.', 'email_unverified');
        }
    }

    /** Editing content requires a verified account with an editor role. */
    protected function authorizeEdit(): void
    {
        $this->requireVerified();
        $this->requireRole(self::EDITORS);
    }
}
