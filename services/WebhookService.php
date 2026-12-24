<?php

declare(strict_types=1);

namespace Bioz\Services;

use Bioz\Core\IpRange;
use Bioz\Core\UrlGuard;
use Bioz\Core\ValidationException;
use Bioz\Models\Plan;
use Bioz\Models\Subscription;
use Bioz\Models\WebhookDelivery;
use Bioz\Models\WebhookEndpoint;

/**
 * Outgoing webhooks. Payloads are signed with
 * X-Bioz-Signature: t=<unix time>,v1=HMAC_SHA256(secret, "<t>.<body>").
 */
final class WebhookService extends Service
{
    const MAX_ATTEMPTS = 6;
    /** Delay after attempt 1..5 in seconds. */
    const BACKOFF = [60, 300, 1800, 7200, 43200];
    const DISABLE_AFTER_FAILURES = 20;

    public static function sign(string $secret, int $timestamp, string $body): string
    {
        return 't=' . $timestamp . ',v1=' . hash_hmac('sha256', $timestamp . '.' . $body, $secret);
    }

    /** Queue an event for every subscribed endpoint and try it after the response. */
    public function dispatch(int $workspaceId, string $event, array $data): void
    {
        $endpoints = $this->model(WebhookEndpoint::class)->activeFor($workspaceId, $event);
        if ($endpoints === [] || !$this->model(PlanService::class)->effectivePlan($workspaceId)['feature_webhooks']) {
            return;
        }
        foreach ($endpoints as $endpoint) {
            $id = $this->queue($endpoint, $event, $data);
            $this->app->defer(function () use ($id) {
                $this->attempt($id);
            });
        }
    }

    /** Sends subscription.updated with the current state of the workspace's plan. */
    public function subscriptionChanged(int $workspaceId): void
    {
        $subscription = $this->model(Subscription::class)->findByWorkspace($workspaceId);
        if ($subscription === null) {
            return;
        }
        $plan = $this->model(Plan::class)->find((int) $subscription['plan_id']);
        $this->dispatch($workspaceId, 'subscription.updated', [
            'plan' => $plan['code'] ?? null,
            'status' => $subscription['status'],
            'trial_ends_at' => iso_utc($subscription['trial_ends_at']),
            'current_period_end' => iso_utc($subscription['current_period_end']),
        ]);
    }

    public function queue(array $endpoint, string $event, array $data): int
    {
        $payload = json_encode([
            'id' => 'evt_' . bin2hex(random_bytes(12)),
            'event' => $event,
            'created_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'data' => $data,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $this->model(WebhookDelivery::class)->create([
            'endpoint_id' => $endpoint['id'],
            'event' => $event,
            'payload' => $payload,
            'status' => 'pending',
            'next_attempt_at' => now_utc(),
            'created_at' => now_utc(),
        ]);
    }

    public function attempt(int $deliveryId): bool
    {
        $deliveries = $this->model(WebhookDelivery::class);
        $delivery = $deliveries->find($deliveryId);
        if ($delivery === null || $delivery['status'] !== 'pending') {
            return false;
        }
        $attempt = (int) $delivery['attempts'] + 1;
        // Claim the delivery so a concurrent cron run does not send it twice.
        $claimed = $this->db()->update(
            'webhook_deliveries',
            ['attempts' => $attempt, 'next_attempt_at' => now_utc(600)],
            "id = ? AND attempts = ? AND status = 'pending'",
            [$deliveryId, (int) $delivery['attempts']]
        );
        if ($claimed !== 1) {
            return false;
        }

        $endpoint = $this->model(WebhookEndpoint::class)->find((int) $delivery['endpoint_id']);
        $result = $this->send($endpoint, $delivery);
        $ok = $result['status'] >= 200 && $result['status'] < 300;

        $update = ['response_code' => $result['status'] ?: null, 'error' => $ok ? null : substr((string) ($result['error'] ?? 'HTTP ' . $result['status']), 0, 255)];
        if ($ok) {
            $update['status'] = 'delivered';
            $update['delivered_at'] = now_utc();
        } elseif ($attempt >= self::MAX_ATTEMPTS) {
            $update['status'] = 'failed';
        } else {
            $update['next_attempt_at'] = now_utc(self::BACKOFF[$attempt - 1]);
        }
        $deliveries->updateById($deliveryId, $update);

        $failures = $ok ? 0 : (int) $endpoint['failure_count'] + 1;
        $this->model(WebhookEndpoint::class)->updateById((int) $endpoint['id'], [
            'failure_count' => $failures,
            'last_status' => $result['status'] ?: null,
            'last_delivered_at' => now_utc(),
            'is_active' => $failures >= self::DISABLE_AFTER_FAILURES ? 0 : (int) $endpoint['is_active'],
        ]);
        return $ok;
    }

    /** @return array{status: int, body: string, error: ?string} */
    private function send(array $endpoint, array $delivery): array
    {
        $url = $endpoint['url'];
        $host = trim(UrlGuard::host($url), '[]');
        $port = (int) (parse_url($url, PHP_URL_PORT) ?: (stripos($url, 'https:') === 0 ? 443 : 80));
        $ips = $this->app->resolver()->ips($host);
        if ($ips === [] || array_filter($ips, [IpRange::class, 'isPublic']) !== $ips) {
            return ['status' => 0, 'body' => '', 'error' => 'Host tujuan tidak dapat diresolusi ke alamat publik'];
        }
        $ipv4 = array_values(array_filter($ips, static function ($ip) {
            return strpos($ip, ':') === false;
        }));
        $pinned = $ipv4[0] ?? '[' . $ips[0] . ']';

        $body = (string) $delivery['payload'];
        return $this->app->http()->request('POST', $url, [
            'Content-Type: application/json',
            'X-Bioz-Event: ' . $delivery['event'],
            'X-Bioz-Delivery: ' . $delivery['id'],
            'X-Bioz-Signature: ' . self::sign($endpoint['secret'], time(), $body),
        ], $body, ['timeout' => 10, 'resolve' => [$host . ':' . $port . ':' . $pinned]]);
    }

    /** Validate an endpoint URL at configuration time. */
    public function validateUrl(string $url): string
    {
        $url = UrlGuard::normalize($url, 'url');
        if (strlen($url) > 500) {
            throw ValidationException::single('url', 'URL webhook maksimal 500 karakter.');
        }
        $ips = $this->app->resolver()->ips(trim(UrlGuard::host($url), '[]'));
        if ($ips === [] || array_filter($ips, [IpRange::class, 'isPublic']) !== $ips) {
            throw ValidationException::single('url', 'Host tidak dapat diresolusi ke alamat publik.');
        }
        return $url;
    }

    /** Cron entry point. */
    public function retryDue(int $limit = 100): array
    {
        $report = ['delivered' => 0, 'failed' => 0];
        foreach ($this->model(WebhookDelivery::class)->dueIds($limit) as $id) {
            $report[$this->attempt($id) ? 'delivered' : 'failed']++;
        }
        return $report;
    }
}
