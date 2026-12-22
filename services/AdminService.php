<?php

declare(strict_types=1);

namespace Bioz\Services;

use Bioz\Core\UrlGuard;
use Bioz\Core\ValidationException;
use Bioz\Models\BlockedDomain;
use Bioz\Models\Plan;
use Bioz\Models\Subscription;
use Bioz\Models\User;
use Bioz\Models\UserSession;

/** Super admin actions. Every change is written to the audit log. */
final class AdminService extends Service
{
    private function audit(string $action, string $targetType, $targetId, array $meta = [], ?int $workspaceId = null): void
    {
        $this->app->get(AuditService::class)->log('admin.' . $action, $targetType, $targetId, $meta, $workspaceId);
    }

    public function overview(): array
    {
        $db = $this->db();
        $since = now_utc(-30 * 86400);
        return [
            'users' => (int) $db->value('SELECT COUNT(*) FROM users'),
            'users_30d' => (int) $db->value('SELECT COUNT(*) FROM users WHERE created_at >= ?', [$since]),
            'links' => (int) $db->value('SELECT COUNT(*) FROM links WHERE deleted_at IS NULL'),
            'pages' => (int) $db->value('SELECT COUNT(*) FROM bio_pages WHERE deleted_at IS NULL'),
            'clicks_30d' => (int) $db->value("SELECT COUNT(*) FROM click_events WHERE event_type = 'click' AND occurred_at >= ?", [$since]),
            'revenue_30d' => (int) $db->value("SELECT COALESCE(SUM(amount), 0) FROM invoices WHERE status = 'paid' AND paid_at >= ?", [$since]),
            'awaiting' => (int) $db->value("SELECT COUNT(*) FROM invoices WHERE status = 'awaiting_confirmation'"),
            'reports' => (int) $db->value("SELECT COUNT(*) FROM abuse_reports WHERE status IN ('open', 'reviewing')"),
            'plans' => $db->all(
                "SELECT p.name, COUNT(s.id) AS total FROM plans p LEFT JOIN subscriptions s ON s.plan_id = p.id AND s.status IN ('active', 'trial')
                 GROUP BY p.id, p.name, p.sort_order ORDER BY p.sort_order"
            ),
        ];
    }

    public function setUserStatus(int $userId, string $status): void
    {
        $user = $this->model(User::class)->find($userId);
        if ($user === null || !in_array($status, ['active', 'suspended'], true)) {
            throw ValidationException::single('user', 'Pengguna tidak ditemukan.');
        }
        if ($user['role'] === 'super_admin') {
            throw ValidationException::single('user', 'Akun super admin tidak bisa ditangguhkan dari panel.');
        }
        $this->db()->transaction(function () use ($userId, $status) {
            $this->model(User::class)->updateById($userId, ['status' => $status, 'updated_at' => now_utc()]);
            // Suspended owners' links and pages stop working too.
            $this->db()->update('workspaces', ['status' => $status, 'updated_at' => now_utc()], 'owner_id = ?', [$userId]);
            if ($status === 'suspended') {
                $this->model(UserSession::class)->revokeAll($userId, null);
            }
        });
        $this->audit($status === 'suspended' ? 'user_suspended' : 'user_activated', 'user', $userId);
    }

    /** Grant a plan without payment; $months null = no end date. */
    public function setPlan(int $workspaceId, int $planId, ?int $months): void
    {
        $plan = $this->model(Plan::class)->find($planId);
        if ($plan === null || $this->db()->value('SELECT id FROM workspaces WHERE id = ?', [$workspaceId]) === null) {
            throw ValidationException::single('plan', 'Paket atau workspace tidak ditemukan.');
        }
        if ($months !== null && ($months < 1 || $months > 120)) {
            throw ValidationException::single('months', 'Lama berlaku 1–120 bulan, atau kosongkan untuk tanpa batas.');
        }
        $end = $plan['code'] === 'free' || $months === null ? null : BillingService::addMonths(now_utc(), $months);
        $this->model(Subscription::class)->save($workspaceId, [
            'plan_id' => $planId,
            'status' => 'active',
            'trial_ends_at' => null,
            'current_period_start' => now_utc(),
            'current_period_end' => $end,
            'cancel_at_period_end' => 0,
            'gateway' => 'manual',
            'gateway_reference' => null,
        ]);
        $this->model(PlanService::class)->forget();
        $this->audit('plan_set', 'workspace', $workspaceId, ['plan' => $plan['code'], 'until' => $end], $workspaceId);
        $this->app->get(WebhookService::class)->subscriptionChanged($workspaceId);
    }

