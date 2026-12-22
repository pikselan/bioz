<?php

declare(strict_types=1);

use Bioz\Controllers\AuthController;
use Bioz\Controllers\BioController;
use Bioz\Controllers\DashboardController;
use Bioz\Controllers\HomeController;
use Bioz\Controllers\LinkController;
use Bioz\Controllers\MediaController;
use Bioz\Controllers\PublicPageController;
use Bioz\Controllers\RedirectController;
use Bioz\Controllers\SettingsController;
use Bioz\Core\Router;

/*
 * Route table. Middleware: auth, guest, admin, api.
 * Every unsafe web request (POST etc.) is CSRF-checked unless 'csrf' => false.
 * Routes with 'domain' => true also answer on customers' own domains.
 */
return static function (Router $router): void {
    $router->get('/', [HomeController::class, 'index'], ['domain' => true]);
    $router->get('/pricing', [HomeController::class, 'pricing']);

    $router->group(['middleware' => ['guest']], static function (Router $router): void {
        $router->get('/login', [AuthController::class, 'showLogin']);
        $router->post('/login', [AuthController::class, 'login']);
        $router->get('/register', [AuthController::class, 'showRegister']);
        $router->post('/register', [AuthController::class, 'register']);
        $router->get('/forgot-password', [AuthController::class, 'showForgot']);
        $router->post('/forgot-password', [AuthController::class, 'forgot']);
    });

    $router->get('/reset-password/{token:[a-f0-9]{64}}', [AuthController::class, 'showReset']);
    $router->post('/reset-password/{token:[a-f0-9]{64}}', [AuthController::class, 'reset']);
    $router->get('/verify-email/{token:[a-f0-9]{64}}', [AuthController::class, 'verifyEmail']);
    $router->post('/email/resend', [AuthController::class, 'resendVerification'], ['middleware' => ['auth']]);
    $router->post('/logout', [AuthController::class, 'logout'], ['middleware' => ['auth']]);

    $router->group(['prefix' => '/dashboard', 'middleware' => ['auth']], static function (Router $router): void {
        $router->get('', [DashboardController::class, 'index']);
        $router->post('/workspace/switch', [SettingsController::class, 'switchWorkspace']);
        $router->get('/settings', [SettingsController::class, 'index']);
        $router->post('/settings/profile', [SettingsController::class, 'updateProfile']);
        $router->post('/settings/password', [SettingsController::class, 'updatePassword']);
        $router->post('/settings/sessions/revoke-others', [SettingsController::class, 'revokeOtherSessions']);
        $router->post('/settings/sessions/{id:\d+}/revoke', [SettingsController::class, 'revokeSession']);

        $router->get('/links', [LinkController::class, 'index']);
        $router->get('/links/new', [LinkController::class, 'create']);
        $router->post('/links', [LinkController::class, 'store']);
        $router->get('/links/{id:\d+}', [LinkController::class, 'show']);
        $router->get('/links/{id:\d+}/edit', [LinkController::class, 'edit']);
        $router->post('/links/{id:\d+}', [LinkController::class, 'update']);
        $router->post('/links/{id:\d+}/toggle', [LinkController::class, 'toggle']);
        $router->post('/links/{id:\d+}/delete', [LinkController::class, 'destroy']);

        $router->get('/bio', [BioController::class, 'index']);
        $router->get('/bio/new', [BioController::class, 'create']);
        $router->post('/bio', [BioController::class, 'store']);
        $router->get('/bio/{id:\d+}', [BioController::class, 'edit']);
        $router->post('/bio/{id:\d+}', [BioController::class, 'update']);
        $router->post('/bio/{id:\d+}/delete', [BioController::class, 'destroy']);
        $router->get('/bio/{id:\d+}/preview', [BioController::class, 'preview']);
        $router->post('/bio/{id:\d+}/reorder', [BioController::class, 'reorder']);
        $router->get('/bio/{id:\d+}/blocks/new', [BioController::class, 'newBlock']);
        $router->post('/bio/{id:\d+}/blocks', [BioController::class, 'storeBlock']);
        $router->get('/bio/{id:\d+}/blocks/{block:\d+}/edit', [BioController::class, 'editBlock']);
        $router->post('/bio/{id:\d+}/blocks/{block:\d+}', [BioController::class, 'updateBlock']);
        $router->post('/bio/{id:\d+}/blocks/{block:\d+}/toggle', [BioController::class, 'toggleBlock']);
        $router->post('/bio/{id:\d+}/blocks/{block:\d+}/move', [BioController::class, 'moveBlock']);
        $router->post('/bio/{id:\d+}/blocks/{block:\d+}/delete', [BioController::class, 'destroyBlock']);
    });

    // Public media and tracked bio buttons, also served on customers' domains.
    $router->get('/media/{workspace:\d+}/{file:[a-f0-9]{32}\.(?:webp|jpg|png)}', [MediaController::class, 'show'], ['domain' => true]);
    $router->get('/b/{id:\d+}', [PublicPageController::class, 'click'], ['domain' => true]);

    // Short links and bio pages. Must stay last: it matches any single segment.
    // POST only unlocks password links; it needs no CSRF token (or session) and is rate limited.
    $router->get('/{slug:[A-Za-z0-9_-]{1,64}}', [RedirectController::class, 'show'], ['domain' => true]);
    $router->post('/{slug:[A-Za-z0-9_-]{1,64}}', [RedirectController::class, 'show'], ['domain' => true, 'csrf' => false]);
};
