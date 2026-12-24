<?php

declare(strict_types=1);

namespace Bioz\Tests;

use Bioz\Core\ValidationException;
use Bioz\Models\Link;
use Bioz\Services\LinkService;
use Bioz\Tests\Fakes\FakeDnsResolver;
use Bioz\Tests\Fakes\FakeHttpClient;

final class LinkTest extends TestCase
{
    const PHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1';

    private function workspace(string $email): array
    {
        return $this->app->db()->one(
            'SELECT w.*, m.role FROM users u INNER JOIN workspaces w ON w.id = u.current_workspace_id
             INNER JOIN workspace_members m ON m.workspace_id = w.id AND m.user_id = u.id WHERE u.email = ?',
            [$email]
        );
    }

    private function makeLink(string $email, array $input, string $plan = ''): array
    {
        $workspace = $this->workspace($email);
        if ($plan !== '') {
            $this->setPlan((int) $workspace['id'], $plan);
            $this->app->get(\Bioz\Services\PlanService::class)->forget();
        }
        $link = $this->app->get(LinkService::class)->create($workspace, (int) $workspace['owner_id'], $input);
        $this->app->runDeferred();
        return $link;
    }

    private function fails(callable $callback, string $field): ValidationException
    {
        try {
            $callback();
        } catch (ValidationException $exception) {
            $this->assertTrue(isset($exception->errors()[$field]), 'expected error on "' . $field . '", got ' . implode(',', array_keys($exception->errors())));
            return $exception;
        }
        throw new AssertionFailed('expected a validation error on "' . $field . '"');
    }

    public function testFreeUserCreatesLinkThroughTheFormAndVisitorIsRedirected(): void
    {
        $owner = $this->loggedIn('ani@example.com');
        $this->assertStatus(200, $owner->get('/dashboard/links/new'));
        $this->assertStatus(303, $owner->post('/dashboard/links', ['url' => 'shopee.co.id/produk?x=1', 'kind' => 'standard', 'redirect_type' => '302', 'is_active' => '1']));
        $link = $this->app->db()->one('SELECT * FROM links');
        $this->assertSame('https://shopee.co.id/produk?x=1', $link['destination_url']);
        $this->assertTrue(preg_match('/^[A-Za-z0-9]{6}$/', $link['slug']) === 1, 'Base62 slug, got ' . $link['slug']);
        $this->assertContains($link['slug'], $owner->get('/dashboard/links')->body());
        $this->assertContains($link['slug'], $owner->get('/dashboard/links/' . $link['id'])->body());
        $this->assertStatus(200, $owner->get('/dashboard/links/' . $link['id'] . '/edit'));

        $visitor = $this->browser();
        $visitor->ip = '198.51.100.7';
        $response = $visitor->get('/' . $link['slug'], ['user-agent' => self::PHONE, 'referer' => 'https://www.instagram.com/x']);
        $this->assertStatus(302, $response);
        $this->assertSame('https://shopee.co.id/produk?x=1', $response->getHeader('Location'));
        $this->assertSame('no-store', $response->getHeader('Cache-Control'));
        $this->assertSame([], $visitor->store, 'redirects must not create a session');

        $visitor->get('/' . $link['slug'], ['user-agent' => self::PHONE]);
        $visitor->get('/' . $link['slug'], ['user-agent' => 'Twitterbot/1.0']);
        $events = $this->app->db()->all('SELECT * FROM click_events ORDER BY id');
        $this->assertSame(2, count($events), 'bots are not counted');
        $this->assertSame('mobile', $events[0]['device']);
        $this->assertSame('iOS', $events[0]['os']);
        $this->assertSame('instagram.com', $events[0]['referrer_host']);
        $this->assertSame(1, (int) $events[0]['is_unique']);
        $this->assertSame(0, (int) $events[1]['is_unique']);
        $this->assertTrue(strpos((string) json_encode($events), '198.51.100.7') === false, 'no IP address is stored');
        $this->assertSame(2, (int) $this->app->db()->value('SELECT click_count FROM links WHERE id = ?', [$link['id']]));
    }

