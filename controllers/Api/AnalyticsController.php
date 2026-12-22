<?php

declare(strict_types=1);

namespace Bioz\Controllers\Api;

use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Models\BioPage;
use Bioz\Models\Link;
use Bioz\Services\AnalyticsService;
use Bioz\Services\PlanService;

final class AnalyticsController extends ApiController
{
    public function workspaceSummary(Request $request): Response
    {
        $filter = [];
        if ($request->query('link_id') !== '') {
            $filter['link_id'] = $this->owned(Link::class, $request->query('link_id'));
        }
        if ($request->query('page_id') !== '') {
            $filter['page_id'] = $this->owned(BioPage::class, $request->query('page_id'));
        }
        return $this->summary($request, $filter);
    }

    public function link(Request $request, string $id): Response
    {
        return $this->summary($request, ['link_id' => $this->owned(Link::class, $id)]);
    }

    private function owned(string $model, string $id): int
    {
        if ($this->app->get($model)->findOwned((int) $id, $this->workspaceId()) === null) {
            throw new HttpException(404, 'Data tidak ditemukan.');
        }
        return (int) $id;
    }

    private function summary(Request $request, array $filter): Response
    {
        $plan = $this->app->get(PlanService::class)->effectivePlan($this->workspaceId());
        $analytics = $this->app->get(AnalyticsService::class);
        $days = $analytics->clampDays($plan, (int) $request->query('days', '30'));
        return $this->data($analytics->summary($this->workspaceId(), $days, $filter, !empty($plan['feature_advanced_analytics'])));
    }
}
