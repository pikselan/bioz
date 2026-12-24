<?php

declare(strict_types=1);

namespace Bioz\Tests;

use Bioz\Core\Icons;
use Bioz\Models\ApiKey;
use Bioz\Models\BioBlock;
use Bioz\Models\Persona;
use Bioz\Services\BioService;
use Bioz\Services\PlanService;

/** Audience templates, the newer block types and search engine support. */
final class AudienceTest extends TestCase
{
    const PHONE = 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/120.0 Mobile Safari/537.36';

    private function workspaceId(string $email): int
    {
        return (int) $this->app->db()->value('SELECT current_workspace_id FROM users WHERE email = ?', [$email]);
    }

    private function plan(string $email, string $code): void
    {
        $this->setPlan($this->workspaceId($email), $code);
        $this->app->get(PlanService::class)->forget();
    }

    private function createPage(Browser $browser, string $slug, array $data = []): array
    {
        $response = $browser->post('/dashboard/bio', $data + ['slug' => $slug, 'display_name' => 'Nama ' . $slug]);
        $this->assertSame(null, $browser->flash('_errors'), 'page errors ' . var_export($browser->flash('_errors'), true));
        $page = $this->app->db()->one('SELECT * FROM bio_pages WHERE slug = ? AND deleted_at IS NULL', [$slug]);
        $this->assertRedirect('/dashboard/bio/' . $page['id'], $response);
        return $page;
    }

    private function addBlock(Browser $browser, array $page, array $data): array
    {
        $response = $browser->post('/dashboard/bio/' . $page['id'] . '/blocks', $data + ['is_active' => '1']);
        $this->assertStatus(303, $response);
        $this->assertSame(null, $browser->flash('_errors'), 'block errors ' . var_export($browser->flash('_errors'), true));
        return $this->app->db()->one('SELECT * FROM bio_blocks WHERE page_id = ? ORDER BY id DESC LIMIT 1', [$page['id']]);
    }

    private function rejected(Browser $browser, array $page, string $field, array $data): void
    {
        $count = (int) $this->app->db()->value('SELECT COUNT(*) FROM bio_blocks');
        $browser->post('/dashboard/bio/' . $page['id'] . '/blocks', $data + ['is_active' => '1']);
        $this->assertTrue(isset($browser->flash('_errors')[$field]), 'expected an error for ' . $field . ' of ' . $data['type']);
        $this->assertSame($count, (int) $this->app->db()->value('SELECT COUNT(*) FROM bio_blocks'));
    }

    private function visit(string $path, string $host = 'bioz.test')
    {
        $visitor = $this->browser();
        $visitor->host = $host;
        $visitor->ip = '198.51.100.30';
        return $visitor->get($path, ['user-agent' => self::PHONE]);
    }

