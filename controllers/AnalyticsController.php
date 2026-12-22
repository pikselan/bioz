<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Core\Spreadsheet;
use Bioz\Models\BioPage;
use Bioz\Models\Link;
use Bioz\Services\AnalyticsService;
use Bioz\Services\PlanService;

final class AnalyticsController extends Controller
{
    const RANGES = [7, 30, 90, 365];

    private function plan(): array
    {
        return $this->app->get(PlanService::class)->effectivePlan($this->workspaceId());
    }

    private function analytics(): AnalyticsService
    {
        return $this->app->get(AnalyticsService::class);
    }

    /** @return array{0: array, 1: ?array, 2: ?array} filter, link, page */
    private function filter(Request $request): array
    {
        $workspaceId = $this->workspaceId();
        $filter = [];
        $link = $page = null;
        if ($request->query('link') !== '') {
            $link = $this->app->get(Link::class)->findOwned((int) $request->query('link'), $workspaceId);
            if ($link === null) {
                throw new HttpException(404, 'Shortlink tidak ditemukan.');
            }
            $filter['link_id'] = (int) $link['id'];
        }
        if ($request->query('page') !== '') {
            $page = $this->app->get(BioPage::class)->findOwned((int) $request->query('page'), $workspaceId);
            if ($page === null) {
                throw new HttpException(404, 'Halaman bio tidak ditemukan.');
            }
            $filter['page_id'] = (int) $page['id'];
        }
        return [$filter, $link, $page];
    }

    public function index(Request $request): Response
    {
        list($filter, $link, $page) = $this->filter($request);
        $plan = $this->plan();
        $analytics = $this->analytics();
        $days = $analytics->clampDays($plan, (int) $request->query('days', '30'));
        $advanced = !empty($plan['feature_advanced_analytics']);

        return $this->view('analytics/index', [
            'title' => 'Analitik',
            'section' => 'analytics',
            'plan' => $plan,
            'link' => $link,
            'page' => $page,
            'days' => $days,
            'ranges' => self::RANGES,
            'advanced' => $advanced,
            'summary' => $analytics->summary($this->workspaceId(), $days, $filter, $advanced),
            'links' => $this->app->get(Link::class)->options($this->workspaceId()),
            'pages' => $this->app->get(BioPage::class)->listForWorkspace($this->workspaceId()),
        ]);
    }

    public function export(Request $request): Response
    {
        $plan = $this->plan();
        if (empty($plan['feature_export'])) {
            throw new HttpException(403, 'Ekspor data tersedia mulai paket berbayar.', 'plan_feature_required');
        }
        $format = $request->query('format', 'csv');
        if (!in_array($format, ['csv', 'xlsx'], true) || ($format === 'xlsx' && !Spreadsheet::supportsXlsx())) {
            throw new HttpException(404, 'Format ekspor tidak tersedia.');
        }
        $this->app->rateLimiter()->enforce('export:' . $this->workspaceId(), 20, 3600);
        list($filter) = $this->filter($request);
        $days = $this->analytics()->clampDays($plan, (int) $request->query('days', '30'));

        $rows = [['Waktu', 'Jenis', 'Shortlink', 'Halaman bio', 'Blok', 'Perujuk', 'Perangkat', 'OS', 'Browser', 'Negara', 'Wilayah', 'Unik']];
        foreach ($this->analytics()->exportRows($this->workspaceId(), $days, $filter) as $event) {
            $rows[] = [
                format_datetime($event['occurred_at'], 'Y-m-d H:i:s'),
                $event['event_type'],
                (string) $event['link_slug'],
                (string) $event['page_slug'],
                (string) $event['block_title'],
                (string) $event['referrer_host'],
                (string) $event['device'],
                (string) $event['os'],
                (string) $event['browser'],
                (string) $event['country'],
                (string) $event['region'],
                (int) $event['is_unique'],
            ];
        }
        $name = 'bioz-analitik-' . $days . 'hari-' . format_datetime(now_utc(), 'Ymd');
        if ($format === 'xlsx') {
            return Response::download(Spreadsheet::xlsx($rows, 'Analitik'), $name . '.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        }
        return Response::download(Spreadsheet::csv($rows), $name . '.csv', 'text/csv; charset=UTF-8');
    }
}
