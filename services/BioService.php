<?php

declare(strict_types=1);

namespace Bioz\Services;

use Bioz\Core\Database;
use Bioz\Core\SocialIcons;
use Bioz\Core\UploadedFile;
use Bioz\Core\ValidationException;
use Bioz\Models\BioBlock;
use Bioz\Models\BioPage;
use Bioz\Models\Link;
use Bioz\Models\Slug;
use Throwable;

/** Bio pages and their blocks, shared by the dashboard and the API. */
final class BioService extends Service
{
    const THEMES = ['auto' => 'Ikuti perangkat', 'light' => 'Terang', 'dark' => 'Gelap'];
    const BUTTON_STYLES = ['rounded' => 'Membulat', 'pill' => 'Kapsul', 'square' => 'Kotak'];
    const BACKGROUNDS = ['gradient' => 'Gradasi', 'plain' => 'Polos', 'dots' => 'Titik-titik'];
    const MAX_SOCIALS = 12;

    /** Profile handles accepted for these platforms, e.g. "@namaku". */
    const HANDLE_URLS = [
        'instagram' => 'https://instagram.com/',
        'tiktok' => 'https://www.tiktok.com/@',
        'x' => 'https://x.com/',
        'threads' => 'https://www.threads.net/@',
        'youtube' => 'https://www.youtube.com/@',
        'telegram' => 'https://t.me/',
    ];

    public function createPage(array $workspace, int $userId, array $input, ?UploadedFile $avatar = null): array
    {
        $workspaceId = (int) $workspace['id'];
        $plan = $this->model(PlanService::class)->effectivePlan($workspaceId);
        $slug = strtolower(trim((string) ($input['slug'] ?? '')));
        if ($slug === '') {
            throw ValidationException::single('slug', 'Pilih alamat halaman, contoh: namatoko.');
        }
        $this->checkSlug($slug, $workspaceId);
        $data = $this->preparePage($plan, $input, null);
        $this->model(PlanService::class)->assertQuota($plan['max_bio_pages'], $this->model(BioPage::class)->countActive($workspaceId), 'halaman bio');

        // Stored first so that a bad image never leaves a half-created page.
        $media = $this->model(MediaService::class);
        if ($avatar !== null) {
            $data['avatar_path'] = $media->store($avatar, $workspaceId, $userId, 'avatar', true);
        }
        try {
            $id = $this->db()->transaction(function () use ($workspaceId, $plan, $data, $slug) {
                $plans = $this->model(PlanService::class);
                $pages = $this->model(BioPage::class);
                $plans->lockWorkspace($workspaceId);
                $count = $pages->countActive($workspaceId);
                $plans->assertQuota($plan['max_bio_pages'], $count, 'halaman bio');
                $id = $pages->create($data + [
                    'workspace_id' => $workspaceId,
                    'slug' => $slug,
                    'is_default' => $count === 0 ? 1 : 0,
                    'created_at' => now_utc(),
                ]);
                $this->model(Slug::class)->claim($slug, $workspaceId, 'bio', $id);
                return $id;
            });
        } catch (Throwable $exception) {
            $media->delete($data['avatar_path'] ?? null);
            if (Database::isDuplicateKey($exception)) {
                throw ValidationException::single('slug', 'Alamat sudah dipakai. Pilih yang lain.', 'alias_taken');
            }
            throw $exception;
        }
        $this->app->get(AuditService::class)->log('bio.created', 'bio_page', $id, ['slug' => $slug], $workspaceId);
        return $this->model(BioPage::class)->find($id);
    }

