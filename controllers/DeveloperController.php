<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Core\ValidationException;
use Bioz\Models\ApiKey;
use Bioz\Models\WebhookDelivery;
use Bioz\Models\WebhookEndpoint;
use Bioz\Services\AuditService;
use Bioz\Services\PlanService;
use Bioz\Services\WebhookService;

/** API keys and outgoing webhooks of a workspace (owner and admins only). */
final class DeveloperController extends Controller
{
    const MAX_WEBHOOKS = 5;
    const EXPIRY_DAYS = ['' => 'Tidak kedaluwarsa', '30' => '30 hari', '90' => '90 hari', '365' => '1 tahun'];

    private function keys(): ApiKey
    {
        return $this->app->get(ApiKey::class);
    }

    private function endpoints(): WebhookEndpoint
    {
        return $this->app->get(WebhookEndpoint::class);
    }

    private function plan(): array
    {
        return $this->app->get(PlanService::class)->effectivePlan($this->workspaceId());
    }

    private function audit(string $action, int $id, array $meta = []): void
    {
        $this->app->get(AuditService::class)->log($action, strstr($action, '.', true), $id, $meta, $this->workspaceId());
    }

    private function findEndpoint(string $id): array
    {
        $this->requireRole(self::MANAGERS);
        $endpoint = $this->endpoints()->findForWorkspace((int) $id, $this->workspaceId());
        if ($endpoint === null) {
            throw new HttpException(404, 'Webhook tidak ditemukan.');
        }
        return $endpoint;
    }

    public function index(Request $request): Response
    {
        $this->requireRole(self::MANAGERS);
        return $this->page(null);
    }

    /** The API guide shipped with the app, readable by any signed-in user. */
    public function docs(Request $request): Response
    {
        $file = dirname(__DIR__) . '/docs/API.md';
        if (!is_file($file)) {
            throw new HttpException(404, 'Panduan API tidak tersedia.');
        }
        return Response::text((string) file_get_contents($file));
    }

    private function page(?string $newToken): Response
    {
        $workspaceId = $this->workspaceId();
        $deliveries = $this->app->get(WebhookDelivery::class);
        $webhooks = $this->endpoints()->listForWorkspace($workspaceId);
        foreach ($webhooks as &$webhook) {
            $webhook['deliveries'] = $deliveries->recent((int) $webhook['id'], 5);
        }
        unset($webhook);

        return $this->view('dashboard/developer', [
            'title' => 'API & Webhook',
            'section' => 'api',
            'keys' => $this->keys()->listForWorkspace($workspaceId),
            'webhooks' => $webhooks,
            'plan' => $this->plan(),
            'newToken' => $newToken,
        ]);
    }

    public function storeKey(Request $request): Response
    {
        $this->requireVerified();
        $this->requireRole(self::MANAGERS);
        $workspaceId = $this->workspaceId();
        $this->app->rateLimiter()->enforce('api-key-create:' . $workspaceId, 20, 3600);

        $plan = $this->plan();
        if ($plan['api_access'] === 'none') {
            throw ValidationException::single('name', 'Akses API tidak tersedia di paket ' . $plan['name'] . '.', 'plan_feature_required');
        }
        $name = $request->input('name');
        if ($name === '' || mb_strlen($name) > 80) {
            throw ValidationException::single('name', 'Nama key wajib diisi, maksimal 80 karakter.');
        }
        $requested = array_filter((array) $request->raw('scopes'), 'is_string');
        $scopes = array_values(array_intersect(array_keys(ApiKey::SCOPES), $requested));
        if ($scopes === []) {
            throw ValidationException::single('scopes', 'Pilih minimal satu izin.');
        }
        if ($plan['api_access'] !== 'full' && array_intersect($scopes, ApiKey::WRITE_SCOPES) !== []) {
            throw ValidationException::single('scopes', 'Paket ' . $plan['name'] . ' hanya mengizinkan izin baca.', 'plan_read_only');
        }
        $expiry = $request->input('expires_in');
        if (!array_key_exists($expiry, self::EXPIRY_DAYS)) {
            throw ValidationException::single('expires_in', 'Masa berlaku tidak valid.');
        }

        $key = $this->app->db()->transaction(function () use ($workspaceId, $plan, $name, $scopes, $expiry) {
            $plans = $this->app->get(PlanService::class);
            $plans->lockWorkspace($workspaceId);
            $plans->assertQuota($plan['max_api_keys'], $this->keys()->countActive($workspaceId), 'API key');
            return $this->keys()->issue(
                $workspaceId,
                (int) $this->user()['id'],
                $name,
                $scopes,
                $expiry === '' ? null : now_utc((int) $expiry * 86400)
            );
        });
        $this->audit('api_key.created', $key['id'], ['scopes' => $scopes]);

        // Rendered directly (not redirected) so the plain token is never stored.
        return $this->page($key['token'])->header('Cache-Control', 'no-store');
    }

