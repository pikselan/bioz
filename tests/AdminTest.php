<?php

declare(strict_types=1);

namespace Bioz\Tests;

use Bioz\Services\PlanService;
use Bioz\Tests\Fakes\FakeDnsResolver;

final class AdminTest extends TestCase
{
    const PAGES = ['/admin', '/admin/users', '/admin/payments', '/admin/plans', '/admin/reports', '/admin/blocked-domains', '/admin/settings', '/admin/audit'];

    private function admin(): Browser
    {
        $browser = $this->browser();
        $browser->ip = '203.0.113.200';
        $this->createUser('boss@bioz.test', true, 'super_admin');
        $this->assertRedirect('/dashboard', $browser->post('/login', ['email' => 'boss@bioz.test', 'password' => self::PASSWORD]));
        return $browser;
    }

    private function column(string $sql, array $params = [])
    {
        return $this->app->db()->value($sql, $params);
    }

    private function userId(string $email): int
    {
        return (int) $this->column('SELECT id FROM users WHERE email = ?', [$email]);
    }

    private function workspaceId(string $email): int
    {
        return (int) $this->column('SELECT current_workspace_id FROM users WHERE email = ?', [$email]);
    }

    /** @return array the new link row */
    private function createLink(Browser $browser, string $url): array
    {
        $this->app->setResolver(new FakeDnsResolver());
        $this->assertStatus(303, $browser->post('/dashboard/links', ['url' => $url, 'kind' => 'standard', 'redirect_type' => '302', 'is_active' => '1']));
        $this->assertSame(null, $browser->flash('_errors'), var_export($browser->flash('_errors'), true));
        return $this->app->db()->one('SELECT * FROM links ORDER BY id DESC LIMIT 1');
    }

    public function testPanelIsHiddenFromEveryoneElse(): void
    {
        $this->assertRedirect('/login', $this->browser()->get('/admin'));
        $user = $this->loggedIn('ani@example.com');
        foreach (self::PAGES as $path) {
            $this->assertStatus(404, $user->get($path));
        }
        $this->assertStatus(404, $user->post('/admin/users/1/status', ['status' => 'suspended']));
        $this->assertTrue(strpos($user->get('/dashboard')->body(), 'href="/admin"') === false, 'no admin menu');

        $admin = $this->admin();
        foreach (self::PAGES as $path) {
            $response = $admin->get($path);
            $this->assertStatus(200, $response);
        }
        $this->assertContains('href="/admin"', $admin->get('/dashboard')->body());
        $this->assertContains('ani@example.com', $admin->get('/admin/users?q=ani')->body());
    }

    public function testSuspendingAUserStopsLoginAndLinks(): void
    {
        $owner = $this->loggedIn('ani@example.com');
        $link = $this->createLink($owner, 'https://shopee.co.id/a');
        $admin = $this->admin();

        $this->assertStatus(303, $admin->post('/admin/users/' . $this->userId('ani@example.com') . '/status', ['status' => 'suspended']));
        $this->assertStatus(410, $this->browser()->get('/' . $link['slug']));
        $this->assertRedirect('/login', $owner->get('/dashboard'));
        $this->browser()->post('/login', ['email' => 'ani@example.com', 'password' => self::PASSWORD]);
        $this->assertSame('suspended', $this->column('SELECT status FROM users WHERE email = ?', ['ani@example.com']));

        $admin->post('/admin/users/' . $this->userId('ani@example.com') . '/status', ['status' => 'active']);
        $this->assertStatus(302, $this->browser()->get('/' . $link['slug']));

        $admin->post('/admin/users/' . $this->userId('boss@bioz.test') . '/status', ['status' => 'suspended']);
        $this->assertTrue(isset($admin->flash('_errors')['user']), 'super admins cannot be suspended');
    }

    public function testAdminAssignsPlansAndEditsPrices(): void
    {
        $this->createUser('ani@example.com');
        $workspaceId = $this->workspaceId('ani@example.com');
        $admin = $this->admin();
        $premium = (int) $this->column("SELECT id FROM plans WHERE code = 'premium'");

        $this->assertStatus(303, $admin->post('/admin/workspaces/' . $workspaceId . '/plan', ['plan_id' => $premium, 'months' => '3']));
        $plans = $this->app->get(PlanService::class);
        $plans->forget();
        $this->assertSame('premium', $plans->effectivePlan($workspaceId)['code']);
        $end = (string) $this->column('SELECT current_period_end FROM subscriptions WHERE workspace_id = ?', [$workspaceId]);
        $this->assertTrue($end > now_utc(85 * 86400) && $end < now_utc(95 * 86400), 'three months: ' . $end);
        $admin->post('/admin/workspaces/' . $workspaceId . '/plan', ['plan_id' => $premium, 'months' => '0']);
        $this->assertTrue(isset($admin->flash('_errors')['months']));

        $starter = $this->app->db()->one("SELECT * FROM plans WHERE code = 'starter'");
        try {
            $input = array_map('strval', array_filter($starter, static function ($value) { return $value !== null; }));
            $input['price_monthly'] = '30000';
            $this->assertRedirect('/admin/plans', $admin->post('/admin/plans/' . $starter['id'], $input));
            $this->assertSame(30000, (int) $this->column('SELECT price_monthly FROM plans WHERE id = ?', [$starter['id']]));
            $this->assertContains('Rp30.000', $this->browser()->get('/pricing')->body());

            $free = $this->app->db()->one("SELECT * FROM plans WHERE code = 'free'");
            $input = array_map('strval', array_filter($free, static function ($value) { return $value !== null; }));
            $input['price_monthly'] = '999';
            unset($input['is_active']);
            $admin->post('/admin/plans/' . $free['id'], $input);
            $this->assertSame(0, (int) $this->column("SELECT price_monthly FROM plans WHERE code = 'free'"));
            $this->assertSame(1, (int) $this->column("SELECT is_active FROM plans WHERE code = 'free'"));
        } finally {
            // Plans survive the per-test truncate, so restore the seed values.
            $this->app->db()->update('plans', ['price_monthly' => 25000], 'code = ?', ['starter']);
        }
    }