    public function testCustomAliasRules(): void
    {
        $this->createUser('budi@example.com');
        $this->fails(function () {
            $this->makeLink('budi@example.com', ['url' => 'https://example.com', 'alias' => 'promo']);
        }, 'alias');

        $link = $this->makeLink('budi@example.com', ['url' => 'https://example.com/a', 'alias' => 'Promo-Akhir'], 'starter');
        $this->assertSame('promo-akhir', $link['slug']);
        $this->assertStatus(302, $this->browser()->get('/PROMO-Akhir'));

        foreach (['admin', 'dashboard', 'report', 'ab', 'a b', '-abc', 'promo-akhir', 'PROMO-AKHIR'] as $alias) {
            $this->fails(function () use ($alias) {
                $this->makeLink('budi@example.com', ['url' => 'https://example.com', 'alias' => $alias]);
            }, 'alias');
        }

        // Generated slugs are case sensitive.
        $random = $this->makeLink('budi@example.com', ['url' => 'https://example.com/r']);
        $flipped = strtolower($random['slug']) === $random['slug'] ? strtoupper($random['slug']) : strtolower($random['slug']);
        if ($flipped !== $random['slug']) {
            $this->assertStatus(404, $this->browser()->get('/' . $flipped));
        }
        $this->assertStatus(404, $this->browser()->get('/tidak-ada'));
    }

    public function testDangerousAndBlockedDestinationsAreRejected(): void
    {
        $this->createUser('cici@example.com');
        $this->app->db()->insert('blocked_domains', ['domain' => 'jahat.example.com', 'created_at' => now_utc()]);
        $urls = ['', 'javascript:alert(1)', 'JavaScript://x.com/%0aalert(1)', 'data:text/html,hi', 'file:///etc/passwd', 'ftp://example.com',
            'http://127.0.0.1/', 'http://10.0.0.5/x', 'http://[::1]/', 'http://localhost/', 'https://user:pw@example.com',
            'https://example.com/a b', 'http://169.254.169.254/latest', 'https://sub.jahat.example.com/x'];
        foreach ($urls as $url) {
            $this->fails(function () use ($url) {
                $this->makeLink('cici@example.com', ['url' => $url]);
            }, 'url');
        }
        $this->assertSame(0, (int) $this->app->db()->value('SELECT COUNT(*) FROM links'));
    }

    public function testQuotaIsEnforcedAndFreedByDeleting(): void
    {
        $this->createUser('dedi@example.com');
        for ($i = 0; $i < 25; $i++) {
            $last = $this->makeLink('dedi@example.com', ['url' => 'https://example.com/' . $i]);
        }
        $error = $this->fails(function () {
            $this->makeLink('dedi@example.com', ['url' => 'https://example.com/26']);
        }, 'quota');
        $this->assertSame('quota_exceeded', $error->errorCode());
        $this->app->get(LinkService::class)->delete($last);
        $this->makeLink('dedi@example.com', ['url' => 'https://example.com/27']);
        $this->assertSame(25, (int) $this->app->db()->value('SELECT COUNT(*) FROM links WHERE deleted_at IS NULL'));
    }

    public function testPasswordProtectedLink(): void
    {
        $this->createUser('eka@example.com');
        $link = $this->makeLink('eka@example.com', ['url' => 'https://example.com/rahasia', 'password' => 'buka123'], 'starter');
        $this->assertTrue(password_verify('buka123', $link['password_hash']));

        $visitor = $this->browser();
        $page = $visitor->get('/' . $link['slug']);
        $this->assertStatus(200, $page);
        $this->assertContains('name="password"', $page->body());
        $this->assertStatus(422, $visitor->post('/' . $link['slug'], ['password' => 'salah'], [], false));
        $unlocked = $visitor->post('/' . $link['slug'], ['password' => 'buka123'], [], false);
        $this->assertStatus(303, $unlocked);
        $location = (string) $unlocked->getHeader('Location');
        $this->assertContains('/' . $link['slug'] . '?t=', $location);
        $this->assertRedirect('https://example.com/rahasia', $visitor->get($location));

        $tampered = $visitor->get(substr($location, 0, -1) . (substr($location, -1) === 'a' ? 'b' : 'a'));
        $this->assertStatus(200, $tampered);
        $this->assertContains('name="password"', $tampered->body());
        $this->assertSame(1, (int) $this->app->db()->value("SELECT COUNT(*) FROM click_events WHERE event_type = 'click'"));
    }

