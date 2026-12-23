<?php

declare(strict_types=1);

namespace Bioz\Tests;

use Bioz\Core\Response;
use Bioz\Models\ApiKey;
use Bioz\Models\Workspace;
use Bioz\Services\BillingService;
use Bioz\Services\PlanService;
use Bioz\Services\WebhookService;
use Bioz\Tests\Fakes\FakeDnsResolver;
use Bioz\Tests\Fakes\FakeHttpClient;

final class ApiTest extends TestCase
{
    /** @return array{token: string, workspace_id: int, user_id: int, id: int} */
    private function account(string $email, string $plan = 'premium', ?array $scopes = null): array
    {
        $user = $this->createUser($email);
        $workspaceId = (int) $this->app->get(Workspace::class)->firstForMember((int) $user['id'])['id'];
        $this->setPlan($workspaceId, $plan);
        $this->app->get(PlanService::class)->forget();
        $key = $this->app->get(ApiKey::class)->issue($workspaceId, (int) $user['id'], 'test', $scopes ?? array_keys(ApiKey::SCOPES));
        return $key + ['workspace_id' => $workspaceId, 'user_id' => (int) $user['id']];
    }

    private function api(array $account, string $method, string $path, ?array $body = null): Response
    {
        return $this->browser()->json($method, '/api/v1' . $path, $body, ['authorization' => 'Bearer ' . $account['token']]);
    }

    private function body(Response $response): array
    {
        return (array) json_decode($response->body(), true);
    }

    public function testAccountEndpoint(): void
    {
        $ani = $this->account('ani@example.com');
        $response = $this->api($ani, 'GET', '/me');
        $this->assertStatus(200, $response);
        $data = $this->body($response)['data'];
        $this->assertSame('ani@example.com', $data['user']['email']);
        $this->assertSame('premium', $data['plan']['code']);
        $this->assertSame(null, $data['plan']['max_links']);
        $this->assertSame('600', $response->getHeader('X-RateLimit-Limit'));
    }

    public function testLinkLifecycle(): void
    {
        $ani = $this->account('ani@example.com');

        $created = $this->api($ani, 'POST', '/links', [
            'url' => 'https://shopee.co.id/sepatu', 'alias' => 'sepatu', 'kind' => 'affiliate', 'product_price' => 150000.5,
            'routing_rules' => [['type' => 'country', 'value' => 'my', 'url' => 'https://shopee.com.my/a']],
        ]);
        $this->assertStatus(201, $created);
        $link = $this->body($created)['data'];
        $this->assertSame('https://bioz.test/sepatu', $link['short_url']);
        $this->assertSame('shopee', $link['marketplace']);
        $this->assertSame(150000.5, $link['product_price']);
        $this->assertSame('MY', $link['routing_rules'][0]['value']);
        $this->assertSame('/api/v1/links/' . $link['id'], $created->getHeader('Location'));
        $this->assertStatus(302, $this->browser()->get('/sepatu'));

        $list = $this->body($this->api($ani, 'GET', '/links?q=sepatu&per_page=500'));
        $this->assertSame(1, $list['meta']['total']);
        $this->assertSame(100, $list['meta']['per_page']);

        // PATCH only changes what is sent.
        $updated = $this->body($this->api($ani, 'PATCH', '/links/' . $link['id'], ['title' => 'Sepatu lari', 'is_active' => false]))['data'];
        $this->assertSame('Sepatu lari', $updated['title']);
        $this->assertSame('disabled', $updated['status']);
        $this->assertSame('https://shopee.co.id/sepatu', $updated['url']);
        $this->assertSame(1, count($updated['routing_rules']));

        foreach ([
            [['url' => 'javascript:alert(1)'], 'url'],
            [['url' => 'https://a.example.com', 'alias' => 'sepatu'], 'alias'],
            [['url' => 'https://a.example.com', 'alias' => 'admin'], 'alias'],
            [['url' => 'https://a.example.com', 'colour' => 'red'], 'colour'],
            [['url' => ['x']], 'url'],
            [['url' => 'https://a.example.com', 'is_active' => 'yes'], 'is_active'],
            [['url' => 'https://a.example.com', 'kind' => 'other'], 'kind'],
            [['url' => 'https://a.example.com', 'routing_rules' => [['value' => ['x']]]], 'routing_rules'],
            [[], 'url'],
        ] as $case) {
            $response = $this->api($ani, 'POST', '/links', $case[0]);
            $this->assertStatus(422, $response);
            $this->assertTrue(isset($this->body($response)['errors'][$case[1]]), $case[1] . ': ' . $response->body());
        }

        // Tenants cannot see each other's links.
        $budi = $this->account('budi@example.com');
        foreach (['GET', 'PATCH', 'DELETE'] as $method) {
            $this->assertStatus(404, $this->api($budi, $method, '/links/' . $link['id'], $method === 'PATCH' ? ['title' => 'x'] : null));
        }
        $this->assertSame(0, $this->body($this->api($budi, 'GET', '/links'))['meta']['total']);

        $this->assertStatus(204, $this->api($ani, 'DELETE', '/links/' . $link['id']));
        $this->assertStatus(404, $this->api($ani, 'GET', '/links/' . $link['id']));
    }

