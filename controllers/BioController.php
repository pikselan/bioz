<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Models\BioBlock;
use Bioz\Models\BioPage;
use Bioz\Models\Link;
use Bioz\Models\Persona;
use Bioz\Services\BioService;
use Bioz\Services\PlanService;

final class BioController extends Controller
{
    private function bio(): BioService
    {
        return $this->app->get(BioService::class);
    }

    private function plan(): array
    {
        return $this->app->get(PlanService::class)->effectivePlan($this->workspaceId());
    }

    private function findPage(string $id): array
    {
        $page = $this->app->get(BioPage::class)->findOwned((int) $id, $this->workspaceId());
        if ($page === null) {
            throw new HttpException(404, 'Halaman bio tidak ditemukan.');
        }
        return $page;
    }

    private function findBlock(array $page, string $id): array
    {
        $block = $this->app->get(BioBlock::class)->findOnPage((int) $id, (int) $page['id']);
        if ($block === null) {
            throw new HttpException(404, 'Blok tidak ditemukan.');
        }
        return $block;
    }

    private function editor(array $page): string
    {
        return '/dashboard/bio/' . (int) $page['id'];
    }

    public function index(Request $request): Response
    {
        return $this->view('bio/index', [
            'title' => 'Halaman Bio',
            'section' => 'bio',
            'pages' => $this->app->get(BioPage::class)->listForWorkspace($this->workspaceId()),
            'plan' => $this->plan(),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorizeEdit();
        $selected = $request->query('template', (string) ($this->user()['persona'] ?? ''));
        return $this->view('bio/create', [
            'title' => 'Buat halaman bio',
            'section' => 'bio',
            'personas' => Persona::all(),
            'selected' => Persona::find($selected) === null ? '' : $selected,
        ]);
    }

    public function store(Request $request): Response
    {
        $this->authorizeEdit();
        $this->app->rateLimiter()->enforce('bio-create:' . $this->workspaceId(), 30, 3600);
        $input = [
            'slug' => $request->input('slug'),
            'display_name' => $request->input('display_name'),
            'bio' => $request->input('bio'),
        ];
        $template = Persona::find($request->input('template'));
        $userId = (int) $this->user()['id'];
        if ($template === null) {
            $page = $this->bio()->createPage($this->workspace(), $userId, $input, $request->file('avatar'));
            return $this->redirect($this->editor($page), 'success', 'Halaman bio dibuat. Tambahkan blok pertama Anda.');
        }
        $page = $this->bio()->createFromTemplate($this->workspace(), $userId, $input, $template, $request->file('avatar'));
        return $this->redirect($this->editor($page), 'success', 'Halaman dibuat dari template ' . $template['label']
            . '. Isi blok contoh, lalu simpan untuk menampilkannya.');
    }

    public function edit(Request $request, string $id): Response
    {
        $page = $this->findPage($id);
        return $this->view('bio/edit', [
            'title' => $page['display_name'],
            'section' => 'bio',
            'page' => $page,
            'blocks' => $this->app->get(BioBlock::class)->listForPage((int) $page['id']),
            'plan' => $this->plan(),
            'scripts' => ['bio-editor.js'],
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        $this->authorizeEdit();
        $page = $this->findPage($id);
        $input = [];
        foreach (['slug', 'display_name', 'bio', 'theme', 'accent_color', 'button_style', 'background', 'seo_title', 'seo_description'] as $field) {
            if ($request->has($field)) {
                $input[$field] = $request->input($field);
            }
        }
        $input['is_published'] = $request->boolean('is_published');
        $input['is_indexable'] = $request->boolean('is_indexable');
        $input['remove_avatar'] = $request->boolean('remove_avatar');
        // The checkbox is disabled (and therefore not sent) without the feature.
        if ($this->plan()['feature_remove_branding']) {
            $input['show_branding'] = $request->boolean('show_branding');
        }
        $page = $this->bio()->updatePage($this->workspace(), $page, $input, $request->file('avatar'), (int) $this->user()['id']);
        return $this->redirect($this->editor($page), 'success', 'Perubahan disimpan.');
    }

    public function destroy(Request $request, string $id): Response
    {
        $this->authorizeEdit();
        $this->bio()->deletePage($this->findPage($id));
        return $this->redirect('/dashboard/bio', 'success', 'Halaman bio dihapus.');
    }

    public function preview(Request $request, string $id): Response
    {
        return (new PublicPageController($this->app))->renderPage($this->findPage($id), true);
    }

    public function newBlock(Request $request, string $id): Response
    {
        $this->authorizeEdit();
        $page = $this->findPage($id);
        $type = $request->query('type', 'link');
        if (!isset(BioBlock::TYPES[$type])) {
            throw new HttpException(404);
        }
        return $this->blockForm($page, null, $type);
    }

    public function storeBlock(Request $request, string $id): Response
    {
        $this->authorizeEdit();
        $page = $this->findPage($id);
        $input = $this->blockInput($request) + ['type' => $request->input('type')];
        $this->bio()->addBlock($this->workspace(), $page, $input, $request->file('image'), (int) $this->user()['id']);
        return $this->redirect($this->editor($page) . '#blocks', 'success', 'Blok ditambahkan.');
    }

    public function editBlock(Request $request, string $id, string $blockId): Response
    {
        $this->authorizeEdit();
        $page = $this->findPage($id);
        $block = $this->findBlock($page, $blockId);
        return $this->blockForm($page, $block, $block['type']);
    }

    public function updateBlock(Request $request, string $id, string $blockId): Response
    {
        $this->authorizeEdit();
        $page = $this->findPage($id);
        $block = $this->findBlock($page, $blockId);
        $input = $this->blockInput($request);
        $input['remove_image'] = $request->boolean('remove_image');
        $this->bio()->updateBlock($this->workspace(), $page, $block, $input, $request->file('image'), (int) $this->user()['id']);
        return $this->redirect($this->editor($page) . '#blocks', 'success', 'Blok disimpan.');
    }

    public function destroyBlock(Request $request, string $id, string $blockId): Response
    {
        $this->authorizeEdit();
        $page = $this->findPage($id);
        $this->bio()->deleteBlock($page, $this->findBlock($page, $blockId));
        return $this->redirect($this->editor($page) . '#blocks', 'success', 'Blok dihapus.');
    }

    public function toggleBlock(Request $request, string $id, string $blockId): Response
    {
        $this->authorizeEdit();
        $page = $this->findPage($id);
        $block = $this->findBlock($page, $blockId);
        // Never publish example content by accident: review it in the form first.
        if (!$block['is_active'] && !empty(BioBlock::data($block)['sample'])) {
            return $this->redirect($this->editor($page) . '/blocks/' . (int) $block['id'] . '/edit', 'warning',
                'Ini blok contoh. Ganti isinya, lalu simpan untuk menampilkannya.');
        }
        $this->bio()->updateBlock($this->workspace(), $page, $block, ['is_active' => !$block['is_active']]);
        return $this->redirect($this->editor($page) . '#blocks', 'success', $block['is_active'] ? 'Blok disembunyikan.' : 'Blok ditampilkan.');
    }

    public function moveBlock(Request $request, string $id, string $blockId): Response
    {
        $this->authorizeEdit();
        $page = $this->findPage($id);
        $direction = $request->input('direction') === 'up' ? 'up' : 'down';
        $this->bio()->moveBlock($page, $this->findBlock($page, $blockId), $direction);
        return $this->redirect($this->editor($page) . '#blocks');
    }

    /** Drag and drop: JSON {"order": [blockId, ...]}. */
    public function reorder(Request $request, string $id): Response
    {
        $this->authorizeEdit();
        $page = $this->findPage($id);
        $this->bio()->reorder($page, (array) $request->raw('order'));
        return Response::json(['ok' => true]);
    }

    private function blockForm(array $page, ?array $block, string $type): Response
    {
        return $this->view('bio/block', [
            'title' => ($block === null ? 'Tambah: ' : 'Ubah: ') . BioBlock::TYPES[$type],
            'section' => 'bio',
            'page' => $page,
            'block' => $block,
            'type' => $type,
            'plan' => $this->plan(),
            'links' => in_array($type, ['link', 'product'], true) ? $this->app->get(Link::class)->options($this->workspaceId()) : [],
        ]);
    }

    private function blockInput(Request $request): array
    {
        $input = [];
        $fields = ['title', 'url', 'link_id', 'price', 'marketplace', 'cta_label', 'text', 'icon', 'affiliate',
            'phone', 'message', 'code', 'servings', 'minutes', 'ingredients', 'steps'];
        foreach ($fields as $field) {
            if ($request->has($field)) {
                $input[$field] = $request->input($field);
            }
        }
        if ($request->has('items')) {
            $input['items'] = (array) $request->raw('items');
        }
        $input['is_active'] = $request->boolean('is_active');
        return $input;
    }
}
