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
    const IMAGE_TYPES = ['link', 'product', 'recipe'];
    const MAX_SCHEDULE_ROWS = 14;
    const MAX_FAQ_ROWS = 10;

    /** Icons offered for link and WhatsApp buttons. */
    const LINK_ICONS = [
        'globe' => 'Situs web', 'book-open' => 'Materi / buku', 'graduation-cap' => 'Kelas', 'file-text' => 'Dokumen',
        'download' => 'Unduh', 'calendar-days' => 'Jadwal', 'video' => 'Video', 'music' => 'Musik', 'mic' => 'Podcast',
        'gamepad-2' => 'Game', 'utensils' => 'Makanan', 'shopping-bag' => 'Belanja', 'gift' => 'Hadiah',
        'camera' => 'Foto', 'briefcase' => 'Portofolio', 'code' => 'Kode', 'users' => 'Komunitas',
        'mail' => 'Email', 'phone' => 'Telepon', 'map-pin' => 'Lokasi', 'heart' => 'Dukungan', 'star' => 'Unggulan',
    ];

    const TITLE_REQUIRED = [
        'link' => 'Judul tombol wajib diisi.', 'whatsapp' => 'Teks tombol wajib diisi.', 'product' => 'Nama produk wajib diisi.',
        'announcement' => 'Judul wajib diisi.', 'recipe' => 'Nama resep wajib diisi.', 'code' => 'Label kode wajib diisi.',
    ];

    /** Profile handles accepted for these platforms, e.g. "@namaku". */
    const HANDLE_URLS = [
        'instagram' => 'https://instagram.com/',
        'tiktok' => 'https://www.tiktok.com/@',
        'x' => 'https://x.com/',
        'threads' => 'https://www.threads.net/@',
        'youtube' => 'https://www.youtube.com/@',
        'telegram' => 'https://t.me/',
        'facebook' => 'https://www.facebook.com/',
        'twitch' => 'https://www.twitch.tv/',
        'github' => 'https://github.com/',
        'linkedin' => 'https://www.linkedin.com/in/',
        'pinterest' => 'https://www.pinterest.com/',
        'shopee' => 'https://shopee.co.id/',
        'tokopedia' => 'https://www.tokopedia.com/',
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

    /**
     * A page pre-filled for one audience (config/personas.php). The sample
     * blocks start hidden, so nothing half-finished is ever published.
     */
    public function createFromTemplate(array $workspace, int $userId, array $input, array $template, ?UploadedFile $avatar = null): array
    {
        $input += $template['theme'] + ['is_indexable' => $template['indexable'] ?? true];
        $page = $this->createPage($workspace, $userId, $input, $avatar);
        $plan = $this->model(PlanService::class)->effectivePlan((int) $workspace['id']);
        $limit = $plan['max_blocks_per_page'];
        $blocks = $this->model(BioBlock::class);
        foreach (array_values($template['blocks']) as $index => $sample) {
            if ($limit !== null && $index >= (int) $limit) {
                break;
            }
            $blocks->create($this->sampleBlock($sample, !empty($plan['feature_product_blocks'])) + [
                'page_id' => (int) $page['id'],
                'workspace_id' => (int) $workspace['id'],
                'position' => $index + 1,
                'is_active' => 0,
                'created_at' => now_utc(),
                'updated_at' => now_utc(),
            ]);
        }
        return $page;
    }

    /** Column values of a template block (also used to render example pages). */
    public function sampleBlock(array $sample, bool $products = true): array
    {
        $type = $sample['type'] === 'product' && !$products ? 'link' : $sample['type'];
        $meta = ['sample' => true];
        foreach (['text', 'servings', 'minutes', 'ingredients', 'steps', 'code', 'message', 'icon', 'affiliate', 'items'] as $key) {
            if (isset($sample[$key])) {
                $meta[$key] = $sample[$key];
            }
        }
        if (isset($sample['platforms'])) {
            $meta['items'] = array_map(static function ($platform) {
                return ['platform' => $platform, 'url' => ''];
            }, $sample['platforms']);
        }
        return [
            'type' => $type,
            'title' => $sample['title'] ?? '',
            'price' => $type === 'product' ? ($sample['price'] ?? null) : null,
            'cta_label' => $type === 'product' ? ($sample['cta'] ?? null) : null,
            'data' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
    }

    /** View models of a persona's example blocks, for its landing page. */
    public function exampleItems(array $persona): array
    {
        $items = [];
        foreach ($persona['blocks'] as $index => $sample) {
            $block = $this->sampleBlock($sample) + [
                'id' => $index + 1, 'url' => null, 'link_id' => null, 'image_path' => null, 'marketplace' => '', 'is_active' => 0,
            ];
            $item = $this->viewItem($block, 'example');
            if ($item !== null) {
                $items[] = $item;
            }
        }
        return $items;
    }

    /**
     * View model of a block for the public page ("public"), the editor preview
     * ("preview") and example pages ("example"). Null when nothing should show.
     * Unedited template blocks stay visible outside the public page, marked
     * as samples, so a new page does not look empty while being filled in.
     */
    public function viewItem(array $block, string $mode): ?array
    {
        $data = BioBlock::data($block);
        $type = $block['type'];
        $sample = !empty($data['sample']) && ($mode === 'example' || ($mode === 'preview' && !$block['is_active']));
        $item = [
            'id' => (int) $block['id'],
            'type' => $type,
            'title' => (string) $block['title'],
            'text' => (string) ($data['text'] ?? ''),
            'image' => $block['image_path'] ? '/media/' . $block['image_path'] : null,
            'icon' => isset(self::LINK_ICONS[$data['icon'] ?? '']) ? $data['icon'] : null,
            'price' => $block['price'] === null ? null : format_idr($block['price']),
            'marketplace' => (string) $block['marketplace'],
            'cta' => $block['cta_label'] ?? null,
            'href' => null,
            'affiliate' => $type === 'product' && ($data['affiliate'] ?? true),
            'sample' => $sample,
        ];

        if (in_array($type, BioBlock::CLICKABLE, true)) {
            $link = empty($block['link_id']) ? null : $this->model(Link::class)->find((int) $block['link_id']);
            if ($link !== null && $link['suspended_at'] !== null) {
                return null;
            }
            if ($link !== null && $link['deleted_at'] === null) {
                $item['affiliate'] = $item['affiliate'] || $link['kind'] === 'affiliate';
                $item['href'] = $mode === 'public' ? '/' . $link['slug'] . '?b=' . $item['id'] : $link['destination_url'];
            } elseif (!empty($block['url'])) {
                $item['href'] = $mode === 'public' ? '/b/' . $item['id'] : $block['url'];
            }
            if ($item['href'] === null && !$sample && in_array($type, ['link', 'product', 'whatsapp'], true)) {
                return null;
            }
        }

        switch ($type) {
            case 'social':
                $item['socials'] = [];
                foreach ($data['items'] ?? [] as $index => $social) {
                    $url = (string) ($social['url'] ?? '');
                    if ($url === '' && !$sample) {
                        continue;
                    }
                    $direct = $mode !== 'public' || !preg_match('#^https?://#i', $url);
                    $item['socials'][] = [
                        'platform' => $social['platform'],
                        'url' => $url,
                        'href' => $url === '' ? null : ($direct ? $url : '/b/' . $item['id'] . '?i=' . (int) $index),
                    ];
                }
                return $item['socials'] === [] ? null : $item;

            case 'schedule':
            case 'faq':
                $item['rows'] = $data['items'] ?? [];
                return $item['rows'] === [] ? null : $item;

            case 'recipe':
                $item['servings'] = (string) ($data['servings'] ?? '');
                $item['minutes'] = (int) ($data['minutes'] ?? 0);
                $item['ingredients'] = $data['ingredients'] ?? [];
                $item['steps'] = $data['steps'] ?? [];
                return $item;

            case 'code':
                $item['code'] = (string) ($data['code'] ?? '');
                return $item['code'] === '' ? null : $item;

            case 'embed':
                $item['embed_url'] = $data['embed_url'] ?? null;
                $item['provider'] = $data['provider'] ?? '';
                return $item['embed_url'] === null && !$sample ? null : $item;
        }
        return $item;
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
        if ($image !== null && in_array($type, self::IMAGE_TYPES, true)) {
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
        if ($image !== null && in_array($block['type'], self::IMAGE_TYPES, true)) {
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
        if (array_key_exists('is_indexable', $input)) {
            $data['is_indexable'] = $this->toBool($input['is_indexable']);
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
        $meta = $old;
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
        if (isset(self::TITLE_REQUIRED[$type]) && $title === '') {
            throw ValidationException::single('title', self::TITLE_REQUIRED[$type]);
        }

        if (in_array($type, ['link', 'product', 'announcement', 'recipe', 'code'], true) && $has('url')) {
            $url = trim((string) ($input['url'] ?? ''));
            $data['url'] = $url === '' ? null : $links->checkDestination($url, 'url');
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

        if (in_array($type, ['link', 'whatsapp'], true) && array_key_exists('icon', $input)) {
            $icon = (string) $input['icon'];
            if ($icon !== '' && !isset(self::LINK_ICONS[$icon])) {
                throw ValidationException::single('icon', 'Ikon tidak dikenal.');
            }
            $meta['icon'] = $icon;
        }

        switch ($type) {
            case 'product':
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
                // Own products carry no commission note.
                if ($has('affiliate')) {
                    $meta['affiliate'] = array_key_exists('affiliate', $input) ? $this->toBool($input['affiliate']) : 1;
                }
                break;

            case 'whatsapp':
                if ($has('phone') || $has('message')) {
                    $phone = $has('phone') ? trim((string) ($input['phone'] ?? '')) : (string) ($old['phone'] ?? '');
                    $digits = preg_replace('/[\s\-().]/', '', $phone);
                    if (!preg_match('/^\+?\d{8,16}$/', $digits)) {
                        throw ValidationException::single('phone', 'Nomor WhatsApp tidak valid. Contoh: 081234567890');
                    }
                    $number = self::internationalNumber($digits);
                    $message = $has('message') ? $this->text($input, 'message', 300, 'Pesan') : (string) ($old['message'] ?? '');
                    $meta['phone'] = $number;
                    $meta['message'] = $message;
                    $data['url'] = 'https://wa.me/' . $number . ($message === '' ? '' : '?text=' . rawurlencode($message));
                }
                if (($data['is_active'] ?? 0) && !isset($data['url']) && empty($block['url'])) {
                    throw ValidationException::single('phone', 'Isi nomor WhatsApp dulu.');
                }
                break;

            case 'profile':
            case 'announcement':
                if ($has('text')) {
                    $meta['text'] = $this->text($input, 'text', 1000, 'Teks');
                    if ($type === 'profile' && $meta['text'] === '' && $title === '') {
                        throw ValidationException::single('text', 'Isi judul atau teks.');
                    }
                }
                break;

            case 'social':
                if ($has('items')) {
                    $meta['items'] = $this->socialItems((array) ($input['items'] ?? []));
                } elseif (($data['is_active'] ?? 0) && implode('', array_column($old['items'] ?? [], 'url')) === '') {
                    throw ValidationException::single('items', 'Isi akun media sosial dulu.');
                }
                break;

            case 'schedule':
                if ($has('items')) {
                    $meta['items'] = $this->rows($input['items'] ?? [], ['when' => 60, 'what' => 150], self::MAX_SCHEDULE_ROWS, 'jadwal');
                }
                if ($has('text')) {
                    $meta['text'] = $this->text($input, 'text', 300, 'Catatan');
                }
                break;

            case 'faq':
                if ($has('items')) {
                    $meta['items'] = $this->rows($input['items'] ?? [], ['q' => 200, 'a' => 1000], self::MAX_FAQ_ROWS, 'tanya jawab');
                }
                break;

            case 'recipe':
                if ($has('text')) {
                    $meta['text'] = $this->text($input, 'text', 500, 'Deskripsi');
                }
                if ($has('servings')) {
                    $meta['servings'] = $this->text($input, 'servings', 30, 'Porsi');
                }
                if ($has('minutes')) {
                    $minutes = trim((string) ($input['minutes'] ?? ''));
                    if ($minutes !== '' && (!ctype_digit($minutes) || (int) $minutes > 10000)) {
                        throw ValidationException::single('minutes', 'Lama memasak dalam menit, contoh: 45.');
                    }
                    $meta['minutes'] = (int) $minutes;
                }
                if ($has('ingredients')) {
                    $meta['ingredients'] = $this->lines($input, 'ingredients', 40, 150, 'Bahan');
                }
                if ($has('steps')) {
                    $meta['steps'] = $this->lines($input, 'steps', 30, 400, 'Langkah');
                }
                break;

            case 'code':
                if ($has('code')) {
                    $meta['code'] = $this->text($input, 'code', 60, 'Kode');
                    if ($meta['code'] === '') {
                        throw ValidationException::single('code', 'Isi kode atau ID yang ingin dibagikan.');
                    }
                }
                if ($has('text')) {
                    $meta['text'] = $this->text($input, 'text', 200, 'Catatan');
                }
                break;

            case 'embed':
                if ($has('url') || (($data['is_active'] ?? 0) && empty($old['embed_url']))) {
                    $url = trim((string) ($input['url'] ?? ($block['url'] ?? '')));
                    $embed = self::embedFor($url);
                    if ($embed === null) {
                        throw ValidationException::single('url', $url === '' ? 'Isi tautan video atau musik dulu.' : 'Tautan YouTube, Vimeo, atau Spotify tidak dikenali.');
                    }
                    $data['url'] = $url;
                    $meta = $embed + $meta;
                }
                break;
        }

        // Saving the edit form turns a template sample into the owner's block.
        if (array_key_exists('title', $input)) {
            unset($meta['sample']);
        }
        if (isset($meta['icon']) && $meta['icon'] === '') {
            unset($meta['icon']);
        }
        if ($meta !== $old || ($block === null && $meta !== [])) {
            $data['data'] = $meta === [] ? null : json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        return $data;
    }

    /** Indonesian numbers written as 08xx become 628xx. */
    private static function internationalNumber(string $digits): string
    {
        $number = ltrim($digits, '+');
        return $number[0] === '0' ? '62' . substr($number, 1) : $number;
    }

    /**
     * Table-like input (schedule, FAQ): empty rows are skipped, half-filled ones rejected.
     *
     * @param mixed $input
     * @param array $columns name => maximum length
     */
    private function rows($input, array $columns, int $max, string $label): array
    {
        $rows = [];
        foreach (is_array($input) ? $input : [] as $item) {
            if (!is_array($item)) {
                continue;
            }
            $row = [];
            foreach ($columns as $column => $length) {
                $row[$column] = $this->text($item, $column, $length, 'Isian ' . $label);
            }
            if (implode('', $row) === '') {
                continue;
            }
            if (in_array('', $row, true)) {
                throw ValidationException::single('items', 'Lengkapi setiap baris ' . $label . '.');
            }
            $rows[] = $row;
        }
        if ($rows === []) {
            throw ValidationException::single('items', 'Tambahkan minimal satu baris ' . $label . '.');
        }
        if (count($rows) > $max) {
            throw ValidationException::single('items', 'Maksimal ' . $max . ' baris ' . $label . '.');
        }
        return $rows;
    }

    /** One entry per line; the API may also send a list. */
    private function lines(array $input, string $key, int $maxLines, int $maxLength, string $label): array
    {
        $raw = $input[$key] ?? '';
        $raw = is_array($raw) ? implode("\n", array_filter($raw, 'is_string')) : (string) $raw;
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', $raw) ?: []), 'strlen'));
        if ($lines === []) {
            throw ValidationException::single($key, $label . ' wajib diisi.');
        }
        if (count($lines) > $maxLines) {
            throw ValidationException::single($key, $label . ' maksimal ' . $maxLines . ' baris.');
        }
        foreach ($lines as $line) {
            if (mb_strlen($line) > $maxLength) {
                throw ValidationException::single($key, $label . ': satu baris maksimal ' . $maxLength . ' karakter.');
            }
        }
        return $lines;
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
            return $platform === 'phone' ? 'tel:' . $digits : 'https://wa.me/' . self::internationalNumber($digits);
        }
        if ($platform === 'phone') {
            throw ValidationException::single('items', 'Nomor telepon tidak valid.');
        }
        if (isset(self::HANDLE_URLS[$platform]) && preg_match('/^@?([A-Za-z0-9._\-]{2,40})$/', $value, $match) && !preg_match('/\.(com|id|me|net|co)$/i', $value)) {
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
            'is_indexable' => (bool) $page['is_indexable'],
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
            'icon' => $data['icon'] ?? null,
            'affiliate' => $block['type'] === 'product' ? (bool) ($data['affiliate'] ?? true) : null,
            'code' => $data['code'] ?? null,
            'phone' => $data['phone'] ?? null,
            'message' => $data['message'] ?? null,
            'servings' => $data['servings'] ?? null,
            'minutes' => $data['minutes'] ?? null,
            'ingredients' => $data['ingredients'] ?? null,
            'steps' => $data['steps'] ?? null,
            'position' => (int) $block['position'],
            'is_active' => (bool) $block['is_active'],
            'clicks' => (int) $block['click_count'],
        ];
    }
}