    public function testExpiryDisablingAndSuspension(): void
    {
        $this->createUser('fafa@example.com');
        $this->fails(function () {
            $this->makeLink('fafa@example.com', ['url' => 'https://example.com', 'expires_at' => '2020-01-01T10:00']);
        }, 'expires_at');

        $link = $this->makeLink('fafa@example.com', ['url' => 'https://example.com/x', 'expires_at' => format_datetime(now_utc(3600), 'Y-m-d\TH:i')]);
        $this->assertStatus(302, $this->browser()->get('/' . $link['slug']));
        $links = $this->app->get(Link::class);
        $links->updateById((int) $link['id'], ['expires_at' => now_utc(-60)]);
        $this->assertStatus(410, $this->browser()->get('/' . $link['slug']));
        $links->updateById((int) $link['id'], ['expired_url' => 'https://example.com/habis']);
        $this->assertRedirect('https://example.com/habis', $this->browser()->get('/' . $link['slug']));

        $links->updateById((int) $link['id'], ['expires_at' => null, 'is_active' => 0]);
        $this->assertStatus(404, $this->browser()->get('/' . $link['slug']));
        $links->updateById((int) $link['id'], ['is_active' => 1, 'suspended_at' => now_utc()]);
        $this->assertStatus(410, $this->browser()->get('/' . $link['slug']));
        $links->updateById((int) $link['id'], ['suspended_at' => null]);
        $this->app->db()->update('workspaces', ['status' => 'suspended'], '1 = 1');
        $this->assertStatus(410, $this->browser()->get('/' . $link['slug']));
    }

    public function testReleasedSlugCanOnlyBeReclaimedByTheSameWorkspace(): void
    {
        $this->createUser('gita@example.com');
        $this->createUser('hana@example.com');
        $link = $this->makeLink('gita@example.com', ['url' => 'https://example.com/1', 'alias' => 'toko-gita'], 'starter');
        $this->app->get(LinkService::class)->delete($link);
        $this->assertStatus(404, $this->browser()->get('/toko-gita'));
        $this->fails(function () {
            $this->makeLink('hana@example.com', ['url' => 'https://example.com/2', 'alias' => 'toko-gita'], 'starter');
        }, 'alias');
        $this->makeLink('gita@example.com', ['url' => 'https://example.com/3', 'alias' => 'toko-gita']);
        $this->assertRedirect('https://example.com/3', $this->browser()->get('/toko-gita'));
    }

    public function testOtherWorkspacesCannotSeeOrChangeALinkAndViewersCannotEdit(): void
    {
        $this->createUser('ika@example.com');
        $link = $this->makeLink('ika@example.com', ['url' => 'https://example.com/punya-ika']);
        $intruder = $this->loggedIn('joko@example.com');
        $this->assertStatus(404, $intruder->get('/dashboard/links/' . $link['id']));
        $this->assertStatus(404, $intruder->get('/dashboard/links/' . $link['id'] . '/edit'));
        $this->assertStatus(404, $intruder->post('/dashboard/links/' . $link['id'], ['url' => 'https://example.com/diambil']));
        $this->assertStatus(404, $intruder->post('/dashboard/links/' . $link['id'] . '/toggle'));
        $this->assertStatus(404, $intruder->post('/dashboard/links/' . $link['id'] . '/delete'));
        $this->assertSame('https://example.com/punya-ika', $this->app->db()->value('SELECT destination_url FROM links WHERE id = ? AND deleted_at IS NULL', [$link['id']]));

        $ika = $this->workspace('ika@example.com');
        $joko = $this->app->db()->one('SELECT * FROM users WHERE email = ?', ['joko@example.com']);
        $this->setPlan((int) $ika['id'], 'premium');
        $this->app->get(\Bioz\Models\Workspace::class)->addMember((int) $ika['id'], (int) $joko['id'], 'viewer');
        $this->assertStatus(303, $intruder->post('/dashboard/workspace/switch', ['workspace_id' => $ika['id']]));
        $this->assertContains('punya-ika', $intruder->get('/dashboard/links/' . $link['id'])->body());
        $this->assertStatus(403, $intruder->post('/dashboard/links', ['url' => 'https://example.com/x']));
        $this->assertStatus(403, $intruder->post('/dashboard/links/' . $link['id'] . '/delete'));
    }

