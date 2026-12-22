<?php

declare(strict_types=1);

namespace Bioz\Controllers\Api;

use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Services\ApiAuthService;
use Bioz\Services\PlanService;

final class AccountController extends ApiController
{
    public function show(Request $request): Response
    {
        $user = $this->user();
        $workspace = $this->workspace();
        $plans = $this->app->get(PlanService::class);
        $plan = $plans->effectivePlan((int) $workspace['id']);
        $key = $this->app->get(ApiAuthService::class)->currentKey();

        return $this->data([
            'user' => ['name' => $user['name'], 'email' => $user['email']],
            'workspace' => ['id' => (int) $workspace['id'], 'name' => $workspace['name'], 'role' => $workspace['role']],
            'plan' => [
                'code' => $plan['code'],
                'name' => $plan['name'],
                'api_access' => $plan['api_access'],
                'rate_limit_per_minute' => (int) $plan['api_rate_per_minute'],
                'max_links' => $plan['max_links'] === null ? null : (int) $plan['max_links'],
                'max_bio_pages' => $plan['max_bio_pages'] === null ? null : (int) $plan['max_bio_pages'],
                'analytics_days' => (int) $plan['analytics_days'],
            ],
            'usage' => $plans->usage((int) $workspace['id']),
            'api_key' => [
                'name' => $key['name'],
                'scopes' => explode(' ', $key['scopes']),
                'expires_at' => iso_utc($key['expires_at']),
            ],
        ]);
    }
}
