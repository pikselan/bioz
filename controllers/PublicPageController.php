<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Core\UrlGuard;
use Bioz\Models\BioBlock;
use Bioz\Models\BioPage;
use Bioz\Models\BlockedDomain;
use Bioz\Models\Link;
use Bioz\Models\Workspace;
use Bioz\Services\AnalyticsService;
use Bioz\Services\PlanService;

/**
 * Public bio pages. Never starts a session: visitors get no cookie and the
 * page stays fast and cacheable.
 */
final class PublicPageController extends Controller
{
    public function render(Request $request, array $page): Response
    {
        if (!$this->isServable($page)) {
            return $this->unavailable('Halaman ini ditangguhkan', 'Halaman dinonaktifkan oleh tim Bioz karena melanggar ketentuan layanan.');
        }
        if (!$page['is_published']) {
            throw new HttpException(404, 'Halaman tidak ditemukan.');
        }
        $this->app->get(AnalyticsService::class)->track($request, 'view', [
            'workspace_id' => (int) $page['workspace_id'],
            'page_id' => (int) $page['id'],
        ]);
        return $this->renderPage($page, false);
    }

    /** /b/{id}: a tracked click on a button that points straight at a URL. */
    public function click(Request $request, string $id): Response
    {
        $block = $this->app->get(BioBlock::class)->find((int) $id);
        $page = $block === null ? null : $this->app->get(BioPage::class)->findLive((int) $block['page_id']);
        $domain = $this->app->customDomain();
        if ($page === null || !$block['is_active'] || !$page['is_published'] || !$this->isServable($page)
            || ($domain !== null && (!$domain['active'] || (int) $domain['workspace_id'] !== (int) $page['workspace_id']))) {
            throw new HttpException(404, 'Tautan tidak ditemukan.');
        }

        $link = $this->linkFor($block);
        if ($link !== null && $link['suspended_at'] !== null) {
            throw new HttpException(404, 'Tautan tidak ditemukan.');
        }
        if ($link !== null && $link['deleted_at'] === null) {
            return $this->redirectTo('/' . $link['slug'] . '?b=' . (int) $block['id']);
        }

        if ($block['type'] === 'social') {
            $items = BioBlock::data($block)['items'] ?? [];
            $url = $items[(int) $request->query('i')]['url'] ?? '';
        } else {
            $url = in_array($block['type'], ['link', 'product', 'announcement'], true) ? (string) $block['url'] : '';
        }
        if (!preg_match('#^https?://#i', (string) $url)) {
            throw new HttpException(404, 'Tautan tidak ditemukan.');
        }
        if ($this->app->get(BlockedDomain::class)->match(UrlGuard::host($url)) !== null) {
            return $this->unavailable('Tautan diblokir', 'Domain tujuan dilaporkan berbahaya.');
        }
        $this->app->get(AnalyticsService::class)->track($request, 'click', [
            'workspace_id' => (int) $page['workspace_id'],
            'page_id' => (int) $page['id'],
            'block_id' => (int) $block['id'],
        ]);
        return $this->redirectTo($url);
    }

    /** The preview shows drafts too, links directly, and records nothing. */
    public function renderPage(array $page, bool $preview): Response
    {
        $plan = $this->app->get(PlanService::class)->effectivePlan((int) $page['workspace_id']);
        $affiliate = false;
        $items = [];
        foreach ($this->app->get(BioBlock::class)->listForPage((int) $page['id'], true) as $block) {
            $item = $this->presentBlock($block, $preview);
            if ($item === null) {
                continue;
            }
            $affiliate = $affiliate || $item['affiliate'];
            $items[] = $item;
        }

        $domain = $this->app->customDomain();
        $url = $domain !== null ? 'https://' . $domain['domain'] . '/' . $page['slug'] : absolute_url('/' . $page['slug']);
        $description = $page['seo_description'] ?: ($page['bio'] !== '' ? str_limit(str_replace("\n", ' ', $page['bio']), 160) : 'Semua tautan ' . $page['display_name'] . ' dalam satu halaman.');
        $body = $this->app->view()->render('public/bio', [
            'title' => $page['seo_title'] ?: $page['display_name'],
            'description' => $description,
            'page' => $page,
            'url' => $url,
            'image' => $page['avatar_path'] ? absolute_url('/media/' . $page['avatar_path']) : null,
            'items' => $items,
            'affiliate' => $affiliate,
            'preview' => $preview,
            // A lapsed plan brings the Bioz label back.
            'showBranding' => $page['show_branding'] || !$plan['feature_remove_branding'],
        ], 'bio');

        $response = Response::html($body);
        if ($preview || !$page['is_published']) {
            $response->header('X-Robots-Tag', 'noindex');
        }
        return $response;
    }

    private function isServable(array $page): bool
    {
        $workspace = $this->app->get(Workspace::class)->find((int) $page['workspace_id']);
        return $workspace !== null && $workspace['status'] === 'active' && $page['suspended_at'] === null;
    }

    private function linkFor(array $block): ?array
    {
        return $block['link_id'] === null ? null : $this->app->get(Link::class)->find((int) $block['link_id']);
    }

    /** @return array|null view model, or null when the block should not be shown */
    private function presentBlock(array $block, bool $preview): ?array
    {
        $data = BioBlock::data($block);
        $item = [
            'id' => (int) $block['id'],
            'type' => $block['type'],
            'title' => $block['title'],
            'text' => (string) ($data['text'] ?? ''),
            'image' => $block['image_path'] ? '/media/' . $block['image_path'] : null,
            'price' => $block['price'] === null ? null : format_idr($block['price']),
            'marketplace' => $block['marketplace'],
            'cta' => $block['cta_label'],
            'href' => null,
            'affiliate' => $block['type'] === 'product',
        ];

        if (in_array($block['type'], ['link', 'product', 'announcement'], true)) {
            $link = $this->linkFor($block);
            if ($link !== null && $link['suspended_at'] !== null) {
                return null;
            }
            if ($link !== null && $link['deleted_at'] === null) {
                $item['affiliate'] = $item['affiliate'] || $link['kind'] === 'affiliate';
                $item['href'] = $preview ? $link['destination_url'] : '/' . $link['slug'] . '?b=' . $item['id'];
            } elseif ($block['url'] !== null) {
                $item['href'] = $preview ? $block['url'] : '/b/' . $item['id'];
            }
            if ($item['href'] === null && $block['type'] !== 'announcement') {
                return null;
            }
        }

        if ($block['type'] === 'social') {
            $item['socials'] = [];
            foreach ($data['items'] ?? [] as $index => $social) {
                $direct = $preview || !preg_match('#^https?://#i', $social['url']);
                $item['socials'][] = [
                    'platform' => $social['platform'],
                    'href' => $direct ? $social['url'] : '/b/' . $item['id'] . '?i=' . (int) $index,
                ];
            }
            if ($item['socials'] === []) {
                return null;
            }
        }

        if ($block['type'] === 'embed') {
            if (empty($data['embed_url'])) {
                return null;
            }
            $item['embed_url'] = $data['embed_url'];
            $item['provider'] = $data['provider'] ?? '';
        }
        return $item;
    }

    private function redirectTo(string $url): Response
    {
        $response = Response::redirect($url, 302);
        $response->header('Cache-Control', 'no-store');
        return $response;
    }

    private function unavailable(string $heading, string $text): Response
    {
        $body = $this->app->view()->render('public/unavailable', ['title' => $heading, 'heading' => $heading, 'text' => $text], 'minimal');
        return Response::html($body, 410)->header('X-Robots-Tag', 'noindex');
    }
}