    public function testBodyMustBeJson(): void
    {
        $ani = $this->account('ani@example.com');
        $response = $this->browser()->post('/api/v1/links', ['url' => 'https://a.example.com'], ['authorization' => 'Bearer ' . $ani['token']], false);
        $this->assertStatus(415, $response);
        $broken = $this->browser();
        $response = $broken->json('POST', '/api/v1/links', null, ['authorization' => 'Bearer ' . $ani['token'], 'content-type' => 'application/json']);
        $this->assertStatus(422, $response);
        $this->assertStatus(404, $broken->json('GET', '/api/v1/nothing', null));
        $this->assertStatus(405, $broken->json('PUT', '/api/v1/links', null));
    }

    public function testScopesAndPlansLimitWrites(): void
    {
        $reader = $this->account('ani@example.com', 'premium', ['read']);
        $response = $this->api($reader, 'POST', '/links', ['url' => 'https://a.example.com']);
        $this->assertStatus(403, $response);
        $this->assertSame('insufficient_scope', $this->body($response)['code']);
        $this->assertStatus(403, $this->api($reader, 'GET', '/analytics'));

        $starter = $this->account('budi@example.com', 'starter');
        $this->assertStatus(200, $this->api($starter, 'GET', '/links'));
        $this->assertSame('plan_read_only', $this->body($this->api($starter, 'POST', '/links', ['url' => 'https://a.example.com']))['code']);

        $unverified = $this->account('cici@example.com');
        $this->app->db()->run('UPDATE users SET email_verified_at = NULL WHERE id = ?', [$unverified['user_id']]);
        $this->assertSame('email_unverified', $this->body($this->api($unverified, 'POST', '/links', ['url' => 'https://a.example.com']))['code']);
    }

    public function testBioPagesAndBlocks(): void
    {
        $ani = $this->account('ani@example.com');
        $created = $this->api($ani, 'POST', '/bio-pages', ['slug' => 'tokoani', 'display_name' => 'Toko Ani']);
        $this->assertStatus(201, $created);
        $pageId = $this->body($created)['data']['id'];
        $base = '/bio-pages/' . $pageId;

        $first = $this->body($this->api($ani, 'POST', $base . '/blocks', ['type' => 'link', 'title' => 'Katalog', 'url' => 'https://a.example.com']))['data'];
        $second = $this->body($this->api($ani, 'POST', $base . '/blocks', ['type' => 'product', 'title' => 'Sepatu', 'url' => 'https://tokopedia.com/a', 'price' => '150.000']))['data'];
        $social = $this->body($this->api($ani, 'POST', $base . '/blocks', ['type' => 'social', 'items' => [['platform' => 'instagram', 'url' => '@tokoani']]]))['data'];
        $this->assertSame(150000.0, (float) $second['price']);
        $this->assertSame('tokopedia', $second['marketplace']);
        $this->assertSame('https://instagram.com/tokoani', $social['items'][0]['url']);

        $changed = $this->body($this->api($ani, 'PATCH', $base . '/blocks/' . $first['id'], ['title' => 'Katalog baru']))['data'];
        $this->assertSame('Katalog baru', $changed['title']);
        $this->assertSame('https://a.example.com', $changed['url']);

        $order = [$social['id'], $second['id'], $first['id']];
        $page = $this->body($this->api($ani, 'POST', $base . '/blocks/reorder', ['block_ids' => $order]))['data'];
        $this->assertSame($order, array_column($page['blocks'], 'id'));
        $this->assertStatus(422, $this->api($ani, 'POST', $base . '/blocks/reorder', ['block_ids' => [$first['id']]]));
        $this->assertStatus(422, $this->api($ani, 'POST', $base . '/blocks/reorder', ['block_ids' => ['1']]));

        $this->assertContains('Katalog baru', $this->browser()->get('/tokoani')->body());
        $renamed = $this->body($this->api($ani, 'PATCH', $base, ['bio' => 'Halo', 'theme' => 'dark']))['data'];
        $this->assertSame('Toko Ani', $renamed['display_name']);
        $this->assertSame('dark', $renamed['theme']);

        $budi = $this->account('budi@example.com');
        $this->assertStatus(404, $this->api($budi, 'GET', $base));
        $this->assertStatus(404, $this->api($budi, 'DELETE', $base . '/blocks/' . $first['id']));
        $this->assertSame(0, $this->body($this->api($budi, 'GET', '/bio-pages'))['meta']['total']);

        $this->assertStatus(204, $this->api($ani, 'DELETE', $base . '/blocks/' . $first['id']));
        $this->assertStatus(204, $this->api($ani, 'DELETE', $base));
        $this->assertStatus(404, $this->browser()->get('/tokoani'));
    }