    public function testReportsAndModeration(): void
    {
        $owner = $this->loggedIn('ani@example.com');
        $link = $this->createLink($owner, 'https://shopee.co.id/a');
        $visitor = $this->browser();
        $form = $visitor->get('/report?url=' . rawurlencode('https://bioz.test/' . $link['slug']));
        $this->assertContains('value="https://bioz.test/' . $link['slug'] . '"', $form->body());

        $this->assertRedirect('/report', $visitor->post('/report', ['url' => 'bioz.test/' . $link['slug'], 'reason' => 'phishing', 'website' => 'spam']));
        $this->assertSame(0, (int) $this->column('SELECT COUNT(*) FROM abuse_reports'), 'honeypot');
        $this->assertRedirect('/report', $visitor->post('/report', ['url' => 'bioz.test/' . $link['slug'], 'reason' => 'phishing', 'details' => '<script>x</script>']));
        $report = $this->app->db()->one('SELECT * FROM abuse_reports');
        $this->assertSame((int) $link['id'], (int) $report['link_id']);
        $this->assertTrue(strpos($report['reporter_hash'], '203.0.113') === false, 'hashed IP');
        $visitor->post('/report', ['url' => 'https://elsewhere.example/' . $link['slug'], 'reason' => 'spam']);
        $this->assertSame(null, $this->column('SELECT link_id FROM abuse_reports ORDER BY id DESC LIMIT 1'), 'foreign URL is not matched');

        $admin = $this->admin();
        $page = $admin->get('/admin/reports')->body();
        $this->assertContains('bioz.test/' . $link['slug'], $page);
        $this->assertTrue(strpos($page, '<script>x</script>') === false, 'details are escaped');

        $admin->post('/admin/moderate', ['type' => 'link', 'id' => (string) $link['id'], 'action' => 'suspend']);
        $this->assertStatus(410, $this->browser()->get('/' . $link['slug']));
        $admin->post('/admin/moderate', ['target' => '/' . $link['slug'], 'action' => 'restore']);
        $this->assertStatus(302, $this->browser()->get('/' . $link['slug']));

        $this->assertStatus(303, $admin->post('/admin/reports/' . $report['id'], ['status' => 'resolved', 'note' => 'ok']));
        $this->assertSame('resolved', $this->column('SELECT status FROM abuse_reports WHERE id = ?', [$report['id']]));
    }

    public function testBlockedDomainsStopNewAndExistingLinks(): void
    {
        $owner = $this->loggedIn('ani@example.com');
        $link = $this->createLink($owner, 'https://promo.jahat.example/x');
        $admin = $this->admin();

        $this->assertStatus(303, $admin->post('/admin/blocked-domains', ['domain' => 'https://www.jahat.example/', 'reason' => 'phishing']));
        $this->assertSame('jahat.example', $this->column('SELECT domain FROM blocked_domains'));
        $this->assertStatus(410, $this->browser()->get('/' . $link['slug']));
        $owner->post('/dashboard/links', ['url' => 'https://jahat.example/y', 'kind' => 'standard', 'redirect_type' => '302', 'is_active' => '1']);
        $this->assertTrue(isset($owner->flash('_errors')['url']), 'new link refused');
        $admin->post('/admin/blocked-domains', ['domain' => 'bioz.test']);
        $this->assertTrue(isset($admin->flash('_errors')['domain']), 'own domain');

        $admin->post('/admin/blocked-domains/' . $this->column('SELECT id FROM blocked_domains') . '/delete');
        $this->assertStatus(302, $this->browser()->get('/' . $link['slug']));
    }

    public function testSettingsAreSavedAndAudited(): void
    {
        $admin = $this->admin();
        $this->assertRedirect('/admin/settings', $admin->post('/admin/settings', ['manual_instructions' => "Bank A\r\n123"]));
        $this->assertContains("Bank A\n123", $admin->get('/admin/settings')->body());
        $audit = $admin->get('/admin/audit?q=settings')->body();
        $this->assertContains('admin.settings_updated', $audit);
    }
}
