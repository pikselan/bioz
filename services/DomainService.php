<?php

declare(strict_types=1);

namespace Bioz\Services;

use Bioz\Models\CustomDomain;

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
}
