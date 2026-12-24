<?php

declare(strict_types=1);

namespace Bioz\Tests;

use Bioz\Core\Response;
use Bioz\Models\ApiKey;
use Bioz\Models\Workspace;
use Bioz\Tests\Support\ApiProbeController;

final class ApiAuthTest extends TestCase
{
    private function setUpKey(array $scopes, string $plan = 'free', string $status = 'active'): array
    {
        $router = $this->app->router();
        foreach (['read', 'links:write'] as $scope) {
            $router->get('/api/v1/probe/' . str_replace(':', '-', $scope), [ApiProbeController::class, 'show'], ['middleware' => ['api'], 'scope' => $scope]);
        }
        $user = $this->createUser('api@example.com');
        $workspace = $this->app->get(Workspace::class)->firstForMember((int) $user['id']);
        $this->setPlan((int) $workspace['id'], $plan, $status);
        $key = $this->app->get(ApiKey::class)->issue((int) $workspace['id'], (int) $user['id'], 'test', $scopes);
        return $key + ['workspace_id' => (int) $workspace['id']];
    }

    private function call(string $scope, ?string $token): Response
    {
        $headers = $token === null ? [] : ['authorization' => 'Bearer ' . $token];
        return $this->browser()->get('/api/v1/probe/' . $scope, $headers);
    }

    private function code(Response $response): string
    {
        return (string) (json_decode($response->body(), true)['code'] ?? '');
    }

    public function testMissingAndInvalidKeys(): void
    {
        $key = $this->setUpKey(['read'], 'premium');
        $missing = $this->call('read', null);
        $this->assertStatus(401, $missing);
        $this->assertContains('Bearer', (string) $missing->getHeader('WWW-Authenticate'));
        $this->assertSame('invalid_api_key', $this->code($this->call('read', 'bioz_' . str_repeat('0', 48))));

        $this->app->get(ApiKey::class)->revoke($key['id'], $key['workspace_id']);
        $this->assertSame('invalid_api_key', $this->code($this->call('read', $key['token'])));
    }

    public function testPlanControlsApiAccess(): void
    {
        $key = $this->setUpKey(['read', 'links:write'], 'free');
        $this->assertSame('plan_has_no_api_access', $this->code($this->call('read', $key['token'])));

        $this->setPlan($key['workspace_id'], 'starter');
        $read = $this->call('read', $key['token']);
        $this->assertStatus(200, $read);
        $this->assertSame('api@example.com', json_decode($read->body(), true)['email']);
        $this->assertSame('120', $read->getHeader('X-RateLimit-Limit'));
        $this->assertSame('plan_read_only', $this->code($this->call('links-write', $key['token'])));

        $this->setPlan($key['workspace_id'], 'premium');
        $this->assertStatus(200, $this->call('links-write', $key['token']));

        // An expired subscription falls back to the free plan.
        $this->setPlan($key['workspace_id'], 'premium', 'expired');
        $this->assertSame('plan_has_no_api_access', $this->code($this->call('read', $key['token'])));
    }

    public function testScopesAreEnforced(): void
    {
        $key = $this->setUpKey(['read'], 'premium');
        $this->assertStatus(200, $this->call('read', $key['token']));
        $this->assertSame('insufficient_scope', $this->code($this->call('links-write', $key['token'])));
    }

    public function testRateLimitPerKey(): void
    {
        $key = $this->setUpKey(['read'], 'premium');
        $this->app->db()->run("UPDATE plans SET api_rate_per_minute = 2 WHERE code = 'premium'");
        try {
            if (time() % 60 > 55) {
                sleep(61 - time() % 60); // avoid straddling a fixed window
            }
            $this->assertStatus(200, $this->call('read', $key['token']));
            $this->assertSame('0', $this->call('read', $key['token'])->getHeader('X-RateLimit-Remaining'));
            $limited = $this->call('read', $key['token']);
            $this->assertStatus(429, $limited);
            $this->assertTrue($limited->getHeader('Retry-After') !== null, 'Retry-After');
            $this->assertSame('rate_limited', $this->code($limited));
        } finally {
            $this->app->db()->run("UPDATE plans SET api_rate_per_minute = 600 WHERE code = 'premium'");
        }
    }
}
