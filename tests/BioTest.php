<?php

declare(strict_types=1);

namespace Bioz\Tests;

use Bioz\Core\UploadedFile;

final class BioTest extends TestCase
{
    const PHONE = 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/120.0 Mobile Safari/537.36';

    private function workspaceId(string $email): int
    {
        return (int) $this->app->db()->value('SELECT current_workspace_id FROM users WHERE email = ?', [$email]);
    }

    private function createPage(Browser $browser, string $slug, string $name = 'Toko Ani'): int
    {
        $response = $browser->post('/dashboard/bio', ['slug' => $slug, 'display_name' => $name, 'bio' => 'Halo!']);
        $this->assertStatus(303, $response);
        $id = (int) $this->app->db()->value('SELECT id FROM bio_pages WHERE slug = ? AND deleted_at IS NULL', [$slug]);
        $this->assertRedirect('/dashboard/bio/' . $id, $response);
        return $id;
    }

    private function addBlock(Browser $browser, int $pageId, array $data): int
    {
        $response = $browser->post('/dashboard/bio/' . $pageId . '/blocks', $data + ['is_active' => '1']);
        $this->assertStatus(303, $response);
        $this->assertSame(null, $browser->flash('_errors'), 'block errors ' . var_export($browser->flash('_errors'), true));
        return (int) $this->app->db()->value('SELECT MAX(id) FROM bio_blocks WHERE page_id = ?', [$pageId]);
    }

    /** A visitor with a real browser user agent, so views and clicks are counted. */
    private function visitor(string $ip = '198.51.100.20'): Browser
    {
        $visitor = $this->browser();
        $visitor->ip = $ip;
        return $visitor;
    }

    private function headers(): array
    {
        return ['user-agent' => self::PHONE];
    }

