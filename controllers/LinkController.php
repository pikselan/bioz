<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Models\Link;
use Bioz\Services\AnalyticsService;
use Bioz\Services\LinkService;
use Bioz\Services\PlanService;

final class LinkController extends Controller
{
    const PER_PAGE = 20;

    private function links(): LinkService
    {
        return $this->app->get(LinkService::class);
    }

    private function plan(): array
    {
        return $this->app->get(PlanService::class)->effectivePlan($this->workspaceId());
    }

    private function findLink(string $id): array
    {
        $link = $this->app->get(Link::class)->findOwned((int) $id, $this->workspaceId());
        if ($link === null) {
            throw new HttpException(404, 'Shortlink tidak ditemukan.');
        }
        return $link;
    }

    public function index(Request $request): Response
    {
        $filters = [];
        foreach (['q', 'status', 'kind', 'sort'] as $key) {
            $filters[$key] = mb_substr($request->query($key), 0, 100);
        }
        $page = max(1, (int) $request->query('page', '1'));
        $links = $this->app->get(Link::class);
        $result = $links->search($this->workspaceId(), $filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE);

        return $this->view('links/index', [
            'title' => 'Shortlink',
            'section' => 'links',
            'links' => $result['rows'],
            'total' => $result['total'],
            'filters' => $filters,
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / self::PER_PAGE)),
            'used' => $links->countActive($this->workspaceId()),
            'plan' => $this->plan(),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorizeEdit();
        return $this->view('links/form', [
            'title' => 'Buat shortlink',
            'section' => 'links',
            'link' => null,
            'plan' => $this->plan(),
        ]);
    }

    public function store(Request $request): Response
    {
        $this->authorizeEdit();
        $this->app->rateLimiter()->enforce('link-create:' . $this->workspaceId(), 300, 3600);
        $link = $this->links()->create($this->workspace(), (int) $this->user()['id'], $this->formInput($request));
        return $this->redirect('/dashboard/links/' . $link['id'], 'success', 'Shortlink dibuat.');
    }

    public function show(Request $request, string $id): Response
    {
        $link = $this->findLink($id);
        $plan = $this->plan();
        $analytics = $this->app->get(AnalyticsService::class);
        $days = $analytics->clampDays($plan, 30);

        return $this->view('links/show', [
            'title' => $link['title'] !== '' ? $link['title'] : '/' . $link['slug'],
            'section' => 'links',
            'link' => $link,
            'shortUrl' => $this->links()->shortUrl($link),
            'summary' => $analytics->summary($this->workspaceId(), $days, ['link_id' => (int) $link['id']]),
        ]);
    }

    public function edit(Request $request, string $id): Response
    {
        $this->authorizeEdit();
        $link = $this->findLink($id);
        return $this->view('links/form', [
            'title' => 'Ubah /' . $link['slug'],
            'section' => 'links',
            'link' => $link,
            'plan' => $this->plan(),
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        $this->authorizeEdit();
        $link = $this->findLink($id);
        $link = $this->links()->update($this->workspace(), $link, $this->formInput($request));
        return $this->redirect('/dashboard/links/' . $link['id'], 'success', 'Perubahan disimpan.');
    }

    public function toggle(Request $request, string $id): Response
    {
        $this->authorizeEdit();
        $link = $this->findLink($id);
        $this->links()->update($this->workspace(), $link, ['is_active' => !$link['is_active']]);
        return $this->back($request, '/dashboard/links', 'success', $link['is_active'] ? 'Shortlink dinonaktifkan.' : 'Shortlink diaktifkan.');
    }

    public function destroy(Request $request, string $id): Response
    {
        $this->authorizeEdit();
        $this->links()->delete($this->findLink($id));
        return $this->redirect('/dashboard/links', 'success', 'Shortlink dihapus.');
    }

    private function formInput(Request $request): array
    {
        $input = [];
        $fields = ['url', 'alias', 'title', 'kind', 'redirect_type', 'expires_at', 'expired_url', 'product_name', 'product_price',
            'marketplace', 'sub_id', 'sub_id_param', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'disclosure_text'];
        foreach ($fields as $field) {
            if ($request->has($field)) {
                $input[$field] = $request->input($field);
            }
        }
        $input['password'] = $request->secret('password');
        $input['is_active'] = $request->boolean('is_active');
        $input['show_interstitial'] = $request->boolean('show_interstitial');
        $input['remove_password'] = $request->boolean('remove_password');

        $types = $request->raw('route_type');
        if (is_array($types)) {
            $values = (array) $request->raw('route_value');
            $urls = (array) $request->raw('route_url');
            $rules = [];
            foreach ($types as $i => $type) {
                $rules[] = [
                    'type' => is_scalar($type) ? (string) $type : '',
                    'value' => is_scalar($values[$i] ?? '') ? (string) ($values[$i] ?? '') : '',
                    'url' => is_scalar($urls[$i] ?? '') ? (string) ($urls[$i] ?? '') : '',
                ];
            }
            $input['routing_rules'] = $rules;
        }
        return $input;
    }
}