    public function testAnalytics(): void
    {
        $ani = $this->account('ani@example.com');
        $link = $this->body($this->api($ani, 'POST', '/links', ['url' => 'https://a.example.com', 'alias' => 'promo']))['data'];
        $this->browser()->get('/promo');

        $summary = $this->body($this->api($ani, 'GET', '/analytics?days=7'))['data'];
        $this->assertSame(1, $summary['totals']['clicks']);
        $this->assertSame(7, count($summary['daily']));
        $this->assertSame(1, $this->body($this->api($ani, 'GET', '/links/' . $link['id'] . '/analytics'))['data']['totals']['clicks']);

        $budi = $this->account('budi@example.com');
        $this->assertStatus(404, $this->api($budi, 'GET', '/links/' . $link['id'] . '/analytics'));
        $this->assertStatus(404, $this->api($budi, 'GET', '/analytics?link_id=' . $link['id']));
    }

    public function testKeysAreManagedFromTheDashboard(): void
    {
        $browser = $this->loggedIn('ani@example.com');
        $workspaceId = (int) $this->app->db()->value('SELECT current_workspace_id FROM users WHERE email = ?', ['ani@example.com']);
        $form = ['name' => 'Toko', 'scopes' => ['read', 'links:write'], 'expires_in' => '30'];

        $docs = $browser->get('/dashboard/api/docs');
        $this->assertStatus(200, $docs);
        $this->assertSame('text/plain; charset=UTF-8', $docs->getHeader('Content-Type'));
        $this->assertContains('# Bioz REST API v1', $docs->body());

        $browser->post('/dashboard/api/keys', $form);
        $this->assertTrue(isset($browser->flash('_errors')['name']), 'free plan has no API');

        $this->setPlan($workspaceId, 'starter');
        $this->app->get(PlanService::class)->forget();
        $browser->post('/dashboard/api/keys', $form);
        $this->assertTrue(isset($browser->flash('_errors')['scopes']), 'starter is read only');

        $response = $browser->post('/dashboard/api/keys', ['scopes' => ['read']] + $form);
        $this->assertStatus(200, $response);
        $this->assertSame(1, preg_match('/bioz_[a-f0-9]{48}/', $response->body(), $match));
        $this->assertTrue(strpos($browser->get('/dashboard/api')->body(), $match[0]) === false, 'token is shown once');
        $this->assertStatus(200, $this->api(['token' => $match[0]], 'GET', '/links'));

        // Starter allows two keys.
        $browser->post('/dashboard/api/keys', ['scopes' => ['read']] + $form);
        $browser->post('/dashboard/api/keys', ['scopes' => ['read']] + $form);
        $this->assertTrue(isset($browser->flash('_errors')['quota']));

        $id = (int) $this->app->db()->value('SELECT MIN(id) FROM api_keys');
        $other = $this->loggedIn('budi@example.com');
        $this->assertStatus(404, $other->post('/dashboard/api/keys/' . $id . '/revoke'));
        $browser->post('/dashboard/api/keys/' . $id . '/revoke');
        $this->assertStatus(401, $this->api(['token' => $match[0]], 'GET', '/links'));
    }

