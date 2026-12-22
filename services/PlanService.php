<?php

declare(strict_types=1);

namespace Bioz\Services;

use Bioz\Core\ValidationException;
use Bioz\Models\Plan;
use Bioz\Models\Subscription;

/** Resolves which plan a workspace is entitled to right now, and enforces its limits. */
final class PlanService extends Service
{
    /** @var array<int, array> per-request cache */
    private $cache = [];

    public function effectivePlan(int $workspaceId): array
    {
        if (isset($this->cache[$workspaceId])) {
            return $this->cache[$workspaceId];
        }
        $plans = $this->model(Plan::class);
        $subscription = $this->model(Subscription::class)->findByWorkspace($workspaceId);
        if ($subscription !== null && $this->grantsPlan($subscription)) {
            $plan = $plans->find((int) $subscription['plan_id']);
            if ($plan !== null) {
                return $this->cache[$workspaceId] = $plan;
            }
        }
        return $this->cache[$workspaceId] = $plans->free();
    }

    /** Call after changing a subscription or a plan. */
    public function forget(): void
    {
        $this->cache = [];
    }

    /**
     * trial: until trial_ends_at; active: until the period ends plus the grace
     * period (no period = permanent); past_due: during the grace period;
     * expired/cancelled: no. Time based, so it holds even if cron never runs.
     */
    public function grantsPlan(array $subscription): bool
    {
        $grace = (int) $this->app->config()->get('billing.past_due_grace_days', 7) * 86400;
        $end = $subscription['current_period_end'] ?? null;
        switch ($subscription['status']) {
            case 'active':
                if ($end === null) {
                    return true;
                }
                return !empty($subscription['cancel_at_period_end']) ? $end > now_utc() : $end > now_utc(-$grace);
            case 'trial':
                return $subscription['trial_ends_at'] !== null && $subscription['trial_ends_at'] > now_utc();
            case 'past_due':
                return $end !== null && $end > now_utc(-$grace);
        }
        return false;
    }

    /**
     * Team seats only exist on plans with more than one member: after a
     * downgrade everyone except the owner becomes read-only.
     */
    public function applySeatLimit(array $workspace): array
    {
        if ($workspace['role'] !== 'owner' && (int) $this->effectivePlan((int) $workspace['id'])['max_team_members'] < 2) {
            $workspace['role'] = 'viewer';
            $workspace['seat_limited'] = true;
        }
        return $workspace;
    }

    /** @return array{links: int, bio_pages: int, members: int, api_keys: int, custom_domains: int} */
    public function usage(int $workspaceId): array
    {
        $row = $this->db()->one(
            'SELECT
                (SELECT COUNT(*) FROM links WHERE workspace_id = ? AND deleted_at IS NULL) AS links,
                (SELECT COUNT(*) FROM bio_pages WHERE workspace_id = ? AND deleted_at IS NULL) AS bio_pages,
                (SELECT COUNT(*) FROM workspace_members WHERE workspace_id = ?) AS members,
                (SELECT COUNT(*) FROM api_keys WHERE workspace_id = ? AND revoked_at IS NULL) AS api_keys,
                (SELECT COUNT(*) FROM custom_domains WHERE workspace_id = ?) AS custom_domains',
            [$workspaceId, $workspaceId, $workspaceId, $workspaceId, $workspaceId]
        );
        return array_map('intval', $row);
    }

    /** @param int|string|null $limit null = unlimited */
    public function assertQuota($limit, int $used, string $what): void
    {
        if ($limit !== null && $used >= (int) $limit) {
            throw ValidationException::single(
                'quota',
                'Kuota ' . $what . ' paket Anda sudah penuh (' . format_number($limit) . '). Upgrade paket untuk menambah.',
                'quota_exceeded'
            );
        }
    }

    public function assertFeature(array $plan, string $feature, string $label, string $field = 'plan'): void
    {
        if (empty($plan[$feature])) {
            throw ValidationException::single($field, $label . ' tidak tersedia di paket ' . $plan['name'] . '.', 'plan_feature_required');
        }
    }

    /** Serialises quota checks of one workspace (call inside a transaction). */
    public function lockWorkspace(int $workspaceId): void
    {
        $this->db()->value('SELECT id FROM workspaces WHERE id = ? FOR UPDATE', [$workspaceId]);
    }
}
