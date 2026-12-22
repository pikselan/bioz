<?php

declare(strict_types=1);

namespace Bioz\Tests;

use Bioz\Services\PlanService;
use Bioz\Tests\Fakes\FakeDnsResolver;

final class TeamTest extends TestCase
{
    const LINK = ['url' => 'https://example.com/a', 'kind' => 'standard', 'redirect_type' => '302', 'is_active' => '1'];

    private function workspaceId(string $email): int
    {
        return (int) $this->app->db()->value('SELECT current_workspace_id FROM users WHERE email = ?', [$email]);
    }

    private function plan(int $workspaceId, string $code): void
    {
        $this->setPlan($workspaceId, $code);
        $this->app->get(PlanService::class)->forget();
    }

    private function memberId(int $workspaceId, string $email): int
    {
        return (int) $this->app->db()->value(
            'SELECT m.id FROM workspace_members m INNER JOIN users u ON u.id = m.user_id WHERE m.workspace_id = ? AND u.email = ?',
            [$workspaceId, $email]
        );
    }

    public function testOwnerManagesMembersAndADowngradeMakesThemReadOnly(): void
    {
        $this->app->setResolver(new FakeDnsResolver());
        $owner = $this->loggedIn('ani@example.com');
        $member = $this->loggedIn('budi@example.com');
        $workspaceId = $this->workspaceId('ani@example.com');

        $this->assertContains('Upgrade', $owner->get('/dashboard/team')->body());
        $owner->post('/dashboard/team', ['email' => 'budi@example.com', 'role' => 'editor']);
        $this->assertTrue(isset($owner->flash('_errors')['quota']), 'Free has one seat');

        $this->plan($workspaceId, 'premium');
        $this->assertRedirect('/dashboard/team', $owner->post('/dashboard/team', ['email' => 'BUDI@example.com', 'role' => 'editor']));
        foreach (['budi@example.com', 'nobody@example.com'] as $email) {
            $owner->post('/dashboard/team', ['email' => $email, 'role' => 'editor']);
            $this->assertTrue(isset($owner->flash('_errors')['email']), $email);
        }
        $owner->post('/dashboard/team', ['email' => 'budi@example.com', 'role' => 'owner']);
        $this->assertTrue(isset($owner->flash('_errors')['role']), 'owner cannot be granted');

        $this->assertStatus(303, $member->post('/dashboard/workspace/switch', ['workspace_id' => (string) $workspaceId]));
        $this->assertStatus(303, $member->post('/dashboard/links', self::LINK));
        $this->assertSame($workspaceId, (int) $this->app->db()->value('SELECT workspace_id FROM links'));
        foreach (['/dashboard/team', '/dashboard/billing', '/dashboard/domains'] as $path) {
            $this->assertStatus(403, $member->get($path));
        }

        $this->plan($workspaceId, 'starter'); // one seat only
        $this->assertStatus(200, $member->get('/dashboard/links'));
        $this->assertStatus(403, $member->post('/dashboard/links', self::LINK));
        $this->plan($workspaceId, 'premium');

        $id = $this->memberId($workspaceId, 'budi@example.com');
        $this->assertRedirect('/dashboard/team', $owner->post('/dashboard/team/' . $id, ['role' => 'viewer']));
        $this->assertStatus(403, $member->post('/dashboard/links', self::LINK));
        $this->assertStatus(404, $owner->post('/dashboard/team/' . $this->memberId($workspaceId, 'ani@example.com') . '/delete'));
        $other = $this->loggedIn('cici@example.com');
        $this->plan($this->workspaceId('cici@example.com'), 'premium');
        $this->assertStatus(404, $other->post('/dashboard/team/' . $id . '/delete'));

        $this->assertRedirect('/dashboard/team', $owner->post('/dashboard/team/' . $id . '/delete'));
        $this->assertSame(0, $this->memberId($workspaceId, 'budi@example.com'));
        $this->assertContains('Budi', $member->get('/dashboard')->body()); // back in his own workspace
        $this->assertStatus(303, $member->post('/dashboard/links', self::LINK));
    }

    public function testMembersCanLeaveButTheOwnerCannot(): void
    {
        $owner = $this->loggedIn('ani@example.com');
        $member = $this->loggedIn('budi@example.com');
        $workspaceId = $this->workspaceId('ani@example.com');
        $this->plan($workspaceId, 'premium');
        $owner->post('/dashboard/team', ['email' => 'budi@example.com', 'role' => 'admin']);
        $member->post('/dashboard/workspace/switch', ['workspace_id' => (string) $workspaceId]);
        $this->assertContains('Keluar dari workspace', $member->get('/dashboard/settings')->body());
        $this->assertRedirect('/dashboard', $member->post('/dashboard/team/leave'));
        $this->assertSame(0, $this->memberId($workspaceId, 'budi@example.com'));

        $owner->post('/dashboard/team/leave');
        $this->assertTrue(isset($owner->flash('_errors')['team']));
        $this->assertTrue($this->memberId($workspaceId, 'ani@example.com') > 0);
    }
}
