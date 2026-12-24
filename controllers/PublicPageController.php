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
use Bioz\Services\BioService;
use Bioz\Services\PlanService;
use Bioz\Services\SeoService;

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

        $link = $block['link_id'] === null ? null : $this->app->get(Link::class)->find((int) $block['link_id']);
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
            $url = in_array($block['type'], BioBlock::CLICKABLE, true) ? (string) $block['url'] : '';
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
        $bio = $this->app->get(BioService::class);
        foreach ($this->app->get(BioBlock::class)->listForPage((int) $page['id'], !$preview) as $block) {
            // The preview also lists template blocks that are still hidden.
            if ($preview && !$block['is_active'] && empty(BioBlock::data($block)['sample'])) {
                continue;
            }
            $item = $bio->viewItem($block, $preview ? 'preview' : 'public');
            if ($item === null) {
                continue;
            }
            $affiliate = $affiliate || ($item['affiliate'] && !$item['sample']);
            $items[] = $item;
        }

        $seo = $this->app->get(SeoService::class);
        $url = $seo->canonicalFor($page);
        $description = $page['seo_description'] ?: ($page['bio'] !== '' ? str_limit(str_replace("\n", ' ', $page['bio']), 160) : 'Semua tautan ' . $page['display_name'] . ' dalam satu halaman.');
        $title = $page['seo_title'] ?: $page['display_name'];
        $image = $page['avatar_path'] ? absolute_url('/media/' . $page['avatar_path']) : null;
        $indexable = !$preview && $page['is_published'] && $page['is_indexable'];
        $body = $this->app->view()->render('public/bio', [
            'title' => $title,
            'description' => $description,
            'page' => $page,
            'url' => $url,
            'image' => $image,
            'noindex' => !$indexable,
            'jsonld' => $indexable ? $seo->bioPage($page, $items, $url, $title, $description, $image) : [],
            'items' => $items,
            'affiliate' => $affiliate,
            'preview' => $preview,
            // A lapsed plan brings the Bioz label back.
            'showBranding' => $page['show_branding'] || !$plan['feature_remove_branding'],
        ], 'bio');

        $response = Response::html($body);
        if (!$indexable) {
            $response->header('X-Robots-Tag', 'noindex');
        }
        return $response;
    }

    private function isServable(array $page): bool
    {
        $workspace = $this->app->get(Workspace::class)->find((int) $page['workspace_id']);
        return $workspace !== null && $workspace['status'] === 'active' && $page['suspended_at'] === null;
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
