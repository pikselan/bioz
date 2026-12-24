<?php

declare(strict_types=1);

namespace Bioz\Services;

use Bioz\Core\Database;
use Bioz\Core\UrlGuard;
use Bioz\Core\ValidationException;
use Bioz\Models\BioPage;
use Bioz\Models\CustomDomain;
use PDOException;

/** Customer domains pointing at their bio pages and short links. */
final class DomainService extends Service
{
    /**
     * Verified domain row for a request host, or null on the main site. "active"
     * is false when the workspace's plan no longer includes custom domains.
     */
    public function forHost(string $host): ?array
    {
        $appHost = $this->app->appHost();
        if ($appHost === '' || $host === $appHost || $host === 'www.' . $appHost || $host === 'localhost') {
            return null;
        }
        $domain = $this->model(CustomDomain::class)->findVerified($host);
        if ($domain === null) {
            return null;
        }
        $plan = $this->model(PlanService::class)->effectivePlan((int) $domain['workspace_id']);
        $domain['active'] = !empty($plan['feature_custom_domain']);
        return $domain;
    }

    const TXT_PREFIX = '_bioz-verify.';

    public function add(int $workspaceId, string $input): array
    {
        $domain = strtolower(trim($input));
        if (preg_match('#^[a-z]+://#', $domain)) {
            $domain = UrlGuard::host($domain);
        }
        $domain = rtrim($domain, "./ \t");
        if (!preg_match('/^(?=.{4,190}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{1,62}$/', $domain)) {
            throw ValidationException::single('domain', 'Tulis nama domain, contoh: link.tokoku.com.');
        }
        $appHost = preg_replace('/^www\./', '', $this->app->appHost());
        if ($appHost !== '' && ($domain === $appHost || substr($domain, -strlen('.' . $appHost)) === '.' . $appHost)) {
            throw ValidationException::single('domain', 'Domain Bioz tidak bisa dipakai.');
        }

        $plans = $this->model(PlanService::class);
        $plan = $plans->effectivePlan($workspaceId);
        $plans->assertFeature($plan, 'feature_custom_domain', 'Domain kustom', 'domain');
        $domains = $this->model(CustomDomain::class);
        try {
            $id = $this->db()->transaction(function () use ($plans, $plan, $domains, $workspaceId, $domain) {
                $plans->lockWorkspace($workspaceId);
                $count = (int) $this->db()->value('SELECT COUNT(*) FROM custom_domains WHERE workspace_id = ?', [$workspaceId]);
                $plans->assertQuota($plan['max_custom_domains'], $count, 'domain kustom');
                $existing = $domains->findByDomain($domain);
                // An unverified claim by someone else must not squat the domain.
                if ($existing !== null && ($existing['verified_at'] !== null || (int) $existing['workspace_id'] === $workspaceId)) {
                    throw ValidationException::single('domain', 'Domain ini sudah terdaftar.');
                }
                if ($existing !== null) {
                    $domains->deleteById((int) $existing['id']);
                }
                return $domains->create([
                    'workspace_id' => $workspaceId,
                    'domain' => $domain,
                    'verification_token' => 'bioz-verify=' . bin2hex(random_bytes(16)),
                    'created_at' => now_utc(),
                ]);
            });
        } catch (PDOException $exception) {
            if (Database::isDuplicateKey($exception)) {
                throw ValidationException::single('domain', 'Domain ini sudah terdaftar.');
            }
            throw $exception;
        }
        $this->app->get(AuditService::class)->log('domain.added', 'domain', $domain, [], $workspaceId);
        return $domains->find($id);
    }

    /** Proof of ownership: a TXT record holding the token. */
    public function verify(array $domain): bool
    {
        $records = $this->app->resolver()->txt(self::TXT_PREFIX . $domain['domain']);
        if (!in_array($domain['verification_token'], array_map('trim', $records), true)) {
            return false;
        }
        $this->model(CustomDomain::class)->updateById((int) $domain['id'], ['verified_at' => now_utc()]);
        $this->app->get(AuditService::class)->log('domain.verified', 'domain', $domain['domain'], [], (int) $domain['workspace_id']);
        return true;
    }

    /** Which bio page the domain root shows (null = the default page). */
    public function assign(array $domain, int $pageId): void
    {
        if ($pageId > 0 && $this->model(BioPage::class)->findOwned($pageId, (int) $domain['workspace_id']) === null) {
            throw ValidationException::single('bio_page_id', 'Halaman bio tidak ditemukan.');
        }
        $this->model(CustomDomain::class)->updateById((int) $domain['id'], ['bio_page_id' => $pageId > 0 ? $pageId : null]);
    }

    public function remove(array $domain): void
    {
        $this->model(CustomDomain::class)->deleteById((int) $domain['id']);
        $this->app->get(AuditService::class)->log('domain.removed', 'domain', $domain['domain'], [], (int) $domain['workspace_id']);
    }
}
