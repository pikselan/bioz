<?php

declare(strict_types=1);

use Bioz\Controllers\AdminController;
use Bioz\Controllers\AnalyticsController;
use Bioz\Controllers\Api\AccountController as ApiAccountController;
use Bioz\Controllers\Api\AnalyticsController as ApiAnalyticsController;
use Bioz\Controllers\Api\BioController as ApiBioController;
use Bioz\Controllers\Api\BillingWebhookController;
use Bioz\Controllers\Api\LinkController as ApiLinkController;
use Bioz\Controllers\AudienceController;
use Bioz\Controllers\AuthController;
use Bioz\Controllers\BillingController;
use Bioz\Controllers\BioController;
use Bioz\Controllers\DashboardController;
use Bioz\Controllers\DeveloperController;
use Bioz\Controllers\DomainController;
use Bioz\Controllers\HomeController;
use Bioz\Controllers\LinkController;
use Bioz\Controllers\MediaController;
use Bioz\Controllers\PublicPageController;
use Bioz\Controllers\RedirectController;
use Bioz\Controllers\ReportController;
use Bioz\Controllers\SeoController;
use Bioz\Controllers\SettingsController;
use Bioz\Controllers\TeamController;
use Bioz\Core\Router;

/*
 * Route table. Middleware: auth, guest, admin, api.
 * Every unsafe web request (POST etc.) is CSRF-checked unless 'csrf' => false.
 * Routes with 'domain' => true also answer on customers' own domains.
 */
