<?php

declare(strict_types=1);

namespace Bioz\Services;

use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Models\ApiKey;
use Bioz\Models\User;
use Bioz\Models\Workspace;

/** Bearer API-key authentication with scopes, plan checks and rate limiting. */
final class ApiAuthService extends Service
{
    public function authenticate(Request $request, ?string $scope = null): void
    {
        $token = $request->bearerToken();
        if ($token === null) {
            throw $this->unauthenticated('Sertakan header "Authorization: Bearer <api_key>".', 'unauthenticated');
        }

        /** @var ApiKey $keys */
        $keys = $this->model(ApiKey::class);
        $key = $keys->findUsable($token);
        if ($key === null) {
            // Slow down guessing without penalising valid clients on the same IP.
            $this->app->rateLimiter()->enforce('api-auth-fail:' . $request->ip(), 30, 60);
            throw $this->unauthenticated('API key tidak valid, dicabut, atau kedaluwarsa.', 'invalid_api_key');
        }

        $user = $this->model(User::class)->find((int) $key['user_id']);
        $workspace = $this->model(Workspace::class)->findForMember((int) $key['workspace_id'], (int) $key['user_id']);
        if ($user === null || $user['status'] !== 'active' || $workspace === null || $workspace['status'] !== 'active') {
            throw new HttpException(403, 'Akun atau workspace pemilik API key tidak aktif.', 'account_inactive');
        }

        $plan = $this->model(PlanService::class)->effectivePlan((int) $workspace['id']);
        $this->rateLimit((int) $key['id'], (int) $plan['api_rate_per_minute']);

        if ($plan['api_access'] === 'none') {
            throw new HttpException(403, 'Paket Anda tidak menyertakan akses API.', 'plan_has_no_api_access');
        }
        if ($scope !== null) {
            if (!in_array($scope, explode(' ', $key['scopes']), true)) {
                throw new HttpException(403, 'API key tidak memiliki scope "' . $scope . '".', 'insufficient_scope');
            }
            if (in_array($scope, ApiKey::WRITE_SCOPES, true)) {
                if ($plan['api_access'] !== 'full') {
                    throw new HttpException(403, 'Paket Anda hanya mengizinkan akses API baca.', 'plan_read_only');
                }
                if ($workspace['role'] === 'viewer') {
                    throw new HttpException(403, 'Peran viewer tidak dapat mengubah data.', 'forbidden');
                }
            }
        }

        $keys->touch($key);
        $this->app->auth()->actAs($user, $workspace);
    }

    private function unauthenticated(string $message, string $code): HttpException
    {
        return new HttpException(401, $message, $code, [], ['WWW-Authenticate' => 'Bearer realm="bioz-api"']);
    }

    private function rateLimit(int $keyId, int $perMinute): void
    {
        $result = $this->app->rateLimiter()->hit('api:' . $keyId, $perMinute, 60);
        $this->app->addResponseHeader('X-RateLimit-Limit', (string) $result['limit']);
        $this->app->addResponseHeader('X-RateLimit-Remaining', (string) $result['remaining']);
        $this->app->addResponseHeader('X-RateLimit-Reset', (string) $result['reset']);
        if (!$result['allowed']) {
            throw new HttpException(429, 'Batas permintaan API terlampaui.', 'rate_limited', [], ['Retry-After' => (string) $result['retry_after']]);
        }
    }
}
