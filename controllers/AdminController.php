<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Models\BlockedDomain;
use Bioz\Models\Invoice;
use Bioz\Models\Plan;
use Bioz\Models\User;
use Bioz\Services\AdminService;
use Bioz\Services\AuditService;
use Bioz\Services\BillingService;
use Bioz\Services\SettingsService;

/** Super admin panel (the "admin" middleware hides it from everyone else). */
final class AdminController extends Controller
{
    const PER_PAGE = 25;

    private function admin(): AdminService
    {
        return $this->app->get(AdminService::class);
    }

    private function page(Request $request): int
    {
        return max(1, min(10000, (int) $request->query('page', '1')));
    }

    private function show(string $template, string $tab, string $title, array $data): Response
    {
        return $this->view('admin/' . $template, $data + ['title' => $title, 'section' => 'admin', 'tab' => $tab]);
    }

    public function index(Request $request): Response
    {
        return $this->show('index', 'index', 'Admin', ['stats' => $this->admin()->overview()]);
    }

    public function users(Request $request): Response
    {
        $term = mb_substr(trim($request->query('q')), 0, 100);
        $page = $this->page($request);
        $result = $this->app->get(User::class)->search($term, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        return $this->show('users', 'users', 'Pengguna', [
            'users' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => (int) ceil($result['total'] / self::PER_PAGE),
            'q' => $term,
            'plans' => $this->app->get(Plan::class)->allOrdered(),
        ]);
    }

    public function userStatus(Request $request, string $id): Response
    {
        $status = $request->input('status');
        $this->admin()->setUserStatus((int) $id, $status);
        return $this->back($request, '/admin/users', 'success', $status === 'suspended' ? 'Pengguna ditangguhkan.' : 'Pengguna diaktifkan.');
    }

    public function setPlan(Request $request, string $id): Response
    {
        $months = trim($request->input('months'));
        $this->admin()->setPlan((int) $id, (int) $request->input('plan_id'), $months === '' ? null : (int) $months);
        return $this->back($request, '/admin/users', 'success', 'Paket diperbarui.');
    }

    public function payments(Request $request): Response
    {
        $status = $request->query('status');
        $term = mb_substr(trim($request->query('q')), 0, 100);
        $page = $this->page($request);
        $result = $this->app->get(Invoice::class)->search($status, $term, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        return $this->show('payments', 'payments', 'Pembayaran', [
            'invoices' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => (int) ceil($result['total'] / self::PER_PAGE),
            'filters' => ['status' => $status, 'q' => $term],
        ]);
    }

    public function payment(Request $request, string $id): Response
    {
        $billing = $this->app->get(BillingService::class);
        $invoice = $this->app->get(Invoice::class)->find((int) $id);
        if ($invoice === null) {
            throw new HttpException(404);
        }
        if ($request->input('action') === 'paid') {
            $done = $billing->markPaid((int) $invoice['id'], $invoice['gateway'] === 'manual' ? 'transfer' : '', '', (int) $this->user()['id']);
            $this->app->get(AuditService::class)->log('admin.invoice_confirmed', 'invoice', $invoice['number'], [], (int) $invoice['workspace_id']);
            return $this->back($request, '/admin/payments', $done ? 'success' : 'warning', $done ? 'Invoice ' . $invoice['number'] . ' ditandai lunas, paket aktif.' : 'Invoice sudah diproses sebelumnya.');
        }
        $billing->cancel($invoice);
        $this->app->get(AuditService::class)->log('admin.invoice_cancelled', 'invoice', $invoice['number'], [], (int) $invoice['workspace_id']);
        return $this->back($request, '/admin/payments', 'success', 'Invoice dibatalkan.');
    }

    public function plans(Request $request): Response
    {
        return $this->show('plans', 'plans', 'Paket', [
            'plans' => $this->app->get(Plan::class)->allOrdered(),
            'counts' => $this->app->get(Plan::class)->subscriberCounts(),
        ]);
    }

    public function updatePlan(Request $request, string $id): Response
    {
        $this->admin()->updatePlan((int) $id, $request->all());
        return $this->redirect('/admin/plans', 'success', 'Paket disimpan.');
    }

    public function reports(Request $request): Response
    {
        $status = $request->query('status', 'open');
        $page = $this->page($request);
        $result = $this->admin()->reports($status, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        return $this->show('reports', 'reports', 'Laporan & moderasi', [
            'reports' => $result['rows'],
            'page' => $page,
            'pages' => (int) ceil($result['total'] / self::PER_PAGE),
            'status' => $status,
        ]);
    }

    public function handleReport(Request $request, string $id): Response
    {
        $this->admin()->handleReport((int) $id, $request->input('status'), $request->input('note'));
        return $this->back($request, '/admin/reports', 'success', 'Laporan diperbarui.');
    }

    /** Suspend or restore by slug/URL, or by type and id from a report. */
    public function moderate(Request $request): Response
    {
        $type = $request->input('type');
        $id = (int) $request->input('id');
        if ($request->input('target') !== '') {
            $target = $this->admin()->findTarget($request->input('target'));
            if ($target === null) {
                return $this->back($request, '/admin/reports', 'error', 'Tautan atau halaman tidak ditemukan.');
            }
            list($type, $id) = $target;
        }
        if (!in_array($type, ['link', 'bio'], true)) {
            throw new HttpException(404);
        }
        $suspend = $request->input('action') === 'suspend';
        $this->admin()->moderate($type, $id, $suspend, $request->input('reason', 'Melanggar ketentuan layanan'));
        return $this->back($request, '/admin/reports', 'success', $suspend ? 'Sudah ditangguhkan.' : 'Sudah dipulihkan.');
    }

    public function domains(Request $request): Response
    {
        return $this->show('domains', 'domains', 'Domain diblokir', ['domains' => $this->app->get(BlockedDomain::class)->allOrdered()]);
    }

    public function blockDomain(Request $request): Response
    {
        $this->admin()->blockDomain($request->input('domain'), $request->input('reason'));
        return $this->back($request, '/admin/blocked-domains', 'success', 'Domain diblokir.');
    }

    public function unblockDomain(Request $request, string $id): Response
    {
        $this->admin()->unblockDomain((int) $id);
        return $this->redirect('/admin/blocked-domains', 'success', 'Blokir dibuka.');
    }

    public function settings(Request $request): Response
    {
        $billing = $this->app->get(BillingService::class);
        return $this->show('settings', 'settings', 'Pengaturan', [
            'gateway' => $billing->gatewayName(),
            'configured' => $billing->isOpen(),
            'instructions' => $billing->manualInstructions(),
        ]);
    }

    public function updateSettings(Request $request): Response
    {
        $instructions = trim(str_replace("\r\n", "\n", $request->input('manual_instructions')));
        if (mb_strlen($instructions) > 1000) {
            return $this->redirect('/admin/settings', 'error', 'Instruksi maksimal 1000 karakter.');
        }
        $this->app->get(SettingsService::class)->set(BillingService::INSTRUCTIONS_SETTING, $instructions);
        $this->app->get(AuditService::class)->log('admin.settings_updated', 'settings', 'billing');
        return $this->redirect('/admin/settings', 'success', 'Pengaturan disimpan.');
    }

    public function audit(Request $request): Response
    {
        $term = mb_substr(trim($request->query('q')), 0, 100);
        $page = $this->page($request);
        $result = $this->app->get(AuditService::class)->search($term, 50, ($page - 1) * 50);
        return $this->show('audit', 'audit', 'Log audit', [
            'rows' => $result['rows'],
            'page' => $page,
            'pages' => (int) ceil($result['total'] / 50),
            'q' => $term,
        ]);
    }
}