    /** The JSON-LD blocks of an HTML page, decoded. */
    private function jsonld(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);
        $nodes = [];
        foreach ($matches[1] as $json) {
            $node = json_decode($json, true);
            $this->assertTrue(is_array($node), 'invalid JSON-LD: ' . $json);
            $nodes[$node['@type']] = $node;
        }
        return $nodes;
    }

    public function testEveryAudienceHasALandingPageWithAWorkingExample(): void
    {
        $index = $this->visit('/untuk');
        $this->assertStatus(200, $index);
        $this->assertTrue(count(Persona::all()) >= 10, 'audiences');
        foreach (Persona::all() as $key => $persona) {
            $this->assertContains('href="/untuk/' . $key . '"', $index->body());
            $response = $this->visit('/untuk/' . $key);
            $this->assertStatus(200, $response);
            $html = $response->body();
            $this->assertContains('<title>' . e($persona['title']) . ' · Bioz</title>', $html);
            $this->assertContains('<link rel="canonical" href="https://bioz.test/untuk/' . $key . '">', $html);
            $this->assertContains('<meta property="og:image" content="https://bioz.test/assets/img/og.jpg?v=', $html);
            $nodes = $this->jsonld($html);
            $this->assertSame(count($persona['faq']), count($nodes['FAQPage']['mainEntity']));
            $this->assertSame('https://bioz.test/untuk/' . $key, $nodes['BreadcrumbList']['itemListElement'][2]['item']);

            foreach (array_merge([$persona['icon']], array_column($persona['features'], 0)) as $icon) {
                $this->assertTrue(Icons::exists($icon), $key . ': unknown icon ' . $icon);
            }
            foreach ($persona['blocks'] as $block) {
                $this->assertTrue(isset(BioBlock::TYPES[$block['type']]), $key . ': unknown type ' . $block['type']);
                $this->assertTrue(!isset($block['icon']) || isset(BioService::LINK_ICONS[$block['icon']]), $key . ': unknown block icon');
            }
            $items = $this->app->get(BioService::class)->exampleItems($persona);
            $this->assertSame(count($persona['blocks']), count($items), $key . ': every example block renders');
        }
        foreach (BioBlock::TYPES as $type => $label) {
            $this->assertTrue(isset(BioBlock::ICONS[$type]) && Icons::exists(BioBlock::ICONS[$type]), $type);
        }
        foreach (BioService::LINK_ICONS as $icon => $label) {
            $this->assertTrue(Icons::exists($icon), $icon);
        }
        $this->assertStatus(404, $this->visit('/untuk/tidak-ada'));
    }

    public function testTemplateBlocksStayHiddenUntilTheyAreFilledIn(): void
    {
        $owner = $this->loggedIn('sari@example.com');
        $this->assertContains('name="template" value="kuliner" checked', $owner->get('/dashboard/bio/new?template=kuliner')->body());
        $page = $this->createPage($owner, 'dapursari', ['template' => 'kuliner']);
        $persona = Persona::find('kuliner');
        $this->assertSame($persona['theme']['accent_color'], $page['accent_color']);
        $blocks = $this->app->db()->all('SELECT * FROM bio_blocks WHERE page_id = ? ORDER BY position', [$page['id']]);
        $this->assertSame(count($persona['blocks']), count($blocks));
        $this->assertSame(0, array_sum(array_map('intval', array_column($blocks, 'is_active'))), 'samples start hidden');

        $first = $blocks[0];
        $title = e($persona['blocks'][0]['title']);
        $public = $this->visit('/dapursari')->body();
        $this->assertTrue(strpos($public, $title) === false, 'samples are not public');
        $preview = $owner->get('/dashboard/bio/' . $page['id'] . '/preview')->body();
        $this->assertContains('Contoh, masih tersembunyi', $preview);
        $this->assertContains($title, $preview);
        $editor = $owner->get('/dashboard/bio/' . $page['id']);
        $this->assertStatus(200, $editor);
        $this->assertContains('>Contoh</span>', $editor->body());

        // Showing a sample asks the owner to check its content first.
        $edit = '/dashboard/bio/' . $page['id'] . '/blocks/' . $first['id'] . '/edit';
        $this->assertRedirect($edit, $owner->post('/dashboard/bio/' . $page['id'] . '/blocks/' . $first['id'] . '/toggle'));
        $this->assertSame(0, (int) $this->app->db()->value('SELECT is_active FROM bio_blocks WHERE id = ?', [$first['id']]));
        $form = $owner->get($edit)->body();
        $this->assertContains('name="is_active" value="1" checked', $form);

        $this->assertStatus(303, $owner->post('/dashboard/bio/' . $page['id'] . '/blocks/' . $first['id'], [
            'title' => 'Ayam kecap ibu', 'servings' => '4 porsi', 'minutes' => '40',
            'ingredients' => "Ayam 500 g\nKecap manis", 'steps' => "Tumis bumbu\nMasukkan ayam", 'is_active' => '1',
        ]));
        $this->assertSame(null, $owner->flash('_errors'));
        $data = BioBlock::data($this->app->db()->one('SELECT * FROM bio_blocks WHERE id = ?', [$first['id']]));
        $this->assertTrue(!isset($data['sample']), 'no longer a sample');
        $public = $this->visit('/dapursari')->body();
        $this->assertContains('Ayam kecap ibu', $public);
        $this->assertTrue(strpos($public, 'Contoh, masih') === false);
    }

    public function testTemplatesRespectThePlanAndProtectPupils(): void
    {
        $owner = $this->loggedIn('dina@example.com');
        $this->createPage($owner, 'dinaaff', ['template' => 'afiliator']);
        $this->assertSame(0, (int) $this->app->db()->value("SELECT COUNT(*) FROM bio_blocks WHERE type = 'product'"), 'Free has no product cards');

        $page = $this->createPage($owner, 'dinakelas', ['template' => 'pelajar']);
        $this->assertSame(0, (int) $page['is_indexable']);
        $this->addBlock($owner, $page, ['type' => 'link', 'title' => 'Galeri', 'url' => 'https://example.com/galeri']);
        $response = $this->visit('/dinakelas');
        $this->assertStatus(200, $response);
        $this->assertSame('noindex', $response->getHeader('X-Robots-Tag'));
        $this->assertContains('<meta name="robots" content="noindex">', $response->body());
        $this->assertSame([], $this->jsonld($response->body()));
        $this->assertTrue(strpos($this->visit('/sitemap.xml')->body(), '/dinakelas<') === false);
    }

    public function testNewBlockTypes(): void
    {
        $owner = $this->loggedIn('rina@example.com');
        $page = $this->createPage($owner, 'rina');
        foreach (array_keys(BioBlock::TYPES) as $type) {
            $this->assertStatus(200, $owner->get('/dashboard/bio/' . $page['id'] . '/blocks/new?type=' . $type));
        }

        $this->rejected($owner, $page, 'phone', ['type' => 'whatsapp', 'title' => 'Chat', 'phone' => 'abc']);
        $this->rejected($owner, $page, 'icon', ['type' => 'link', 'title' => 'X', 'url' => 'https://example.com', 'icon' => 'nope']);
        $chat = $this->addBlock($owner, $page, ['type' => 'whatsapp', 'title' => 'Tanya jadwal', 'phone' => '0812-3456-7890', 'message' => 'Halo kak']);
        $this->assertSame('https://wa.me/6281234567890?text=Halo%20kak', $chat['url']);

        $this->rejected($owner, $page, 'items', ['type' => 'schedule', 'items' => [['when' => 'Senin', 'what' => '']]]);
        $this->rejected($owner, $page, 'items', ['type' => 'faq', 'items' => [['q' => '', 'a' => '']]]);
        $this->addBlock($owner, $page, ['type' => 'schedule', 'items' => [['when' => 'Senin 19.00', 'what' => 'Les Matematika'], ['when' => '', 'what' => '']]]);
        $this->addBlock($owner, $page, ['type' => 'faq', 'title' => 'Tanya jawab', 'items' => [['q' => 'Online?', 'a' => 'Ya, lewat Zoom.']]]);

        $this->rejected($owner, $page, 'steps', ['type' => 'recipe', 'title' => 'Sambal', 'ingredients' => 'Cabai', 'steps' => " \n "]);
        $this->addBlock($owner, $page, ['type' => 'recipe', 'title' => 'Sambal</script><b>', 'servings' => '2 porsi', 'minutes' => '10',
            'ingredients' => "Cabai rawit\n\nBawang", 'steps' => 'Ulek semua', 'url' => 'https://youtu.be/dQw4w9WgXcQ']);

        $this->rejected($owner, $page, 'code', ['type' => 'code', 'title' => 'Voucher', 'code' => '']);
        $this->addBlock($owner, $page, ['type' => 'code', 'title' => 'Kode voucher', 'code' => 'HEMAT10', 'text' => 'Sampai akhir bulan']);

        // Social accounts accept a username; pasted profile URLs are kept.
        $social = $this->addBlock($owner, $page, ['type' => 'social', 'items' => [
            ['platform' => 'twitch', 'url' => '@rina_live'],
            ['platform' => 'github', 'url' => 'rina-dev'],
            ['platform' => 'linkedin', 'url' => 'https://www.linkedin.com/in/rina'],
            ['platform' => 'discord', 'url' => ''],
        ]]);
        $this->assertSame(
            ['https://www.twitch.tv/rina_live', 'https://github.com/rina-dev', 'https://www.linkedin.com/in/rina'],
            array_column(BioBlock::data($social)['items'], 'url')
        );

        $html = $this->visit('/rina')->body();
        $this->assertContains('href="/b/' . $chat['id'] . '"', $html);
        $this->assertContains('Senin 19.00', $html);
        $this->assertContains('Ya, lewat Zoom.', $html);
        $this->assertContains('type="checkbox" class="bio-check', $html);
        $this->assertContains('data-copy="HEMAT10"', $html);
        $this->assertContains('data-share="https://bioz.test/rina"', $html);
        $this->assertTrue(strpos($html, 'Sambal</script>') === false, 'recipe name is escaped, also inside JSON-LD');
        $nodes = $this->jsonld($html);
        $this->assertSame('Sambal</script><b>', $nodes['Recipe']['name']);
        $this->assertSame(['Cabai rawit', 'Bawang'], $nodes['Recipe']['recipeIngredient']);
        $this->assertSame('PT10M', $nodes['Recipe']['totalTime']);
        $this->assertSame('Online?', $nodes['FAQPage']['mainEntity'][0]['name']);
        $this->assertSame('https://bioz.test/rina', $nodes['ProfilePage']['url']);
        $this->assertSame('https://wa.me/6281234567890?text=Halo%20kak', $this->visit('/b/' . $chat['id'])->getHeader('Location'));

        // Own products carry no affiliate disclosure.
        $this->plan('rina@example.com', 'starter');
        $product = $this->addBlock($owner, $page, ['type' => 'product', 'title' => 'E-book resep', 'url' => 'https://example.com/ebook', 'affiliate' => '0']);
        $this->assertTrue(strpos($this->visit('/rina')->body(), 'link afiliasi') === false);
        $owner->post('/dashboard/bio/' . $page['id'] . '/blocks/' . $product['id'], ['title' => 'E-book resep', 'url' => 'https://example.com/ebook', 'affiliate' => '1', 'is_active' => '1']);
        $this->assertContains('link afiliasi', $this->visit('/rina')->body());
    }

    public function testRegistrationRemembersTheAudience(): void
    {
        $browser = $this->browser();
        $this->assertContains('value="dosen" checked', $browser->get('/register?untuk=dosen')->body());
        $form = ['password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD];
        $browser->post('/register', $form + ['name' => 'Pak Budi', 'email' => 'budi@example.com', 'persona' => 'dosen']);
        $this->assertSame('dosen', $this->app->db()->value("SELECT persona FROM users WHERE email = 'budi@example.com'"));
        $this->browser()->post('/register', $form + ['name' => 'Lain', 'email' => 'lain@example.com', 'persona' => 'x"<y']);
        $this->assertSame(null, $this->app->db()->value("SELECT persona FROM users WHERE email = 'lain@example.com'"));

        $teacher = $this->browser();
        $teacher->post('/login', ['email' => 'budi@example.com', 'password' => self::PASSWORD]);
        $this->app->db()->update('users', ['email_verified_at' => now_utc()], 'email = ?', ['budi@example.com']);
        $this->assertContains('/dashboard/bio/new?template=dosen', $teacher->get('/dashboard')->body());
        $this->assertContains('name="template" value="dosen" checked', $teacher->get('/dashboard/bio/new')->body());
    }

    public function testSearchEngineFiles(): void
    {
        $home = $this->visit('/')->body();
        $this->assertContains('<link rel="canonical" href="https://bioz.test/">', $home);
        $nodes = $this->jsonld($home);
        $this->assertSame('Bioz', $nodes['Organization']['name']);
        $this->assertSame(['0', '25000', '100000'], array_column($nodes['WebApplication']['offers'], 'price'));
        $this->assertTrue(isset($nodes['FAQPage'], $nodes['WebSite']));

        $robots = $this->visit('/robots.txt');
        $this->assertContains('text/plain', (string) $robots->getHeader('Content-Type'));
        $this->assertContains("Disallow: /dashboard/\n", $robots->body());
        $this->assertContains('Sitemap: https://bioz.test/sitemap.xml', $robots->body());

        $owner = $this->loggedIn('ani@example.com');
        $shown = $this->createPage($owner, 'tokoani');
        $this->addBlock($owner, $shown, ['type' => 'link', 'title' => 'Satu', 'url' => 'https://example.com']);
        $this->createPage($owner, 'kosong');
        $sitemap = $this->visit('/sitemap.xml');
        $this->assertContains('application/xml', (string) $sitemap->getHeader('Content-Type'));
        $xml = simplexml_load_string($sitemap->body());
        $locations = [];
        foreach ($xml->url as $url) {
            $locations[] = (string) $url->loc;
        }
        $this->assertTrue(in_array('https://bioz.test/untuk/gaming', $locations, true));
        $this->assertTrue(in_array('https://bioz.test/tokoani', $locations, true));
        $this->assertTrue(!in_array('https://bioz.test/kosong', $locations, true), 'empty pages are left out');

        $response = $this->visit('/tokoani');
        $this->assertSame(null, $response->getHeader('X-Robots-Tag'));
        $this->assertContains('<link rel="canonical" href="https://bioz.test/tokoani">', $response->body());
        $owner->post('/dashboard/bio/' . $shown['id'], ['slug' => 'tokoani', 'display_name' => 'Ani', 'is_published' => '1']);
        $this->assertSame('noindex', $this->visit('/tokoani')->getHeader('X-Robots-Tag'), 'unticked in the form');
    }

    public function testCustomDomainPagesAreCanonicalOnTheirDomain(): void
    {
        $owner = $this->loggedIn('ani@example.com');
        $page = $this->createPage($owner, 'tokoani');
        $this->addBlock($owner, $page, ['type' => 'link', 'title' => 'Satu', 'url' => 'https://example.com']);
        $this->plan('ani@example.com', 'premium');
        $this->app->db()->insert('custom_domains', [
            'workspace_id' => $this->workspaceId('ani@example.com'), 'domain' => 'link.tokoku.com', 'verification_token' => 'x',
            'bio_page_id' => $page['id'], 'verified_at' => now_utc(), 'created_at' => now_utc(),
        ]);
        $this->assertContains('<link rel="canonical" href="https://link.tokoku.com/">', $this->visit('/tokoani')->body());
        $this->assertContains('<link rel="canonical" href="https://link.tokoku.com/">', $this->visit('/', 'link.tokoku.com')->body());
        $this->assertContains('Sitemap: https://link.tokoku.com/sitemap.xml', $this->visit('/robots.txt', 'link.tokoku.com')->body());
        $this->assertContains('<loc>https://link.tokoku.com/</loc>', $this->visit('/sitemap.xml', 'link.tokoku.com')->body());
        $this->assertTrue(strpos($this->visit('/sitemap.xml')->body(), '/tokoani<') === false, 'indexed on its own domain only');
    }

    public function testApiCreatesTheNewBlocks(): void
    {
        $user = $this->createUser('api@example.com');
        $workspaceId = $this->workspaceId('api@example.com');
        $this->plan('api@example.com', 'premium');
        $key = $this->app->get(ApiKey::class)->issue($workspaceId, (int) $user['id'], 'test', array_keys(ApiKey::SCOPES));
        $api = function (string $method, string $path, array $body) use ($key) {
            $response = $this->browser()->json($method, '/api/v1' . $path, $body, ['authorization' => 'Bearer ' . $key['token']]);
            return [$response->status(), (array) json_decode($response->body(), true)];
        };

        list($status, $body) = $api('POST', '/bio-pages', ['slug' => 'lewatapi', 'display_name' => 'API', 'is_indexable' => false]);
        $this->assertSame(201, $status);
        $this->assertSame(false, $body['data']['is_indexable']);
        $path = '/bio-pages/' . $body['data']['id'] . '/blocks';

        list($status, $body) = $api('POST', $path, ['type' => 'recipe', 'title' => 'Sambal', 'ingredients' => ['Cabai', 'Garam'], 'steps' => ['Ulek'], 'minutes' => 5]);
        $this->assertSame(201, $status, json_encode($body));
        $this->assertSame(['Cabai', 'Garam'], $body['data']['ingredients']);
        $this->assertSame(5, $body['data']['minutes']);

        list($status, $body) = $api('POST', $path, ['type' => 'whatsapp', 'title' => 'Chat', 'phone' => '+6281234567890']);
        $this->assertSame(201, $status, json_encode($body));
        $this->assertSame('https://wa.me/6281234567890', $body['data']['url']);

        list($status, $body) = $api('POST', $path, ['type' => 'product', 'title' => 'Jasa desain', 'url' => 'https://example.com/jasa', 'affiliate' => false]);
        $this->assertSame(201, $status, json_encode($body));
        $this->assertSame(false, $body['data']['affiliate']);

        list($status) = $api('POST', $path, ['type' => 'schedule', 'items' => [['when' => 'Senin', 'what' => 5]]]);
        $this->assertSame(422, $status);
    }
}