    public function revokeKey(Request $request, string $id): Response
    {
        $this->requireRole(self::MANAGERS);
        if (!$this->keys()->revoke((int) $id, $this->workspaceId())) {
            throw new HttpException(404, 'API key tidak ditemukan.');
        }
        $this->audit('api_key.revoked', (int) $id);
        return $this->redirect('/dashboard/api', 'success', 'API key dicabut.');
    }

    public function storeWebhook(Request $request): Response
    {
        $this->requireVerified();
        $this->requireRole(self::MANAGERS);
        $workspaceId = $this->workspaceId();
        $this->app->rateLimiter()->enforce('webhook-create:' . $workspaceId, 20, 3600);

        $this->app->get(PlanService::class)->assertFeature($this->plan(), 'feature_webhooks', 'Webhook', 'url');
        $url = $this->app->get(WebhookService::class)->validateUrl($request->input('url'));
        $requested = array_filter((array) $request->raw('events'), 'is_string');
        $events = array_values(array_intersect(array_keys(WebhookEndpoint::EVENTS), $requested));
        if ($events === []) {
            throw ValidationException::single('events', 'Pilih minimal satu kejadian.');
        }

        $id = $this->app->db()->transaction(function () use ($workspaceId, $url, $events) {
            $plans = $this->app->get(PlanService::class);
            $plans->lockWorkspace($workspaceId);
            $plans->assertQuota(self::MAX_WEBHOOKS, count($this->endpoints()->listForWorkspace($workspaceId)), 'webhook');
            return $this->endpoints()->create([
                'workspace_id' => $workspaceId,
                'url' => $url,
                'secret' => 'whsec_' . bin2hex(random_bytes(24)),
                'events' => implode(',', $events),
                'created_at' => now_utc(),
                'updated_at' => now_utc(),
            ]);
        });
        $this->audit('webhook.created', $id, ['events' => $events]);
        return $this->redirect('/dashboard/api#webhooks', 'success', 'Webhook ditambahkan. Salin secret-nya untuk memeriksa tanda tangan.');
    }

    public function toggleWebhook(Request $request, string $id): Response
    {
        $endpoint = $this->findEndpoint($id);
        $active = !(int) $endpoint['is_active'];
        $this->endpoints()->updateById((int) $endpoint['id'], [
            'is_active' => $active ? 1 : 0,
            'failure_count' => $active ? 0 : (int) $endpoint['failure_count'],
            'updated_at' => now_utc(),
        ]);
        return $this->redirect('/dashboard/api#webhooks', 'success', $active ? 'Webhook diaktifkan.' : 'Webhook dinonaktifkan.');
    }

    public function testWebhook(Request $request, string $id): Response
    {
        $endpoint = $this->findEndpoint($id);
        $this->app->get(PlanService::class)->assertFeature($this->plan(), 'feature_webhooks', 'Webhook', 'url');
        $this->app->rateLimiter()->enforce('webhook-test:' . $endpoint['id'], 10, 3600);
        $webhooks = $this->app->get(WebhookService::class);
        $deliveryId = $webhooks->queue($endpoint, 'ping', ['message' => 'Uji webhook dari Bioz']);
        if ($webhooks->attempt($deliveryId)) {
            return $this->redirect('/dashboard/api#webhooks', 'success', 'Uji webhook terkirim.');
        }
        // A test is not retried.
        $deliveries = $this->app->get(WebhookDelivery::class);
        $deliveries->updateById($deliveryId, ['status' => 'failed']);
        $error = (string) ($deliveries->find($deliveryId)['error'] ?? '');
        return $this->redirect('/dashboard/api#webhooks', 'warning', 'Uji webhook gagal: ' . $error);
    }

    public function destroyWebhook(Request $request, string $id): Response
    {
        $endpoint = $this->findEndpoint($id);
        $this->endpoints()->deleteById((int) $endpoint['id']);
        $this->audit('webhook.deleted', (int) $endpoint['id']);
        return $this->redirect('/dashboard/api#webhooks', 'success', 'Webhook dihapus.');
    }
}
