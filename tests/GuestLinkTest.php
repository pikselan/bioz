<?php

declare(strict_types=1);

namespace Bioz\Tests;

use Bioz\Models\Link;
use Bioz\Services\LinkService;

/** Homepage trial shortlinks: no account, one per device, 3-day expiry. */
final class GuestLinkTest extends TestCase
{
    private function guestLinks(): array
    {
        return $this->app->db()->all('SELECT * FROM links WHERE is_guest_trial = 1 ORDER BY id');
    }

    public function testGuestCreatesOneTrialLinkFromTheBannerAndVisitorsAreRedirected(): void
    {
        $browser = $this->browser();
        $home = $browser->get('/');
        $this->assertStatus(200, $home);
        $this->assertContains('Coba shortlink tanpa daftar', $home->body());
        $this->assertContains('action="/coba-shortlink"', $home->body());
        $this->assertContains('name="url"', $home->body());
        $this->assertContains('bioz_guest_device=', (string) $home->getHeader('Set-Cookie'));
        $this->assertTrue(isset($browser->cookies['bioz_guest_device']), 'device cookie captured');

        $this->assertRedirect('/#coba-shortlink', $browser->post('/coba-shortlink', ['url' => 'example.com/halo?x=1']));

        $links = $this->guestLinks();
        $this->assertSame(1, count($links));
        $link = $links[0];
        $this->assertTrue(preg_match('/^[a-z]{7}$/', $link['slug']) === 1, 'letters-only slug, got ' . $link['slug']);
        $this->assertSame('https://example.com/halo?x=1', $link['destination_url']);
        $this->assertSame(hash('sha256', $browser->cookies['bioz_guest_device']), $link['guest_device_hash']);
        $this->assertTrue((bool) $link['guest_ip_hash'] && strpos((string) json_encode($link), $browser->ip) === false, 'only hashes are stored');
        $remaining = strtotime($link['expires_at'] . ' UTC') - time();
        $this->assertTrue(abs($remaining - 3 * 86400) < 120, 'expires in 3 days, got ' . $remaining . 's');

        // Returning to the homepage shows the result instead of the form.
        $again = $browser->get('/');
        $this->assertContains('Shortlink tamu Anda sudah jadi', $again->body());
        $this->assertContains('bioz.test/' . $link['slug'], $again->body());
        $this->assertContains('Berlaku sampai', $again->body());
        $this->assertContains('data-share=', $again->body());

        // The link works, also typed in another letter case.
        $visitor = $this->browser();
        $this->assertRedirect('https://example.com/halo?x=1', $visitor->get('/' . $link['slug']));
        $this->assertRedirect('https://example.com/halo?x=1', $visitor->get('/' . strtoupper($link['slug'])));

        // Second attempt from the same device is refused.
        $this->assertRedirect('/#coba-shortlink', $browser->post('/coba-shortlink', ['url' => 'https://example.com/lagi']));
        $errors = $browser->flash('_errors');
        $this->assertTrue(isset($errors['url'][0]) && strpos($errors['url'][0], 'sudah punya 1 shortlink') !== false, 'guest limit message');
        $this->assertSame(1, count($this->guestLinks()));

        // A different device (different cookie and network) may create its own.
        $other = $this->browser();
        $other->ip = '198.51.100.9';
        $other->get('/');
        $this->assertRedirect('/#coba-shortlink', $other->post('/coba-shortlink', ['url' => 'https://example.com/punya-lain']));
        $this->assertSame(2, count($this->guestLinks()));

        // Same network with a fresh cookie still counts as the same household.
        $sibling = $this->browser();
        $sibling->cookies['bioz_guest_device'] = str_repeat('b', 48);
        $this->assertRedirect('/#coba-shortlink', $sibling->post('/coba-shortlink', ['url' => 'https://example.com/menyelinap']));
        $this->assertSame(2, count($this->guestLinks()));
    }

    public function testInvalidUrlIsRejectedAndADeviceMayRetryAfterExpiry(): void
    {
        $browser = $this->browser();
        $browser->get('/');
        $this->assertRedirect('/#coba-shortlink', $browser->post('/coba-shortlink', ['url' => 'javascript:alert(1)']));
        $errors = $browser->flash('_errors');
        $this->assertTrue(isset($errors['url'][0]), 'url error flashed');
        $this->assertSame(0, count($this->guestLinks()));

        $browser->post('/coba-shortlink', ['url' => 'https://example.com/pertama']);
        $first = $this->guestLinks()[0];
        $this->app->get(Link::class)->updateById((int) $first['id'], ['expires_at' => now_utc(-60)]);
        $this->assertStatus(410, $this->browser()->get('/' . $first['slug']));

        // After expiry the form is offered again and a new link can be made.
        $home = $browser->get('/');
        $this->assertContains('Coba shortlink tanpa daftar', $home->body());
        $this->assertTrue(strpos($home->body(), 'Shortlink tamu Anda sudah jadi') === false, 'expired link not shown');
        $this->assertRedirect('/#coba-shortlink', $browser->post('/coba-shortlink', ['url' => 'https://example.com/kedua']));
        $links = $this->guestLinks();
        $this->assertSame(2, count($links));
        $this->assertTrue($links[1]['slug'] !== $first['slug'], 'new slug issued');
        $this->assertRedirect('https://example.com/kedua', $this->browser()->get('/' . $links[1]['slug']));
    }

    public function testExpiredGuestLinksArePurged(): void
    {
        $browser = $this->browser();
        $browser->get('/');
        $browser->post('/coba-shortlink', ['url' => 'https://example.com/hapus']);
        $link = $this->guestLinks()[0];
        $this->app->get(Link::class)->updateById((int) $link['id'], ['expires_at' => now_utc(-3600)]);

        $this->assertSame(1, $this->app->get(LinkService::class)->purgeExpiredGuestTrials());
        $this->assertSame(0, count($this->guestLinks()));
        $this->assertSame(0, (int) $this->app->db()->value('SELECT COUNT(*) FROM slugs WHERE slug = ?', [$link['slug']]));
        $this->assertStatus(404, $this->browser()->get('/' . $link['slug']));
    }

    public function testLoggedInUsersAreSentToTheDashboardInstead(): void
    {
        $member = $this->loggedIn('member-tamu@example.com');
        $home = $member->get('/');
        $this->assertStatus(200, $home);
        $this->assertContains('Anda sudah masuk. Shortlink dari dashboard', $home->body());
        $this->assertTrue(strpos($home->body(), 'Coba shortlink tanpa daftar') === false, 'no guest form for members');

        $this->assertRedirect('/dashboard/links/new', $member->post('/coba-shortlink', ['url' => 'https://example.com/member']));
        $this->assertSame(0, count($this->guestLinks()));
    }
}