    public function testWebhooksAreSignedAndDelivered(): void
    {
        $this->app = Harness::app(['billing' => ['gateway' => 'manual', 'manual_instructions' => 'BCA 123']]);
        $dns = new FakeDnsResolver();
        $dns->addresses['internal.example.com'] = ['10.0.0.5'];
        $http = new FakeHttpClient();
        $this->app->setResolver($dns);
        $this->app->setHttpClient($http);

        $browser = $this->loggedIn('ani@example.com');
        $workspaceId = (int) $this->app->db()->value('SELECT current_workspace_id FROM users WHERE email = ?', ['ani@example.com']);
        $this->setPlan($workspaceId, 'premium');
        $this->app->get(PlanService::class)->forget();

        foreach (['https://internal.example.com/x', 'http://127.0.0.1/x', 'ftp://example.com'] as $url) {
            $browser->post('/dashboard/api/webhooks', ['url' => $url, 'events' => ['link.created']]);
            $this->assertTrue(isset($browser->flash('_errors')['url']), $url);
        }
        $browser->post('/dashboard/api/webhooks', ['url' => 'https://hooks.example.com/bioz', 'events' => ['link.created']]);
        $endpoint = $this->app->db()->one('SELECT * FROM webhook_endpoints');
        $this->assertSame(0, count($http->requests));

        $browser->post('/dashboard/links', ['url' => 'https://a.example.com', 'kind' => 'standard', 'redirect_type' => '302', 'is_active' => '1']);
        $this->assertSame(1, count($http->requests));
        $request = $http->requests[0];
        $this->assertSame('https://hooks.example.com/bioz', $request['url']);
        $this->assertContains('"event":"link.created"', $request['body']);
        $signature = '';
        foreach ($request['headers'] as $header) {
            if (strpos($header, 'X-Bioz-Signature: ') === 0) {
                $signature = substr($header, 18);
            }
        }
        $this->assertSame(1, preg_match('/^t=(\d+),v1=([a-f0-9]{64})$/', $signature, $parts));
        $this->assertSame($parts[2], hash_hmac('sha256', $parts[1] . '.' . $request['body'], $endpoint['secret']));
        $this->assertSame(WebhookService::sign($endpoint['secret'], (int) $parts[1], $request['body']), $signature);
        $this->assertContains($endpoint['url'], $browser->get('/dashboard/api')->body());

        // A failed test ping is reported and not retried.
        $http->queue(500);
        $browser->post('/dashboard/api/webhooks/' . $endpoint['id'] . '/test');
        $this->assertContains('500', (string) $browser->flash('warning'));
        $this->assertSame('failed', $this->app->db()->value("SELECT status FROM webhook_deliveries WHERE event = 'ping'"));

        // Payments notify subscribers too.
        $this->app->db()->run("UPDATE webhook_endpoints SET events = 'invoice.paid,subscription.updated'");
        $this->app->db()->run("UPDATE subscriptions SET current_period_end = ? WHERE workspace_id = ?", [now_utc(86400), $workspaceId]);
        $this->app->get(PlanService::class)->forget();
        $billing = $this->app->get(BillingService::class);
        $checkout = $billing->checkout(
            $this->app->get(Workspace::class)->find($workspaceId),
            $this->app->db()->one('SELECT * FROM users WHERE email = ?', ['ani@example.com']),
            'premium',
            'monthly'
        );
        $http->requests = [];
        $billing->markPaid((int) $checkout['id']);
        $this->app->runDeferred();
        $events = array_map(static function ($sent) {
            return json_decode((string) $sent['body'], true)['event'] ?? '';
        }, $http->requests);
        $this->assertSame(['invoice.paid', 'subscription.updated'], $events);

        $other = $this->loggedIn('budi@example.com');
        foreach (['test', 'toggle', 'delete'] as $action) {
            $this->assertStatus(404, $other->post('/dashboard/api/webhooks/' . $endpoint['id'] . '/' . $action));
        }
        $browser->post('/dashboard/api/webhooks/' . $endpoint['id'] . '/delete');
        $this->assertSame(0, (int) $this->app->db()->value('SELECT COUNT(*) FROM webhook_deliveries'));
    }
}