    public function updatePage(array $workspace, array $page, array $input, ?UploadedFile $avatar = null, int $userId = 0): array
    {
        $workspaceId = (int) $workspace['id'];
        $plan = $this->model(PlanService::class)->effectivePlan($workspaceId);
        $data = $this->preparePage($plan, $input, $page);

        $slug = strtolower(trim((string) ($input['slug'] ?? '')));
        $changeSlug = $slug !== '' && $slug !== $page['slug'];
        if ($changeSlug) {
            $this->checkSlug($slug, $workspaceId);
        }
        $media = $this->model(MediaService::class);
        $oldAvatar = null;
        if ($avatar !== null) {
            $data['avatar_path'] = $media->store($avatar, $workspaceId, $userId, 'avatar', true);
            $oldAvatar = $page['avatar_path'];
        } elseif (!empty($input['remove_avatar'])) {
            $data['avatar_path'] = null;
            $oldAvatar = $page['avatar_path'];
        }

        try {
            $this->db()->transaction(function () use ($page, $data, $slug, $changeSlug, $workspaceId) {
                if ($changeSlug) {
                    $slugs = $this->model(Slug::class);
                    $slugs->release($page['slug'], 'bio', (int) $page['id']);
                    $slugs->claim($slug, $workspaceId, 'bio', (int) $page['id']);
                    $data['slug'] = $slug;
                }
                $this->model(BioPage::class)->updateById((int) $page['id'], $data);
            });
        } catch (Throwable $exception) {
            if ($avatar !== null) {
                $media->delete($data['avatar_path']);
            }
            if (Database::isDuplicateKey($exception)) {
                throw ValidationException::single('slug', 'Alamat sudah dipakai. Pilih yang lain.', 'alias_taken');
            }
            throw $exception;
        }
        $media->delete($oldAvatar);
        $updated = $this->model(BioPage::class)->find((int) $page['id']);
        $this->changed($updated);
        return $updated;
    }

    public function deletePage(array $page): void
    {
        $pageId = (int) $page['id'];
        $blocks = $this->model(BioBlock::class)->listForPage($pageId);
        $this->db()->transaction(function () use ($page, $pageId) {
            $this->model(BioPage::class)->updateById($pageId, ['deleted_at' => now_utc(), 'is_default' => 0, 'avatar_path' => null]);
            $this->db()->delete('bio_blocks', 'page_id = ?', [$pageId]);
            $this->db()->update('custom_domains', ['bio_page_id' => null], 'bio_page_id = ?', [$pageId]);
            $this->model(Slug::class)->release($page['slug'], 'bio', $pageId);
            if ($page['is_default']) {
                $next = $this->model(BioPage::class)->defaultFor((int) $page['workspace_id']);
                if ($next !== null) {
                    $this->model(BioPage::class)->updateById((int) $next['id'], ['is_default' => 1]);
                }
            }
        });
        $media = $this->model(MediaService::class);
        $media->delete($page['avatar_path']);
        foreach ($blocks as $block) {
            $media->delete($block['image_path']);
        }
        $this->app->get(AuditService::class)->log('bio.deleted', 'bio_page', $pageId, ['slug' => $page['slug']], (int) $page['workspace_id']);
    }

    public function addBlock(array $workspace, array $page, array $input, ?UploadedFile $image = null, int $userId = 0): array
    {
        $workspaceId = (int) $workspace['id'];
        $type = (string) ($input['type'] ?? '');
        if (!isset(BioBlock::TYPES[$type])) {
            throw ValidationException::single('type', 'Jenis blok tidak dikenal.');
        }
        $plan = $this->model(PlanService::class)->effectivePlan($workspaceId);
        if ($type === 'product') {
            $this->model(PlanService::class)->assertFeature($plan, 'feature_product_blocks', 'Blok produk', 'type');
        }
        $blocks = $this->model(BioBlock::class);
        $this->model(PlanService::class)->assertQuota($plan['max_blocks_per_page'], $blocks->countForPage((int) $page['id']), 'blok per halaman');

        $data = $this->prepareBlock($workspaceId, $type, $input, null);
        if ($image !== null && in_array($type, ['link', 'product'], true)) {
            $data['image_path'] = $this->model(MediaService::class)->store($image, $workspaceId, $userId, 'image');
        }
        $id = $blocks->create($data + [
            'page_id' => (int) $page['id'],
            'workspace_id' => $workspaceId,
            'type' => $type,
            'position' => $blocks->nextPosition((int) $page['id']),
            'created_at' => now_utc(),
        ]);
        $this->changed($page);
        return $blocks->find($id);
    }

