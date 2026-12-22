<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Models\BioPage;
use Bioz\Models\Plan;

final class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        $domain = $this->app->customDomain();
        if ($domain !== null) {
            return $this->domainHome($request, $domain);
        }
        return $this->view('home', [
            'title' => 'Shortlink & Link Bio untuk Kreator Indonesia',
            'plans' => $this->app->get(Plan::class)->publicPlans(),
        ], 'public');
    }

    /** The root of a customer domain shows its chosen (or default) bio page. */
    private function domainHome(Request $request, array $domain): Response
    {
        $pages = $this->app->get(BioPage::class);
        $page = null;
        if ($domain['active']) {
            $page = $domain['bio_page_id'] !== null
                ? $pages->findOwned((int) $domain['bio_page_id'], (int) $domain['workspace_id'])
                : $pages->defaultFor((int) $domain['workspace_id']);
        }
        if ($page === null) {
            return Response::redirect($this->app->absoluteUrl('/'), 302);
        }
        return (new PublicPageController($this->app))->render($request, $page);
    }

    public function pricing(Request $request): Response
    {
        return $this->view('pricing', [
            'title' => 'Harga',
            'plans' => $this->app->get(Plan::class)->publicPlans(),
        ], 'public');
    }
}
