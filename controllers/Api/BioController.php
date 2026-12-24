<?php

declare(strict_types=1);

namespace Bioz\Controllers\Api;

use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Core\ValidationException;
use Bioz\Models\BioBlock;
use Bioz\Models\BioPage;
use Bioz\Services\BioService;

/** Bio pages and blocks. Images are uploaded from the dashboard. */
final class BioController extends ApiController
{
    const PAGE_FIELDS = [
        'slug' => 's', 'display_name' => 's', 'bio' => 's', 'theme' => 's', 'accent_color' => 's', 'button_style' => 's',
        'background' => 's', 'is_published' => 'b', 'is_indexable' => 'b', 'show_branding' => 'b', 'seo_title' => 's', 'seo_description' => 's',
    ];

    const BLOCK_FIELDS = [
        'title' => 's', 'url' => 's', 'link_id' => 'i', 'price' => 'p', 'marketplace' => 's', 'cta_label' => 's',
        'text' => 's', 'items' => 'a', 'is_active' => 'b', 'icon' => 's', 'affiliate' => 'b', 'phone' => 's', 'message' => 's',
        'code' => 's', 'servings' => 's', 'minutes' => 'i', 'ingredients' => 'a', 'steps' => 'a',
    ];

    private function bio(): BioService
    {
        return $this->app->get(BioService::class);
    }

    private function find(string $id): array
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

    private function blockInput(Request $request, array $fields): array
    {
        $input = $this->body($request, $fields);
        if (isset($input['items'])) {
            $this->requireTextObjects($input['items'], 'items');
        }
        return $input;
    }

    public function index(Request $request): Response
    {
        list($page, $perPage) = $this->paging($request);
        $pages = $this->app->get(BioPage::class)->listForWorkspace($this->workspaceId());
        $slice = array_slice($pages, ($page - 1) * $perPage, $perPage);
        return $this->paginated(array_map(function ($row) {
            return $this->bio()->present($row);
        }, $slice), count($pages), $page, $perPage);
    }

    public function show(Request $request, string $id): Response
    {
        return $this->data($this->bio()->present($this->find($id), true));
    }

    public function store(Request $request): Response
    {
        $this->app->rateLimiter()->enforce('bio-create:' . $this->workspaceId(), 30, 3600);
        $page = $this->bio()->createPage($this->workspace(), (int) $this->user()['id'], $this->body($request, self::PAGE_FIELDS));
        return $this->data($this->bio()->present($page, true), 201)->header('Location', '/api/v1/bio-pages/' . $page['id']);
    }

    public function update(Request $request, string $id): Response
    {
        $page = $this->find($id);
        $page = $this->bio()->updatePage($this->workspace(), $page, $this->body($request, self::PAGE_FIELDS));
        return $this->data($this->bio()->present($page, true));
    }

    public function destroy(Request $request, string $id): Response
    {
        $this->bio()->deletePage($this->find($id));
        return Response::noContent();
    }

    public function storeBlock(Request $request, string $id): Response
    {
        $page = $this->find($id);
        $input = $this->blockInput($request, self::BLOCK_FIELDS + ['type' => 's']);
        $block = $this->bio()->addBlock($this->workspace(), $page, $input);
        return $this->data($this->bio()->presentBlock($block), 201);
    }

    public function updateBlock(Request $request, string $id, string $blockId): Response
    {
        $page = $this->find($id);
        $block = $this->findBlock($page, $blockId);
        $block = $this->bio()->updateBlock($this->workspace(), $page, $block, $this->blockInput($request, self::BLOCK_FIELDS));
        return $this->data($this->bio()->presentBlock($block));
    }

    public function destroyBlock(Request $request, string $id, string $blockId): Response
    {
        $page = $this->find($id);
        $this->bio()->deleteBlock($page, $this->findBlock($page, $blockId));
        return Response::noContent();
    }

    /** Body: {"block_ids": [3, 1, 2]} listing every block of the page. */
    public function reorder(Request $request, string $id): Response
    {
        $page = $this->find($id);
        $input = $this->body($request, ['block_ids' => 'a']);
        $ids = $input['block_ids'] ?? [];
        if ($ids === [] || array_filter($ids, 'is_int') !== $ids) {
            throw ValidationException::single('block_ids', 'Isi daftar ID blok (angka).');
        }
        $this->bio()->reorder($page, $ids);
        return $this->data($this->bio()->present($this->find($id), true));
    }
}