    public function updateBlock(array $workspace, array $page, array $block, array $input, ?UploadedFile $image = null, int $userId = 0): array
    {
        $workspaceId = (int) $workspace['id'];
        $data = $this->prepareBlock($workspaceId, $block['type'], $input, $block);
        $media = $this->model(MediaService::class);
        $oldImage = null;
        if ($image !== null && in_array($block['type'], ['link', 'product'], true)) {
            $data['image_path'] = $media->store($image, $workspaceId, $userId, 'image');
            $oldImage = $block['image_path'];
        } elseif (!empty($input['remove_image'])) {
            $data['image_path'] = null;
            $oldImage = $block['image_path'];
        }
        $blocks = $this->model(BioBlock::class);
        $blocks->updateById((int) $block['id'], $data);
        $media->delete($oldImage);
        $this->changed($page);
        return $blocks->find((int) $block['id']);
    }

    public function deleteBlock(array $page, array $block): void
    {
        $this->model(BioBlock::class)->deleteById((int) $block['id']);
        $this->model(MediaService::class)->delete($block['image_path']);
        $this->changed($page);
    }

    public function moveBlock(array $page, array $block, string $direction): void
    {
        $blocks = $this->model(BioBlock::class);
        $ids = array_map('intval', array_column($blocks->listForPage((int) $page['id']), 'id'));
        $index = array_search((int) $block['id'], $ids, true);
        $other = $direction === 'up' ? $index - 1 : $index + 1;
        if ($index === false || !isset($ids[$other])) {
            return;
        }
        list($ids[$index], $ids[$other]) = [$ids[$other], $ids[$index]];
        $blocks->reorder((int) $page['id'], $ids);
        $this->changed($page);
    }

    /** @param array $ids every block id of the page in the new order */
    public function reorder(array $page, array $ids): void
    {
        $blocks = $this->model(BioBlock::class);
        $current = array_map('intval', array_column($blocks->listForPage((int) $page['id']), 'id'));
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $sorted = $ids;
        sort($sorted);
        sort($current);
        if ($sorted !== $current) {
            throw ValidationException::single('order', 'Urutan blok tidak cocok. Muat ulang halaman.');
        }
        $blocks->reorder((int) $page['id'], $ids);
        $this->changed($page);
    }

    private function changed(array $page): void
    {
        $this->model(BioPage::class)->updateById((int) $page['id'], ['updated_at' => now_utc()]);
        $this->app->get(WebhookService::class)->dispatch((int) $page['workspace_id'], 'bio.updated', [
            'id' => (int) $page['id'],
            'slug' => $page['slug'],
            'url' => absolute_url('/' . $page['slug']),
        ]);
    }

    private function checkSlug(string $slug, int $workspaceId): void
    {
        if (!preg_match(LinkService::ALIAS_PATTERN, $slug)) {
            throw ValidationException::single('slug', 'Alamat 3–64 karakter: huruf, angka, "-" atau "_", diawali huruf/angka.');
        }
        if (Slug::isReserved($slug)) {
            throw ValidationException::single('slug', 'Alamat ini dipakai sistem.', 'alias_reserved');
        }
        if (!$this->model(Slug::class)->isAvailable($slug, $workspaceId)) {
            throw ValidationException::single('slug', 'Alamat sudah dipakai. Pilih yang lain.', 'alias_taken');
        }
    }