return static function (Router $router): void {
    $router->get('/', [HomeController::class, 'index'], ['domain' => true]);
    $router->post('/coba-shortlink', [HomeController::class, 'storeGuestShortlink']);
    $router->get('/pricing', [HomeController::class, 'pricing']);
    $router->get('/untuk', [AudienceController::class, 'index']);
    $router->get('/untuk/{persona:[a-z0-9-]+}', [AudienceController::class, 'show']);
    $router->get('/robots.txt', [SeoController::class, 'robots'], ['domain' => true]);
    $router->get('/sitemap.xml', [SeoController::class, 'sitemap'], ['domain' => true]);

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

        $router->get('/api', [DeveloperController::class, 'index']);
        $router->get('/api/docs', [DeveloperController::class, 'docs']);
        $router->post('/api/keys', [DeveloperController::class, 'storeKey']);
        $router->post('/api/keys/{id:\d+}/revoke', [DeveloperController::class, 'revokeKey']);
        $router->post('/api/webhooks', [DeveloperController::class, 'storeWebhook']);
        $router->post('/api/webhooks/{id:\d+}/toggle', [DeveloperController::class, 'toggleWebhook']);
        $router->post('/api/webhooks/{id:\d+}/test', [DeveloperController::class, 'testWebhook']);
        $router->post('/api/webhooks/{id:\d+}/delete', [DeveloperController::class, 'destroyWebhook']);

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

        $router->get('/team', [TeamController::class, 'index']);
        $router->post('/team', [TeamController::class, 'add']);
        $router->post('/team/leave', [TeamController::class, 'leave']);
        $router->post('/team/{id:\d+}', [TeamController::class, 'updateRole']);
        $router->post('/team/{id:\d+}/delete', [TeamController::class, 'remove']);

        $router->get('/domains', [DomainController::class, 'index']);
        $router->post('/domains', [DomainController::class, 'store']);
        $router->post('/domains/{id:\d+}', [DomainController::class, 'update']);
        $router->post('/domains/{id:\d+}/verify', [DomainController::class, 'verify']);
        $router->post('/domains/{id:\d+}/delete', [DomainController::class, 'destroy']);

        $router->get('/analytics', [AnalyticsController::class, 'index']);
        $router->get('/analytics/export', [AnalyticsController::class, 'export']);

        $router->get('/billing', [BillingController::class, 'index']);
        $router->post('/billing/checkout', [BillingController::class, 'checkout']);
        $router->post('/billing/trial', [BillingController::class, 'trial']);
        $router->get('/billing/invoices/{id:\d+}', [BillingController::class, 'invoice']);
        $router->post('/billing/invoices/{id:\d+}/confirm', [BillingController::class, 'confirm']);
        $router->post('/billing/invoices/{id:\d+}/cancel', [BillingController::class, 'cancel']);
    });

    $router->get('/report', [ReportController::class, 'show']);
    $router->post('/report', [ReportController::class, 'store']);

    $router->group(['prefix' => '/admin', 'middleware' => ['auth', 'admin']], static function (Router $router): void {
        $router->get('', [AdminController::class, 'index']);
        $router->get('/users', [AdminController::class, 'users']);
        $router->post('/users/{id:\d+}/status', [AdminController::class, 'userStatus']);
        $router->post('/workspaces/{id:\d+}/plan', [AdminController::class, 'setPlan']);
        $router->get('/payments', [AdminController::class, 'payments']);
        $router->post('/payments/{id:\d+}', [AdminController::class, 'payment']);
        $router->get('/plans', [AdminController::class, 'plans']);
        $router->post('/plans/{id:\d+}', [AdminController::class, 'updatePlan']);
        $router->get('/reports', [AdminController::class, 'reports']);
        $router->post('/reports/{id:\d+}', [AdminController::class, 'handleReport']);
        $router->post('/moderate', [AdminController::class, 'moderate']);
        $router->get('/blocked-domains', [AdminController::class, 'domains']);
        $router->post('/blocked-domains', [AdminController::class, 'blockDomain']);
        $router->post('/blocked-domains/{id:\d+}/delete', [AdminController::class, 'unblockDomain']);
        $router->get('/settings', [AdminController::class, 'settings']);
        $router->post('/settings', [AdminController::class, 'updateSettings']);
        $router->get('/audit', [AdminController::class, 'audit']);
    });

    // REST API: Bearer API keys, see docs/API.md.
    $router->group(['prefix' => '/api/v1', 'middleware' => ['api']], static function (Router $router): void {
        $read = ['scope' => 'read'];
        $links = ['scope' => 'links:write'];
        $bio = ['scope' => 'bio:write'];
        $analytics = ['scope' => 'analytics:read'];

        $router->get('/me', [ApiAccountController::class, 'show'], $read);

        $router->get('/links', [ApiLinkController::class, 'index'], $read);
        $router->post('/links', [ApiLinkController::class, 'store'], $links);
        $router->get('/links/{id:\d+}', [ApiLinkController::class, 'show'], $read);
        $router->patch('/links/{id:\d+}', [ApiLinkController::class, 'update'], $links);
        $router->delete('/links/{id:\d+}', [ApiLinkController::class, 'destroy'], $links);
        $router->get('/links/{id:\d+}/analytics', [ApiAnalyticsController::class, 'link'], $analytics);

        $router->get('/bio-pages', [ApiBioController::class, 'index'], $read);
        $router->post('/bio-pages', [ApiBioController::class, 'store'], $bio);
        $router->get('/bio-pages/{id:\d+}', [ApiBioController::class, 'show'], $read);
        $router->patch('/bio-pages/{id:\d+}', [ApiBioController::class, 'update'], $bio);
        $router->delete('/bio-pages/{id:\d+}', [ApiBioController::class, 'destroy'], $bio);
        $router->post('/bio-pages/{id:\d+}/blocks', [ApiBioController::class, 'storeBlock'], $bio);
        $router->post('/bio-pages/{id:\d+}/blocks/reorder', [ApiBioController::class, 'reorder'], $bio);
        $router->patch('/bio-pages/{id:\d+}/blocks/{blockId:\d+}', [ApiBioController::class, 'updateBlock'], $bio);
        $router->delete('/bio-pages/{id:\d+}/blocks/{blockId:\d+}', [ApiBioController::class, 'destroyBlock'], $bio);

        $router->get('/analytics', [ApiAnalyticsController::class, 'workspaceSummary'], $analytics);
    });

    // Payment notifications (signature checked, no session or CSRF token).
    $router->post('/api/v1/webhooks/billing', [BillingWebhookController::class, 'receive'], ['csrf' => false]);
    $router->post('/api/v1/webhooks/billing/{gateway:midtrans|xendit|tripay}', [BillingWebhookController::class, 'receive'], ['csrf' => false]);

    // Public media and tracked bio buttons, also served on customers' domains.
    $router->get('/media/{workspace:\d+}/{file:[a-f0-9]{32}\.(?:webp|jpg|png)}', [MediaController::class, 'show'], ['domain' => true]);
    $router->get('/b/{id:\d+}', [PublicPageController::class, 'click'], ['domain' => true]);

    // Short links and bio pages. Must stay last: it matches any single segment.
    // POST only unlocks password links; it needs no CSRF token (or session) and is rate limited.
    $router->get('/{slug:[A-Za-z0-9_-]{1,64}}', [RedirectController::class, 'show'], ['domain' => true]);
    $router->post('/{slug:[A-Za-z0-9_-]{1,64}}', [RedirectController::class, 'show'], ['domain' => true, 'csrf' => false]);
};