    public function testRoutingUtmAndSubId(): void
    {
        $this->app = Harness::app(['security' => ['trusted_proxies' => ['203.0.113.10']]]);
        $this->createUser('kiki@example.com');
        $link = $this->makeLink('kiki@example.com', [
            'url' => 'https://example.com/p?utm_source=asli', 'kind' => 'affiliate', 'utm_source' => 'bioz', 'utm_campaign' => 'des',
            'sub_id_param' => 'sub_id', 'alias' => 'rute',
            'routing_rules' => [
                ['type' => 'country', 'value' => 'sg', 'url' => 'https://example.com/sg'],
                ['type' => 'device', 'value' => 'mobile', 'url' => 'https://example.com/hp'],
                ['type' => 'country', 'value' => '', 'url' => ''],
            ],
        ], 'premium');
        $desktop = ['user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0'];
        $this->assertRedirect(
            'https://example.com/p?utm_source=asli&utm_campaign=des&sub_id=rute',
            $this->browser()->get('/rute', $desktop)
        );
        $this->assertRedirect('https://example.com/sg?utm_source=bioz&utm_campaign=des&sub_id=rute', $this->browser()->get('/rute', $desktop + ['cf-ipcountry' => 'SG']));
        $this->assertRedirect('https://example.com/hp?utm_source=bioz&utm_campaign=des&sub_id=rute', $this->browser()->get('/rute', ['user-agent' => self::PHONE]));
        $this->assertSame('SG', $this->app->db()->value('SELECT country FROM click_events WHERE country IS NOT NULL'));

        // Features of higher plans cannot be set on a lower one.
        $this->setPlan((int) $link['workspace_id'], 'free');
        $this->app->get(\Bioz\Services\PlanService::class)->forget();
        $this->app->get(LinkService::class)->update($this->workspace('kiki@example.com'), $link, ['title' => 'tetap boleh']);
        $this->fails(function () use ($link) {
            $this->app->get(LinkService::class)->update($this->workspace('kiki@example.com'), $link, ['routing_rules' => [['type' => 'os', 'value' => 'ios', 'url' => 'https://example.com/ios']]]);
        }, 'routing_rules');
    }

    public function testInterstitialShowsDisclosureBeforeRedirecting(): void
    {
        $this->createUser('lala@example.com');
        $link = $this->makeLink('lala@example.com', [
            'url' => 'https://www.tokopedia.com/toko/barang', 'kind' => 'affiliate', 'product_name' => 'Sepatu <Lari>',
            'product_price' => 'Rp 150.000', 'show_interstitial' => '1',
        ]);
        $this->assertSame('tokopedia', $link['marketplace']);
        $this->assertSame('150000.00', $link['product_price']);
        $page = $this->browser()->get('/' . $link['slug']);
        $this->assertStatus(200, $page);
        $this->assertContains('Sepatu &lt;Lari&gt;', $page->body());
        $this->assertContains('Rp150.000', $page->body());
        $this->assertContains('link afiliasi', $page->body());
        $this->assertContains('/' . $link['slug'] . '?go=1', $page->body());
        $this->assertSame(0, (int) $this->app->db()->value("SELECT COUNT(*) FROM click_events WHERE event_type = 'click'"));
        $this->assertStatus(302, $this->browser()->get('/' . $link['slug'] . '?go=1'));
        $this->assertSame(1, (int) $this->app->db()->value("SELECT COUNT(*) FROM click_events WHERE event_type = 'click'"));
    }

    public function testWebhooksAreSignedAndSentToPublicAddressesOnly(): void
    {
        $http = new FakeHttpClient();
        $dns = new FakeDnsResolver();
        $this->app->setHttpClient($http);
        $this->app->setResolver($dns);
        $this->createUser('mimi@example.com');
        $workspace = $this->workspace('mimi@example.com');
        $this->setPlan((int) $workspace['id'], 'premium');
        $endpoint = ['workspace_id' => $workspace['id'], 'url' => 'https://hook.example.com/in', 'secret' => 'whsec_test', 'events' => 'link.created,link.deleted',
            'created_at' => now_utc(), 'updated_at' => now_utc()];
        $this->app->db()->insert('webhook_endpoints', $endpoint);

        $this->makeLink('mimi@example.com', ['url' => 'https://example.com/w']);
        $this->assertSame(1, count($http->requests));
        $request = $http->requests[0];
        $signature = '';
        foreach ($request['headers'] as $header) {
            if (strpos($header, 'X-Bioz-Signature: ') === 0) {
                $signature = substr($header, 18);
            }
        }
        $this->assertTrue(preg_match('/^t=(\d+),v1=([a-f0-9]{64})$/', $signature, $parts) === 1);
        $this->assertSame(hash_hmac('sha256', $parts[1] . '.' . $request['body'], 'whsec_test'), $parts[2]);
        $this->assertContains('"event":"link.created"', $request['body']);
        $this->assertSame(['hook.example.com:443:93.184.215.14'], $request['options']['resolve']);
        $this->assertSame('delivered', $this->app->db()->value('SELECT status FROM webhook_deliveries'));

        $dns->addresses['hook.example.com'] = ['10.0.0.8'];
        $this->makeLink('mimi@example.com', ['url' => 'https://example.com/w2']);
        $this->assertSame(1, count($http->requests), 'private addresses are never contacted');
        $this->assertSame(1, (int) $this->app->db()->value("SELECT COUNT(*) FROM webhook_deliveries WHERE status = 'pending' AND attempts = 1"));
    }
}
