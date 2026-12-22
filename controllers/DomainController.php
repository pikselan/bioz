<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Models\BioPage;
use Bioz\Models\CustomDomain;
use Bioz\Services\DomainService;
use Bioz\Services\PlanService;

final class DomainController extends Controller
{
    private function domains(): DomainService
    {
        return $this->app->get(DomainService::class);
    }

    private function find(string $id): array
    {
        $this->requireRole(self::MANAGERS);
        $domain = $this->app->get(CustomDomain::class)->findForWorkspace((int) $id, $this->workspaceId());
        if ($domain === null) {
            throw new HttpException(404, 'Domain tidak ditemukan.');
        }
        return $domain;
    }

    public function index(Request $request): Response
    {
        $this->requireRole(self::MANAGERS);
        $workspaceId = $this->workspaceId();
        return $this->view('dashboard/domains', [
            'title' => 'Domain kustom',
            'section' => 'domains',
            'domains' => $this->app->get(CustomDomain::class)->listForWorkspace($workspaceId),
            'pages' => $this->app->get(BioPage::class)->listForWorkspace($workspaceId),
            'plan' => $this->app->get(PlanService::class)->effectivePlan($workspaceId),
            'appHost' => $this->app->appHost() ?: $request->host(),
        ]);
    }

    public function store(Request $request): Response
    {
        $this->requireVerified();
        $this->requireRole(self::MANAGERS);
        $this->app->rateLimiter()->enforce('domain-add:' . $this->workspaceId(), 10, 3600);
        $this->domains()->add($this->workspaceId(), $request->input('domain'));
        return $this->redirect('/dashboard/domains', 'success', 'Domain ditambahkan. Pasang record DNS di bawah lalu klik Verifikasi.');
    }

    public function verify(Request $request, string $id): Response
    {
        $domain = $this->find($id);
        $this->app->rateLimiter()->enforce('domain-verify:' . $domain['id'], 30, 3600);
        if (!$this->domains()->verify($domain)) {
            return $this->redirect('/dashboard/domains', 'warning', 'Record TXT belum ditemukan. Perubahan DNS bisa butuh beberapa jam.');
        }
        return $this->redirect('/dashboard/domains', 'success', 'Domain terverifikasi.');
    }

    public function update(Request $request, string $id): Response
    {
        $this->domains()->assign($this->find($id), (int) $request->input('bio_page_id'));
        return $this->redirect('/dashboard/domains', 'success', 'Halaman untuk domain disimpan.');
    }

    public function destroy(Request $request, string $id): Response
    {
        $this->domains()->remove($this->find($id));
        return $this->redirect('/dashboard/domains', 'success', 'Domain dihapus.');
    }
}