    public function updatePlan(int $planId, array $input): void
    {
        $plans = $this->model(Plan::class);
        $plan = $plans->find($planId);
        if ($plan === null) {
            throw ValidationException::single('plan', 'Paket tidak ditemukan.');
        }
        $data = ['updated_at' => now_utc()];
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 80) {
            throw ValidationException::single('name', 'Nama paket wajib diisi (maks. 80 karakter).');
        }
        $data['name'] = $name;
        $data['description'] = mb_substr(trim((string) ($input['description'] ?? '')), 0, 500);
        $numbers = ['price_monthly' => 'Harga bulanan', 'price_yearly' => 'Harga tahunan', 'trial_days' => 'Masa coba'] + Plan::LIMITS;
        foreach ($numbers as $column => $label) {
            $value = trim((string) ($input[$column] ?? ''));
            if ($value === '' && in_array($column, ['max_links', 'max_bio_pages'], true)) {
                $data[$column] = null;
                continue;
            }
            $max = in_array($column, ['trial_days', 'analytics_days'], true) ? 3650 : 100000000;
            if (!preg_match('/^\d{1,9}$/', $value) || (int) $value > $max) {
                throw ValidationException::single($column, $label . ' harus angka 0–' . $max . '.');
            }
            $data[$column] = (int) $value;
        }
        $access = (string) ($input['api_access'] ?? 'none');
        if (!in_array($access, ['none', 'read', 'full'], true)) {
            throw ValidationException::single('api_access', 'Akses API tidak valid.');
        }
        $data['api_access'] = $access;
        foreach (array_keys(Plan::FEATURES) as $feature) {
            $data[$feature] = empty($input[$feature]) ? 0 : 1;
        }
        $data['is_active'] = empty($input['is_active']) ? 0 : 1;
        $data['is_public'] = empty($input['is_public']) ? 0 : 1;
        if ($plan['code'] === 'free') {
            // Everyone falls back to it, so it must stay free and available.
            $data['price_monthly'] = $data['price_yearly'] = $data['trial_days'] = 0;
            $data['is_active'] = $data['is_public'] = 1;
        }
        $plans->updateById($planId, $data);
        $this->model(PlanService::class)->forget();
        $this->audit('plan_updated', 'plan', $plan['code'], ['price_monthly' => $data['price_monthly']]);
    }

    /** Suspend or restore the link or bio page behind a slug or URL. */
    public function moderate(string $type, int $id, bool $suspend, string $reason = ''): void
    {
        $table = $type === 'link' ? 'links' : 'bio_pages';
        $row = $this->db()->one("SELECT id, workspace_id, slug FROM $table WHERE id = ?", [$id]);
        if ($row === null) {
            throw ValidationException::single('target', 'Tautan atau halaman tidak ditemukan.');
        }
        $data = ['suspended_at' => $suspend ? now_utc() : null, 'updated_at' => now_utc()];
        if ($table === 'links') {
            $data['suspended_reason'] = $suspend ? mb_substr($reason, 0, 255) : null;
        }
        $this->db()->update($table, $data, 'id = ?', [$id]);
        $this->audit($suspend ? $type . '_suspended' : $type . '_restored', $type, $id, ['slug' => $row['slug'], 'reason' => $reason], (int) $row['workspace_id']);
    }

    /** @return array{0: string, 1: int}|null ('link'|'bio', id) for "slug", "/slug" or a full URL */
    public function findTarget(string $input): ?array
    {
        $path = trim($input);
        if (preg_match('#^https?://#i', $path)) {
            $path = (string) parse_url($path, PHP_URL_PATH);
        }
        $slug = trim($path, '/');
        if ($slug === '' || !preg_match('/^[A-Za-z0-9_-]{1,64}$/', $slug)) {
            return null;
        }
        $row = $this->model(\Bioz\Models\Slug::class)->resolve($slug);
        return $row === null ? null : [$row['target_type'] === 'bio' ? 'bio' : 'link', (int) $row['target_id']];
    }

    public function blockDomain(string $input, string $reason): void
    {
        $value = strtolower(trim($input));
        if (preg_match('#^[a-z]+://#', $value)) {
            $value = UrlGuard::host($value);
        }
        $value = preg_replace('/^www\./', '', trim($value, " \t./"));
        if (!preg_match('/^(?=.{4,190}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9-]{2,63}$/', $value)) {
            throw ValidationException::single('domain', 'Tulis nama domain, contoh: penipuan.com.');
        }
        $appHost = $this->app->appHost();
        if ($appHost !== '' && ($value === $appHost || substr($appHost, -strlen('.' . $value)) === '.' . $value)) {
            throw ValidationException::single('domain', 'Domain Bioz sendiri tidak bisa diblokir.');
        }
        if ($this->db()->value('SELECT 1 FROM blocked_domains WHERE domain = ?', [$value]) !== null) {
            return;
        }
        $this->model(BlockedDomain::class)->create([
            'domain' => $value, 'reason' => mb_substr(trim($reason), 0, 255),
            'created_by' => $this->app->auth()->id(), 'created_at' => now_utc(),
        ]);
        $this->audit('domain_blocked', 'domain', $value);
    }

    public function unblockDomain(int $id): void
    {
        $row = $this->model(BlockedDomain::class)->find($id);
        if ($row !== null) {
            $this->model(BlockedDomain::class)->deleteById($id);
            $this->audit('domain_unblocked', 'domain', $row['domain']);
        }
    }

    public function reports(string $status, int $limit, int $offset): array
    {
        $where = '1=1';
        $params = [];
        if (in_array($status, ['open', 'reviewing', 'resolved', 'dismissed'], true)) {
            $where = 'r.status = ?';
            $params = [$status];
        }
        $rows = $this->db()->all(
            "SELECT r.*, l.slug AS link_slug, l.destination_url, l.suspended_at AS link_suspended,
                    p.slug AS page_slug, p.suspended_at AS page_suspended
             FROM abuse_reports r
             LEFT JOIN links l ON l.id = r.link_id
             LEFT JOIN bio_pages p ON p.id = r.page_id
             WHERE $where ORDER BY r.id DESC LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );
        return ['rows' => $rows, 'total' => (int) $this->db()->value("SELECT COUNT(*) FROM abuse_reports r WHERE $where", $params)];
    }

    public function handleReport(int $id, string $status, string $note): void
    {
        if (!in_array($status, ['reviewing', 'resolved', 'dismissed'], true)) {
            throw ValidationException::single('status', 'Status tidak valid.');
        }
        $changed = $this->db()->update('abuse_reports', [
            'status' => $status,
            'handled_by' => $this->app->auth()->id(),
            'handled_at' => now_utc(),
            'resolution_note' => mb_substr(trim($note), 0, 500),
        ], 'id = ?', [$id]);
        if ($changed === 0) {
            throw ValidationException::single('report', 'Laporan tidak ditemukan.');
        }
        $this->audit('report_' . $status, 'report', $id);
    }
}