    private function preparePage(array $plan, array $input, ?array $page): array
    {
        $data = ['updated_at' => now_utc()];
        $text = function (string $key, int $max, string $label) use ($input) {
            return $this->text($input, $key, $max, $label);
        };
        if (array_key_exists('display_name', $input) || $page === null) {
            $data['display_name'] = $text('display_name', 100, 'Nama tampilan');
            if ($data['display_name'] === '') {
                throw ValidationException::single('display_name', 'Nama tampilan wajib diisi.');
            }
        }
        if (array_key_exists('bio', $input)) {
            $data['bio'] = $text('bio', 500, 'Bio');
        }
        foreach (['theme' => self::THEMES, 'button_style' => self::BUTTON_STYLES, 'background' => self::BACKGROUNDS] as $key => $choices) {
            if (array_key_exists($key, $input)) {
                if (!isset($choices[(string) $input[$key]])) {
                    throw ValidationException::single($key, 'Pilihan tidak valid.');
                }
                $data[$key] = (string) $input[$key];
            }
        }
        if (array_key_exists('accent_color', $input)) {
            $color = strtolower(trim((string) $input['accent_color']));
            if (!preg_match('/^#[0-9a-f]{6}$/', $color)) {
                throw ValidationException::single('accent_color', 'Warna harus berformat #rrggbb.');
            }
            $data['accent_color'] = $color;
        }
        if (array_key_exists('is_published', $input)) {
            $data['is_published'] = $this->toBool($input['is_published']);
        }
        if (array_key_exists('show_branding', $input)) {
            $show = $this->toBool($input['show_branding']);
            if (!$show && ($page === null || (int) $page['show_branding'] === 1)) {
                $this->model(PlanService::class)->assertFeature($plan, 'feature_remove_branding', 'Menghapus label Bioz', 'show_branding');
            }
            $data['show_branding'] = $show;
        }
        foreach (['seo_title' => [120, 'Judul SEO'], 'seo_description' => [200, 'Deskripsi SEO']] as $key => $rule) {
            if (array_key_exists($key, $input)) {
                $value = $text($key, $rule[0], $rule[1]);
                $data[$key] = $value === '' ? null : $value;
            }
        }
        return $data;
    }