    private function image(string $type, int $width, int $height, bool $transparent = false): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 200, 30, 90, $transparent ? 127 : 0));
        imagefilledrectangle($image, 0, 0, (int) ($width / 2), (int) ($height / 2), imagecolorallocate($image, 10, 120, 200));
        $path = tempnam(sys_get_temp_dir(), 'bioz-img');
        $type === 'png' ? imagepng($image, $path) : imagejpeg($image, $path, 90);
        imagedestroy($image);
        return new UploadedFile($path, 'foto.' . $type, UPLOAD_ERR_OK, -1, true);
    }

    public function testPageCreationClaimsTheSharedSlugAndRespectsThePlanQuota(): void
    {
        $owner = $this->loggedIn('ani@example.com');
        $this->assertStatus(200, $owner->get('/dashboard/bio'));
        $this->assertStatus(200, $owner->get('/dashboard/bio/new'));
        $this->createPage($owner, 'tokoani');

        foreach (['dashboard' => 'slug', 'tokoani' => 'slug', 'ab' => 'slug'] as $slug => $field) {
            $this->assertStatus(303, $owner->post('/dashboard/bio', ['slug' => $slug, 'display_name' => 'X']));
            $this->assertTrue(isset($owner->flash('_errors')[$field]), 'error for slug ' . $slug);
        }
        $this->createPage($owner, 'tokoani2');
        // Free allows two pages.
        $owner->post('/dashboard/bio', ['slug' => 'tokoani3', 'display_name' => 'X']);
        $this->assertTrue(isset($owner->flash('_errors')['quota']), 'quota error');
        $this->assertSame(2, (int) $this->app->db()->value('SELECT COUNT(*) FROM bio_pages'));
        $this->assertSame(1, (int) $this->app->db()->value("SELECT is_default FROM bio_pages WHERE slug = 'tokoani'"));
    }

    public function testBlocksRenderEscapedAndClicksAndViewsAreCounted(): void
    {
        $owner = $this->loggedIn('ani@example.com');
        $page = $this->createPage($owner, 'tokoani');
        foreach (['link', 'product', 'social', 'profile', 'embed', 'announcement', 'divider'] as $type) {
            $this->assertStatus(200, $owner->get('/dashboard/bio/' . $page . '/blocks/new?type=' . $type));
        }
        $link = $this->addBlock($owner, $page, ['type' => 'link', 'title' => '<script>alert(1)</script>', 'url' => 'https://example.com/satu']);
        // Product blocks are a paid feature.
        $owner->post('/dashboard/bio/' . $page . '/blocks', ['type' => 'product', 'title' => 'Sepatu', 'url' => 'https://shopee.co.id/sepatu']);
        $this->assertTrue(isset($owner->flash('_errors')['type']), 'product needs a paid plan');
        $this->setPlan($this->workspaceId('ani@example.com'), 'starter');
        $this->addBlock($owner, $page, ['type' => 'product', 'title' => 'Sepatu', 'url' => 'https://shopee.co.id/sepatu', 'price' => '150.000', 'cta_label' => 'Beli sekarang']);
        $social = $this->addBlock($owner, $page, ['type' => 'social', 'items' => [
            ['platform' => 'instagram', 'url' => '@toko.ani'],
            ['platform' => 'whatsapp', 'url' => '0812-3456-7890'],
            ['platform' => 'email', 'url' => 'ani@example.com'],
            ['platform' => 'tiktok', 'url' => ''],
        ]]);
        $this->addBlock($owner, $page, ['type' => 'profile', 'title' => 'Tentang', 'text' => "Baris satu\nBaris dua"]);
        $this->addBlock($owner, $page, ['type' => 'embed', 'url' => 'https://youtu.be/dQw4w9WgXcQ']);
        $this->addBlock($owner, $page, ['type' => 'announcement', 'title' => 'Promo', 'text' => 'Diskon']);
        $this->addBlock($owner, $page, ['type' => 'divider']);

        $owner->post('/dashboard/bio/' . $page . '/blocks', ['type' => 'link', 'title' => 'Jahat', 'url' => 'javascript:alert(1)']);
        $this->assertTrue(isset($owner->flash('_errors')['url']), 'javascript: rejected');
        $owner->post('/dashboard/bio/' . $page . '/blocks', ['type' => 'embed', 'url' => 'https://evil.example/video']);
        $this->assertTrue(isset($owner->flash('_errors')['url']), 'unknown embed rejected');

        $visitor = $this->visitor();
        $response = $visitor->get('/TokoAni', $this->headers());
        $this->assertStatus(200, $response);
        $html = $response->body();
        $this->assertContains('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertTrue(strpos($html, '<script>alert') === false, 'title must be escaped');
        $this->assertContains('href="/b/' . $link . '"', $html);
        $this->assertContains('Rp150.000', $html);
        $this->assertContains('Beli sekarang', $html);
        $this->assertContains('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $html);
        $this->assertContains('href="/b/' . $social . '?i=0"', $html);
        $this->assertContains('href="mailto:ani@example.com"', $html);
        $this->assertContains('link afiliasi', $html);
        $this->assertContains('Dibuat dengan Bioz', $html);
        $this->assertSame([], $visitor->store, 'public pages start no session');

        $this->assertRedirect('https://example.com/satu', $visitor->get('/b/' . $link, $this->headers()));
        $this->assertRedirect('https://instagram.com/toko.ani', $visitor->get('/b/' . $social . '?i=0', $this->headers()));
        $this->assertRedirect('https://wa.me/6281234567890', $visitor->get('/b/' . $social . '?i=1', $this->headers()));
        $this->assertStatus(404, $visitor->get('/b/' . $social . '?i=2', $this->headers()));
        $this->assertStatus(404, $visitor->get('/b/999999', $this->headers()));

        $db = $this->app->db();
        $this->assertSame(1, (int) $db->value('SELECT view_count FROM bio_pages WHERE id = ?', [$page]));
        $this->assertSame(1, (int) $db->value('SELECT click_count FROM bio_blocks WHERE id = ?', [$link]));
        $this->assertSame(2, (int) $db->value('SELECT click_count FROM bio_blocks WHERE id = ?', [$social]));
    }

    public function testDraftsSuspensionAndTheOwnerPreview(): void
    {
        $owner = $this->loggedIn('ani@example.com');
        $page = $this->createPage($owner, 'tokoani');
        $block = $this->addBlock($owner, $page, ['type' => 'link', 'title' => 'Satu', 'url' => 'https://example.com/satu']);
        $visitor = $this->visitor();

        $this->assertStatus(303, $owner->post('/dashboard/bio/' . $page, ['slug' => 'tokoani', 'display_name' => 'Toko Ani', 'theme' => 'dark', 'accent_color' => '#10b981', 'button_style' => 'pill', 'background' => 'dots']));
        $this->assertStatus(404, $visitor->get('/tokoani', $this->headers()));
        $this->assertStatus(404, $visitor->get('/b/' . $block, $this->headers()));

        $preview = $owner->get('/dashboard/bio/' . $page . '/preview');
        $this->assertStatus(200, $preview);
        $this->assertContains('href="https://example.com/satu"', $preview->body());
        $this->assertContains('data-theme-lock="dark"', $preview->body());
        $this->assertContains('bio-bg-dots bio-shape-pill', $preview->body());
        $this->assertContains('--accent: #10b981', $preview->body());
        $this->assertSame('noindex', $preview->getHeader('X-Robots-Tag'));
        $this->assertSame(0, (int) $this->app->db()->value('SELECT view_count FROM bio_pages WHERE id = ?', [$page]));

        $this->app->db()->run('UPDATE bio_pages SET is_published = 1, suspended_at = UTC_TIMESTAMP() WHERE id = ?', [$page]);
        $this->assertStatus(410, $visitor->get('/tokoani', $this->headers()));
        $this->assertStatus(404, $visitor->get('/b/' . $block, $this->headers()));
    }

    public function testOrderingByButtonsAndDragAndDrop(): void
    {
        $owner = $this->loggedIn('ani@example.com');
        $page = $this->createPage($owner, 'tokoani');
        $ids = [];
        foreach (['A', 'B', 'C'] as $title) {
            $ids[] = $this->addBlock($owner, $page, ['type' => 'link', 'title' => $title, 'url' => 'https://example.com/' . $title]);
        }
        $order = function () use ($page) {
            return array_map('intval', array_column($this->app->db()->all('SELECT id FROM bio_blocks WHERE page_id = ? ORDER BY position, id', [$page]), 'id'));
        };
        $this->assertStatus(200, $owner->get('/dashboard/bio/' . $page));
        $owner->post('/dashboard/bio/' . $page . '/blocks/' . $ids[2] . '/move', ['direction' => 'up']);
        $this->assertSame([$ids[0], $ids[2], $ids[1]], $order());
        $owner->post('/dashboard/bio/' . $page . '/blocks/' . $ids[0] . '/move', ['direction' => 'up']);
        $this->assertSame([$ids[0], $ids[2], $ids[1]], $order(), 'first cannot move up');

        $url = '/dashboard/bio/' . $page . '/reorder';
        $token = $owner->token();
        $headers = ['content-type' => 'application/json', 'accept' => 'application/json'];
        $this->assertStatus(419, $owner->json('POST', $url, ['order' => array_reverse($ids)], $headers));
        $this->assertStatus(200, $owner->json('POST', $url, ['order' => [$ids[1], $ids[0], $ids[2]]], $headers + ['x-csrf-token' => $token]));
        $this->assertSame([$ids[1], $ids[0], $ids[2]], $order());
        $this->assertStatus(422, $owner->json('POST', $url, ['order' => [$ids[1], $ids[1], $ids[2]]], $headers + ['x-csrf-token' => $token]));
        $this->assertSame([$ids[1], $ids[0], $ids[2]], $order());

        $owner->post('/dashboard/bio/' . $page . '/blocks/' . $ids[1] . '/toggle');
        $html = $this->visitor()->get('/tokoani', $this->headers())->body();
        $this->assertTrue(strpos($html, 'href="/b/' . $ids[1] . '"') === false, 'hidden block');
        $this->assertContains('href="/b/' . $ids[0] . '"', $html);
    }

    public function testBlockPointingAtAShortlinkFollowsItsRules(): void
    {
        $owner = $this->loggedIn('ani@example.com');
        $page = $this->createPage($owner, 'tokoani');
        $owner->post('/dashboard/links', ['url' => 'https://shopee.co.id/barang', 'kind' => 'affiliate', 'redirect_type' => '302', 'is_active' => '1']);
        $link = $this->app->db()->one('SELECT * FROM links');
        $block = $this->addBlock($owner, $page, ['type' => 'link', 'title' => 'Barang', 'link_id' => (string) $link['id']]);

        $visitor = $this->visitor();
        $html = $visitor->get('/tokoani', $this->headers())->body();
        $this->assertContains('href="/' . $link['slug'] . '?b=' . $block . '"', $html);
        $this->assertContains('link afiliasi', $html);
        $this->assertStatus(302, $visitor->get('/' . $link['slug'] . '?b=' . $block, $this->headers()));
        $this->assertSame(1, (int) $this->app->db()->value('SELECT click_count FROM bio_blocks WHERE id = ?', [$block]));
        $this->assertSame(1, (int) $this->app->db()->value('SELECT click_count FROM links WHERE id = ?', [$link['id']]));
        // /b/ for a linked block goes through the shortlink too.
        $this->assertRedirect('/' . $link['slug'] . '?b=' . $block, $visitor->get('/b/' . $block, $this->headers()));

        $this->app->db()->run('UPDATE links SET suspended_at = UTC_TIMESTAMP() WHERE id = ?', [$link['id']]);
        $this->assertTrue(strpos($visitor->get('/tokoani', $this->headers())->body(), 'Barang') === false, 'suspended link hidden');
        $this->assertStatus(404, $visitor->get('/b/' . $block, $this->headers()));
    }

    public function testUploadsAreReencodedResizedAndServed(): void
    {
        $owner = $this->loggedIn('ani@example.com');
        $response = $owner->upload('/dashboard/bio', ['slug' => 'tokoani', 'display_name' => 'Toko Ani'], ['avatar' => $this->image('jpg', 1600, 900)]);
        $this->assertStatus(303, $response);
        $page = $this->app->db()->one('SELECT * FROM bio_pages');
        $avatar = $this->app->db()->one('SELECT * FROM media WHERE path = ?', [$page['avatar_path']]);
        $this->assertSame(512, (int) $avatar['width']);
        $this->assertSame(512, (int) $avatar['height']);

        $served = $this->browser()->get('/media/' . $avatar['path']);
        $this->assertStatus(200, $served);
        $this->assertSame($avatar['mime'], $served->getHeader('Content-Type'));
        $this->assertContains('immutable', (string) $served->getHeader('Cache-Control'));
        $this->assertStatus(404, $this->browser()->get('/media/999/' . str_repeat('a', 32) . '.jpg'));
        $this->assertStatus(404, $this->browser()->get('/media/' . $page['workspace_id'] . '/..%2F..%2Fschema.jpg'));

        $block = $this->addBlock($owner, (int) $page['id'], ['type' => 'link', 'title' => 'A', 'url' => 'https://example.com/a']);
        $this->assertStatus(303, $owner->upload('/dashboard/bio/' . $page['id'] . '/blocks/' . $block, ['title' => 'A', 'url' => 'https://example.com/a', 'is_active' => '1'], ['image' => $this->image('png', 2000, 500, true)]));
        $image = $this->app->db()->one('SELECT m.* FROM media m INNER JOIN bio_blocks b ON b.image_path = m.path WHERE b.id = ?', [$block]);
        $this->assertSame(1024, (int) $image['width']);
        $this->assertSame(256, (int) $image['height']);
        $this->assertTrue(in_array($image['mime'], ['image/webp', 'image/png'], true), 'transparency kept, got ' . $image['mime']);

        $fake = tempnam(sys_get_temp_dir(), 'bioz-fake');
        file_put_contents($fake, "<?php echo 'pwned';");
        $owner->upload('/dashboard/bio/' . $page['id'] . '/blocks/' . $block, ['title' => 'A', 'url' => 'https://example.com/a', 'is_active' => '1'], ['image' => new UploadedFile($fake, 'x.jpg', UPLOAD_ERR_OK, -1, true)]);
        $this->assertTrue(isset($owner->flash('_errors')['image']), 'PHP disguised as JPG rejected');

        $files = function () use ($page) {
            return count(glob($this->app->config()->get('uploads.path') . '/' . $page['workspace_id'] . '/*') ?: []);
        };
        $before = $files();
        $this->assertStatus(303, $owner->post('/dashboard/bio/' . $page['id'] . '/delete'));
        $this->assertSame($before - 2, $files(), 'avatar and block image removed');
        $this->assertSame(0, (int) $this->app->db()->value('SELECT COUNT(*) FROM media'));
        $this->assertStatus(404, $this->visitor()->get('/tokoani'));
    }

    public function testOtherWorkspacesAndViewersCannotChangeAPage(): void
    {
        $owner = $this->loggedIn('ani@example.com');
        $page = $this->createPage($owner, 'tokoani');
        $block = $this->addBlock($owner, $page, ['type' => 'link', 'title' => 'A', 'url' => 'https://example.com/a']);

        $other = $this->loggedIn('budi@example.com');
        foreach (['', '/preview', '/blocks/' . $block . '/edit'] as $path) {
            $this->assertStatus(404, $other->get('/dashboard/bio/' . $page . $path));
        }
        $this->assertStatus(404, $other->post('/dashboard/bio/' . $page . '/delete'));
        $this->assertStatus(404, $other->post('/dashboard/bio/' . $page . '/blocks/' . $block . '/delete'));
        $budiPage = $this->createPage($other, 'tokobudi');
        $this->assertStatus(404, $other->post('/dashboard/bio/' . $budiPage . '/blocks/' . $block . '/delete'));
        $this->assertSame(1, (int) $this->app->db()->value('SELECT COUNT(*) FROM bio_blocks'));

        $this->app->db()->insert('workspace_members', [
            'workspace_id' => $this->workspaceId('ani@example.com'),
            'user_id' => (int) $this->app->db()->value("SELECT id FROM users WHERE email = 'budi@example.com'"),
            'role' => 'viewer',
            'created_at' => now_utc(),
        ]);
        $this->setPlan($this->workspaceId('ani@example.com'), 'premium');
        $this->assertStatus(303, $other->post('/dashboard/workspace/switch', ['workspace_id' => $this->workspaceId('ani@example.com')]));
        $this->assertStatus(200, $other->get('/dashboard/bio/' . $page));
        $this->assertStatus(403, $other->post('/dashboard/bio/' . $page, ['slug' => 'tokoani', 'display_name' => 'Diretas']));
        $this->assertStatus(403, $other->post('/dashboard/bio/' . $page . '/blocks', ['type' => 'link', 'title' => 'x', 'url' => 'https://example.com']));
        $this->assertStatus(403, $other->post('/dashboard/bio/' . $page . '/blocks/' . $block . '/move', ['direction' => 'up']));
    }

    public function testCustomDomainServesTheWorkspacePages(): void
    {
        $owner = $this->loggedIn('ani@example.com');
        $this->createPage($owner, 'tokoani');
        $workspaceId = $this->workspaceId('ani@example.com');
        $this->app->db()->insert('custom_domains', [
            'workspace_id' => $workspaceId,
            'domain' => 'toko.example',
            'verification_token' => 'x',
            'verified_at' => now_utc(),
            'created_at' => now_utc(),
        ]);

        $visitor = $this->visitor();
        $visitor->host = 'toko.example';
        // Without the plan feature the domain does not serve content.
        $this->assertRedirect('https://bioz.test/', $visitor->get('/', $this->headers()));
        $this->setPlan($workspaceId, 'premium');
        $response = $visitor->get('/', $this->headers());
        $this->assertStatus(200, $response);
        $this->assertContains('Toko Ani', $response->body());
        // The default page is the root of the domain, so that is its canonical address.
        $this->assertContains('<link rel="canonical" href="https://toko.example/">', $response->body());
        $this->assertContains('<link rel="canonical" href="https://toko.example/">', $visitor->get('/tokoani', $this->headers())->body());
        $this->assertRedirect('https://bioz.test/dashboard', $visitor->get('/dashboard'));

        $other = $this->loggedIn('budi@example.com');
        $this->createPage($other, 'tokobudi');
        $this->assertStatus(404, $visitor->get('/tokobudi', $this->headers()));
    }

    public function testBadAvatarLeavesNoPageBehind(): void
    {
        $owner = $this->loggedIn('dodi@example.com');
        $path = tempnam(sys_get_temp_dir(), 'bioz-bad');
        file_put_contents($path, 'bukan gambar');
        $response = $owner->upload('/dashboard/bio', ['slug' => 'tokododi', 'display_name' => 'Dodi'], ['avatar' => new UploadedFile($path, 'x.jpg', UPLOAD_ERR_OK, -1, true)]);
        $this->assertStatus(303, $response);
        $this->assertTrue(isset($owner->flash('_errors')['avatar']), 'avatar error');
        $this->assertSame(0, (int) $this->app->db()->value('SELECT COUNT(*) FROM bio_pages'));
        $this->assertSame(0, (int) $this->app->db()->value("SELECT COUNT(*) FROM slugs WHERE slug = 'tokododi'"));
        // The address is still free for a second attempt.
        $this->createPage($owner, 'tokododi');
    }

    public function testBlockEditingDeletionAndValidationRedisplay(): void
    {
        $owner = $this->loggedIn('evi@example.com');
        $pageId = $this->createPage($owner, 'tokoevi');
        $blockId = $this->addBlock($owner, $pageId, ['type' => 'link', 'title' => 'Katalog', 'url' => 'https://example.com/katalog']);
        $base = '/dashboard/bio/' . $pageId . '/blocks/' . $blockId;

        $form = $owner->get($base . '/edit');
        $this->assertStatus(200, $form);
        $this->assertContains('value="Katalog"', $form->body());

        $this->assertStatus(303, $owner->post($base, ['title' => 'Katalog', 'url' => 'javascript:alert(1)']));
        $again = $owner->get($base . '/edit');
        $this->assertContains('javascript:alert(1)', $again->body(), 'typed value is kept');
        $this->assertContains('field-error', $again->body(), 'error is shown');
        $this->assertSame('https://example.com/katalog', (string) $this->app->db()->value('SELECT url FROM bio_blocks WHERE id = ?', [$blockId]));

        $this->assertStatus(303, $owner->post($base . '/delete'));
        $this->assertSame(0, (int) $this->app->db()->value('SELECT COUNT(*) FROM bio_blocks'));
        $this->assertStatus(404, $owner->get($base . '/edit'));
    }

    public function testBlockLimitAndBrandingFollowThePlan(): void
    {
        $owner = $this->loggedIn('fani@example.com');
        $pageId = $this->createPage($owner, 'tokofani');
        $workspaceId = $this->workspaceId('fani@example.com');
        $this->app->db()->run("UPDATE plans SET max_blocks_per_page = 1 WHERE code = 'free'");
        try {
            $this->addBlock($owner, $pageId, ['type' => 'divider']);
            $owner->post('/dashboard/bio/' . $pageId . '/blocks', ['type' => 'divider']);
            $this->assertTrue(isset($owner->flash('_errors')['quota']), 'quota error');
            $this->assertSame(1, (int) $this->app->db()->value('SELECT COUNT(*) FROM bio_blocks'));
        } finally {
            $this->app->db()->run("UPDATE plans SET max_blocks_per_page = 20 WHERE code = 'free'");
        }

        // Without the feature the request is ignored, even if the field is forged.
        $this->assertStatus(303, $owner->post('/dashboard/bio/' . $pageId, ['display_name' => 'Fani', 'show_branding' => '0', 'is_published' => '1']));
        $this->assertSame(1, (int) $this->app->db()->value('SELECT show_branding FROM bio_pages WHERE id = ?', [$pageId]));
        $this->assertContains('Dibuat dengan Bioz', $this->visitor()->get('/tokofani')->body());

        $this->setPlan($workspaceId, 'starter');
        $this->assertStatus(303, $owner->post('/dashboard/bio/' . $pageId, ['display_name' => 'Fani', 'show_branding' => '0', 'is_published' => '1']));
        $this->assertTrue(strpos($this->visitor()->get('/tokofani')->body(), 'Dibuat dengan Bioz') === false, 'label removed');
    }

    public function testCustomDomainRootShowsTheAssignedPage(): void
    {
        $owner = $this->loggedIn('gita@example.com');
        $this->createPage($owner, 'halaman-satu', 'Halaman Satu');
        $second = $this->createPage($owner, 'halaman-dua', 'Halaman Dua');
        $workspaceId = $this->workspaceId('gita@example.com');
        $this->setPlan($workspaceId, 'premium');
        $this->app->db()->insert('custom_domains', [
            'workspace_id' => $workspaceId, 'domain' => 'toko-gita.com', 'verification_token' => 'x',
            'bio_page_id' => $second, 'verified_at' => now_utc(), 'created_at' => now_utc(),
        ]);

        $visitor = $this->visitor();
        $visitor->host = 'toko-gita.com';
        $root = $visitor->get('/');
        $this->assertStatus(200, $root);
        $this->assertContains('Halaman Dua', $root->body());
        $this->assertContains('https://toko-gita.com/', $root->body(), 'canonical URL uses the custom domain');
        $this->assertRedirect('https://bioz.test/dashboard', $visitor->get('/dashboard'));

        // Without an assigned page the workspace default is used.
        $this->app->db()->run('UPDATE custom_domains SET bio_page_id = NULL');
        $this->assertContains('Halaman Satu', $visitor->get('/')->body());
    }
}
