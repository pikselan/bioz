<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Models\BioPage;
use Bioz\Services\AnalyticsService;
use Bioz\Services\PlanService;

final class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $workspace = $this->workspace();
        $workspaceId = (int) $workspace['id'];
        $plans = $this->app->get(PlanService::class);
        $plan = $plans->effectivePlan($workspaceId);
        $analytics = $this->app->get(AnalyticsService::class);
        $days = $analytics->clampDays($plan, 7);

        return $this->view('dashboard/index', [
            'title' => 'Dashboard',
            'section' => 'dashboard',
            'workspace' => $workspace,
            'plan' => $plan,
            'usage' => $plans->usage($workspaceId),
            'summary' => $analytics->summary($workspaceId, $days),
            'pages' => $this->app->get(BioPage::class)->listForWorkspace($workspaceId),
        ]);
    }
}