    private function prepareBlock(int $workspaceId, string $type, array $input, ?array $block): array
    {
        $data = ['updated_at' => now_utc()];
        $links = $this->app->get(LinkService::class);
        $old = $block === null ? [] : BioBlock::data($block);
        $has = static function (string $key) use ($input, $block) {
            return $block === null || array_key_exists($key, $input);
        };
        if (array_key_exists('is_active', $input)) {
            $data['is_active'] = $this->toBool($input['is_active']);
        }

        if ($has('title')) {
            $data['title'] = $this->text($input, 'title', 190, 'Judul');
        }
        $title = $data['title'] ?? ($block['title'] ?? '');
        if (in_array($type, ['link', 'product', 'announcement'], true) && $title === '') {
            throw ValidationException::single('title', 'Judul wajib diisi.');
        }

        if (in_array($type, ['link', 'product', 'announcement'], true)) {
            if ($has('url')) {
                $url = trim((string) ($input['url'] ?? ''));
                $data['url'] = $url === '' ? null : $links->checkDestination($url, 'url');
            }
        }
        if (in_array($type, ['link', 'product'], true)) {
            if ($has('link_id')) {
                $linkId = (int) ($input['link_id'] ?? 0);
                if ($linkId > 0) {
                    $link = $this->model(Link::class)->findOwned($linkId, $workspaceId);
                    if ($link === null) {
                        throw ValidationException::single('link_id', 'Shortlink tidak ditemukan.');
                    }
                    $data['link_id'] = $linkId;
                    // Kept as a fallback in case the shortlink is deleted.
                    $data['url'] = $link['destination_url'];
                } else {
                    $data['link_id'] = null;
                }
            }
            $url = array_key_exists('url', $data) ? $data['url'] : ($block['url'] ?? null);
            if ($url === null) {
                throw ValidationException::single('url', 'Isi URL tujuan atau pilih salah satu shortlink.');
            }
        }

        if ($type === 'product') {
            if ($has('price')) {
                $price = parse_price($input['price'] ?? '');
                if ($price === false) {
                    throw ValidationException::single('price', 'Harga tidak valid. Contoh: 150000 atau 150.000');
                }
                $data['price'] = $price;
            }
            if ($has('marketplace')) {
                $marketplace = (string) ($input['marketplace'] ?? '');
                if ($marketplace !== '' && !isset(Link::MARKETPLACES[$marketplace])) {
                    throw ValidationException::single('marketplace', 'Marketplace tidak dikenal.');
                }
                $url = array_key_exists('url', $data) ? (string) $data['url'] : (string) ($block['url'] ?? '');
                $data['marketplace'] = $marketplace !== '' ? $marketplace : LinkService::detectMarketplace($url);
            }
            if ($has('cta_label')) {
                $label = $this->text($input, 'cta_label', 40, 'Teks tombol');
                $data['cta_label'] = $label === '' ? null : $label;
            }
        }

        if (in_array($type, ['profile', 'announcement'], true) && $has('text')) {
            $body = $this->text($input, 'text', 1000, 'Teks');
            if ($type === 'profile' && $body === '' && $title === '') {
                throw ValidationException::single('text', 'Isi judul atau teks.');
            }
            $data['data'] = json_encode(['text' => $body], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if ($type === 'social' && $has('items')) {
            $items = $this->socialItems((array) ($input['items'] ?? []));
            $data['data'] = json_encode(['items' => $items], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if ($type === 'embed' && $has('url')) {
            $url = trim((string) ($input['url'] ?? ''));
            $embed = self::embedFor($url);
            if ($embed === null) {
                throw ValidationException::single('url', 'Tautan YouTube, Vimeo, atau Spotify tidak dikenali.');
            }
            $data['url'] = $url;
            $data['data'] = json_encode($embed + ['text' => $old['text'] ?? ''], JSON_UNESCAPED_SLASHES);
        }
        return $data;
    }

    /** @return array<int, array{platform: string, url: string}> */
    private function socialItems(array $items): array
    {
        $clean = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $platform = (string) ($item['platform'] ?? '');
            $value = trim((string) (is_scalar($item['url'] ?? '') ? ($item['url'] ?? '') : ''));
            if ($value === '') {
                continue;
            }
            if (!SocialIcons::exists($platform)) {
                throw ValidationException::single('items', 'Platform media sosial tidak dikenal.');
            }
            $clean[] = ['platform' => $platform, 'url' => $this->socialUrl($platform, $value)];
        }
        if ($clean === []) {
            throw ValidationException::single('items', 'Tambahkan minimal satu akun media sosial.');
        }
        if (count($clean) > self::MAX_SOCIALS) {
            throw ValidationException::single('items', 'Maksimal ' . self::MAX_SOCIALS . ' akun.');
        }
        return $clean;
    }

    private function socialUrl(string $platform, string $value): string
    {
        $digits = preg_replace('/[\s\-().]/', '', preg_replace('/^(mailto|tel):/i', '', $value));
        if ($platform === 'email') {
            $email = preg_replace('/^mailto:/i', '', $value);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw ValidationException::single('items', 'Email tidak valid.');
            }
            return 'mailto:' . $email;
        }
        if (in_array($platform, ['phone', 'whatsapp'], true) && preg_match('/^\+?\d{8,16}$/', $digits)) {
            if ($platform === 'phone') {
                return 'tel:' . $digits;
            }
            $number = ltrim($digits, '+');
            // Indonesian numbers written as 08xx.
            return 'https://wa.me/' . ($number[0] === '0' ? '62' . substr($number, 1) : $number);
        }
        if ($platform === 'phone') {
            throw ValidationException::single('items', 'Nomor telepon tidak valid.');
        }
        if (isset(self::HANDLE_URLS[$platform]) && preg_match('/^@?([A-Za-z0-9._]{2,40})$/', $value, $match) && !preg_match('/\.(com|id|me|net|co)$/i', $value)) {
            return self::HANDLE_URLS[$platform] . $match[1];
        }
        return $this->app->get(LinkService::class)->checkDestination($value, 'items');
    }

    /** @return array{provider: string, embed_url: string}|null */
    public static function embedFor(string $url): ?array
    {
        if (preg_match('#^(?:https?://)?(?:www\.|m\.|music\.)?(?:youtube\.com/(?:watch\?(?:[^\#]*&)?v=|shorts/|embed/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})(?:[?&\#/]|$)#i', $url, $match)) {
            return ['provider' => 'youtube', 'embed_url' => 'https://www.youtube-nocookie.com/embed/' . $match[1]];
        }
        if (preg_match('#^(?:https?://)?(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d{5,12})(?:[?&\#/]|$)#i', $url, $match)) {
            return ['provider' => 'vimeo', 'embed_url' => 'https://player.vimeo.com/video/' . $match[1]];
        }
        if (preg_match('#^(?:https?://)?open\.spotify\.com/(?:intl-[a-z-]+/)?(?:embed/)?(track|album|playlist|episode|show|artist)/([A-Za-z0-9]{10,30})(?:[?\#/]|$)#i', $url, $match)) {
            return ['provider' => 'spotify', 'embed_url' => 'https://open.spotify.com/embed/' . strtolower($match[1]) . '/' . $match[2]];
        }
        return null;
    }

    private function text(array $input, string $key, int $max, string $label): string
    {
        $value = $input[$key] ?? '';
        $value = trim(str_replace("\r\n", "\n", is_scalar($value) ? (string) $value : ''));
        if (mb_strlen($value) > $max) {
            throw ValidationException::single($key, $label . ' maksimal ' . $max . ' karakter.');
        }
        return $value;
    }

    private function toBool($value): int
    {
        return in_array($value, [true, 1, '1', 'on', 'true', 'yes'], true) ? 1 : 0;
    }

    /** Public representation for the API. */
    public function present(array $page, bool $withBlocks = false): array
    {
        $result = [
            'id' => (int) $page['id'],
            'slug' => $page['slug'],
            'url' => absolute_url('/' . $page['slug']),
            'display_name' => $page['display_name'],
            'bio' => $page['bio'],
            'avatar_url' => $page['avatar_path'] ? absolute_url('/media/' . $page['avatar_path']) : null,
            'theme' => $page['theme'],
            'accent_color' => $page['accent_color'],
            'button_style' => $page['button_style'],
            'background' => $page['background'],
            'is_published' => (bool) $page['is_published'],
            'show_branding' => (bool) $page['show_branding'],
            'seo_title' => $page['seo_title'],
            'seo_description' => $page['seo_description'],
            'views' => (int) $page['view_count'],
            'created_at' => iso_utc($page['created_at']),
            'updated_at' => iso_utc($page['updated_at']),
        ];
        if ($withBlocks) {
            $result['blocks'] = array_map([$this, 'presentBlock'], $this->model(BioBlock::class)->listForPage((int) $page['id']));
        }
        return $result;
    }

    public function presentBlock(array $block): array
    {
        $data = BioBlock::data($block);
        return [
            'id' => (int) $block['id'],
            'type' => $block['type'],
            'title' => $block['title'],
            'url' => $block['url'],
            'link_id' => $block['link_id'] === null ? null : (int) $block['link_id'],
            'image_url' => $block['image_path'] ? absolute_url('/media/' . $block['image_path']) : null,
            'price' => $block['price'] === null ? null : (float) $block['price'],
            'marketplace' => $block['marketplace'],
            'cta_label' => $block['cta_label'],
            'text' => $data['text'] ?? null,
            'items' => $data['items'] ?? null,
            'position' => (int) $block['position'],
            'is_active' => (bool) $block['is_active'],
            'clicks' => (int) $block['click_count'],
        ];
    }
}
