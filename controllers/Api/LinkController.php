<?php

declare(strict_types=1);

namespace Bioz\Controllers\Api;

use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Core\ValidationException;
use Bioz\Models\Link;
use Bioz\Services\LinkService;

final class LinkController extends ApiController
{
    const FIELDS = [
        'url' => 's', 'alias' => 's', 'title' => 's', 'kind' => 's', 'redirect_type' => 's', 'is_active' => 'b',
        'expires_at' => 's', 'expired_url' => 's', 'password' => 's', 'remove_password' => 'b',
        'product_name' => 's', 'product_price' => 'p', 'marketplace' => 's', 'sub_id' => 's', 'sub_id_param' => 's',
        'utm_source' => 's', 'utm_medium' => 's', 'utm_campaign' => 's', 'utm_term' => 's', 'utm_content' => 's',
        'show_interstitial' => 'b', 'disclosure_text' => 's', 'routing_rules' => 'a',
    ];

    private function links(): LinkService
    {
        return $this->app->get(LinkService::class);
    }

    private function find(string $id): array
    {
        $link = $this->app->get(Link::class)->findOwned((int) $id, $this->workspaceId());
        if ($link === null) {
            throw new HttpException(404, 'Shortlink tidak ditemukan.');
        }
        return $link;
    }

    private function input(Request $request): array
    {
        $input = $this->body($request, self::FIELDS);
        if (isset($input['kind']) && !in_array($input['kind'], ['standard', 'affiliate'], true)) {
            throw ValidationException::single('kind', 'kind harus "standard" atau "affiliate".');
        }
        if (isset($input['routing_rules'])) {
            $this->requireTextObjects($input['routing_rules'], 'routing_rules');
        }
        return $input;
    }

    public function index(Request $request): Response
    {
        list($page, $perPage) = $this->paging($request);
        $filters = [];
        foreach (['q', 'status', 'kind', 'sort'] as $key) {
            $filters[$key] = mb_substr($request->query($key), 0, 100);
        }
        $result = $this->app->get(Link::class)->search($this->workspaceId(), $filters, $perPage, ($page - 1) * $perPage);
        return $this->paginated(array_map([$this->links(), 'present'], $result['rows']), $result['total'], $page, $perPage);
    }

    public function show(Request $request, string $id): Response
    {
        return $this->data($this->links()->present($this->find($id)));
    }

    public function store(Request $request): Response
    {
        $this->app->rateLimiter()->enforce('link-create:' . $this->workspaceId(), 300, 3600);
        $link = $this->links()->create($this->workspace(), (int) $this->user()['id'], $this->input($request));
        $response = $this->data($this->links()->present($link), 201);
        return $response->header('Location', '/api/v1/links/' . $link['id']);
    }

    public function update(Request $request, string $id): Response
    {
        $link = $this->find($id);
        $link = $this->links()->update($this->workspace(), $link, $this->input($request));
        return $this->data($this->links()->present($link));
    }

    public function destroy(Request $request, string $id): Response
    {
        $this->links()->delete($this->find($id));
        return Response::noContent();
    }
}
