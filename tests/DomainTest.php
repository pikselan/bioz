<?php

declare(strict_types=1);

namespace Bioz\Tests;

use Bioz\Services\PlanService;
use Bioz\Tests\Fakes\FakeDnsResolver;

final class DomainTest extends TestCase
{
    private function premium(string $email): void
    {
        $this->setPlan((int) $this->app->db()->value('SELECT current_workspace_id FROM users WHERE email = ?', [$email]), 'premium');
        $this->app->get(PlanService::class)->forget();
    }

    public function testDomainIsVerifiedByTxtRecordAndThenServes(): void
    {
        $dns = new FakeDnsResolver();
        $this->app->setResolver($dns);
        $owner = $this->loggedIn('ani@example.com');

        $this->assertContains('Premium', $owner->get('/dashboard/domains')->body());
        $owner->post('/dashboard/domains', ['domain' => 'link.tokoku.com']);
        $this->assertTrue(isset($owner->flash('_errors')['domain']), 'plan feature');

        $this->premium('ani@example.com');
        foreach (['bioz.test', 'x.bioz.test', 'not a domain', '10.0.0.1'] as $bad) {
            $owner->post('/dashboard/domains', ['domain' => $bad]);
            $this->assertTrue(isset($owner->flash('_errors')['domain']), $bad);
        }
        $this->assertRedirect('/dashboard/domains', $owner->post('/dashboard/domains', ['domain' => 'https://Link.TokoKu.com/path']));
        $domain = $this->app->db()->one('SELECT * FROM custom_domains');
        $this->assertSame('link.tokoku.com', $domain['domain']);
        $this->assertContains($domain['verification_token'], $owner->get('/dashboard/domains')->body());

        $owner->post('/dashboard/domains/' . $domain['id'] . '/verify');
        $this->assertSame(null, $this->app->db()->value('SELECT verified_at FROM custom_domains'), 'no TXT record yet');
        $dns->records['_bioz-verify.link.tokoku.com'] = [$domain['verification_token']];
        $owner->post('/dashboard/domains/' . $domain['id'] . '/verify');
        $this->assertTrue($this->app->db()->value('SELECT verified_at FROM custom_domains') !== null);

        $owner->post('/dashboard/links', ['url' => 'https://shopee.co.id/a', 'kind' => 'standard', 'redirect_type' => '302', 'is_active' => '1']);
        $slug = $this->app->db()->value('SELECT slug FROM links');
        $visitor = $this->browser();
        $visitor->host = 'link.tokoku.com';
        $this->assertStatus(302, $visitor->get('/' . $slug));

        $owner->post('/dashboard/bio', ['slug' => 'tokoani', 'display_name' => 'Toko Ani']);
        $pageId = (int) $this->app->db()->value('SELECT id FROM bio_pages');
        $this->assertRedirect('/dashboard/domains', $owner->post('/dashboard/domains/' . $domain['id'], ['bio_page_id' => (string) $pageId]));
        $this->assertContains('Toko Ani', $visitor->get('/')->body());

        $other = $this->loggedIn('budi@example.com');
        $this->premium('budi@example.com');
        $this->assertStatus(404, $other->post('/dashboard/domains/' . $domain['id'] . '/delete'));
        $other->post('/dashboard/domains', ['domain' => 'link.tokoku.com']);
        $this->assertTrue(isset($other->flash('_errors')['domain']), 'verified domain is taken');

        $this->assertRedirect('/dashboard/domains', $owner->post('/dashboard/domains/' . $domain['id'] . '/delete'));
        $this->assertSame(0, (int) $this->app->db()->value('SELECT COUNT(*) FROM custom_domains'));
    }

    public function testUnverifiedClaimDoesNotSquatADomain(): void
    {
        $first = $this->loggedIn('ani@example.com');
        $second = $this->loggedIn('budi@example.com');
        $this->premium('ani@example.com');
        $this->premium('budi@example.com');
        $first->post('/dashboard/domains', ['domain' => 'link.tokoku.com']);
        $this->assertRedirect('/dashboard/domains', $second->post('/dashboard/domains', ['domain' => 'link.tokoku.com']));
        $this->assertSame(null, $second->flash('_errors'));
        $rows = $this->app->db()->all('SELECT workspace_id FROM custom_domains');
        $this->assertSame(1, count($rows));
        $this->assertSame((int) $this->app->db()->value("SELECT current_workspace_id FROM users WHERE email = 'budi@example.com'"), (int) $rows[0]['workspace_id']);
    }
}
