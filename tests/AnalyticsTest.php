<?php

declare(strict_types=1);

namespace Bioz\Tests;

use Bioz\Core\Spreadsheet;
use Bioz\Services\PlanService;
use Bioz\Tests\Fakes\FakeDnsResolver;

final class AnalyticsTest extends TestCase
{
    public function testDashboardAndExportFollowThePlan(): void
    {
        $this->app->setResolver(new FakeDnsResolver());
        $owner = $this->loggedIn('ani@example.com');
        $workspaceId = (int) $this->app->db()->value('SELECT current_workspace_id FROM users');
        $owner->post('/dashboard/links', ['url' => 'https://shopee.co.id/a', 'kind' => 'standard', 'redirect_type' => '302', 'is_active' => '1']);
        $link = $this->app->db()->one('SELECT * FROM links');
        $this->browser()->get('/' . $link['slug'], ['referer' => 'https://www.instagram.com/x']);

        $page = $owner->get('/dashboard/analytics');
        $this->assertStatus(200, $page);
        $this->assertContains('/' . $link['slug'], $page->body());
        $this->assertTrue(strpos($page->body(), 'instagram.com') === false, 'referrers are a paid feature');
        $this->assertStatus(200, $owner->get('/dashboard'));
        $this->assertStatus(403, $owner->get('/dashboard/analytics/export?format=csv'));

        $this->setPlan($workspaceId, 'starter');
        $this->app->get(PlanService::class)->forget();
        $this->assertContains('instagram.com', $owner->get('/dashboard/analytics?days=90&link=' . $link['id'])->body());
        $csv = $owner->get('/dashboard/analytics/export?format=csv&days=30');
        $this->assertStatus(200, $csv);
        $this->assertContains('attachment; filename=', (string) $csv->getHeader('Content-Disposition'));
        $this->assertContains($link['slug'], $csv->body());
        $this->assertContains('instagram.com', $csv->body());
        if (Spreadsheet::supportsXlsx()) {
            $xlsx = $owner->get('/dashboard/analytics/export?format=xlsx');
            $this->assertStatus(200, $xlsx);
            $this->assertSame('PK', substr($xlsx->body(), 0, 2));
        }

        $other = $this->loggedIn('budi@example.com');
        $this->assertStatus(404, $other->get('/dashboard/analytics?link=' . $link['id']));
    }

    public function testCsvNeutralisesFormulas(): void
    {
        $csv = Spreadsheet::csv([['=HYPERLINK("x")', '+1', '-2', '@SUM', 'aman', 5]]);
        $this->assertContains("\"'=HYPERLINK", $csv);
        $this->assertContains("'+1", $csv);
        $this->assertContains("'-2", $csv);
        $this->assertContains("'@SUM", $csv);
        $this->assertContains('aman,5', $csv);
    }
}
