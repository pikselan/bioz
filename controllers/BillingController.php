<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Models\Invoice;
use Bioz\Models\Plan;
use Bioz\Services\BillingService;
use Bioz\Services\PlanService;

/** Plan, usage and invoices. Only the owner and admins manage money. */
final class BillingController extends Controller
{
    private function billing(): BillingService
    {
        return $this->app->get(BillingService::class);
    }

    private function authorizeBilling(): void
    {
        $this->requireRole(self::MANAGERS);
    }

    private function findInvoice(string $id): array
    {
        $invoice = $this->app->get(Invoice::class)->findForWorkspace((int) $id, $this->workspaceId());
        if ($invoice === null) {
            throw new HttpException(404, 'Invoice tidak ditemukan.');
        }
        return $invoice;
    }

    public function index(Request $request): Response
    {
        $this->authorizeBilling();
        $workspaceId = $this->workspaceId();
        $plans = $this->app->get(PlanService::class);
        $billing = $this->billing();
        $offers = [];
        foreach ($this->app->get(Plan::class)->publicPlans() as $plan) {
            if ((int) $plan['price_monthly'] > 0) {
                $offers[] = ['plan' => $plan, 'blocker' => $billing->purchaseBlocker($workspaceId, $plan)];
            }
        }
        $gateway = $billing->gateway();

        return $this->view('billing/index', [
            'title' => 'Paket & Tagihan',
            'section' => 'billing',
            'plan' => $plans->effectivePlan($workspaceId),
            'period' => $billing->currentPeriod($workspaceId),
            'usage' => $plans->usage($workspaceId),
            'offers' => $offers,
            'open' => $billing->isOpen(),
            'methods' => $gateway->methods(),
            'trialAvailable' => $billing->trialAvailable($workspaceId),
            'invoices' => $this->app->get(Invoice::class)->listForWorkspace($workspaceId),
        ]);
    }

    public function checkout(Request $request): Response
    {
        $this->requireVerified();
        $this->authorizeBilling();
        $this->app->rateLimiter()->enforce('checkout:' . $this->workspaceId(), 20, 3600);
        $invoice = $this->billing()->checkout(
            $this->workspace(),
            $this->user(),
            $request->input('plan'),
            $request->input('cycle', 'monthly'),
            $request->input('method')
        );
        return $this->redirect('/dashboard/billing/invoices/' . (int) $invoice['id']);
    }

    public function trial(Request $request): Response
    {
        $this->requireVerified();
        $this->authorizeBilling();
        $plan = $this->billing()->startTrial($this->workspace(), $request->input('plan'));
        return $this->redirect('/dashboard/billing', 'success', 'Masa coba ' . $plan['name'] . ' dimulai. Selamat mencoba!');
    }

    public function invoice(Request $request, string $id): Response
    {
        $this->authorizeBilling();
        $invoice = $this->findInvoice($id);
        return $this->view('billing/invoice', [
            'title' => 'Invoice ' . $invoice['number'],
            'section' => 'billing',
            'invoice' => $invoice,
            'plan' => $this->app->get(Plan::class)->find((int) $invoice['plan_id']),
            'instructions' => $invoice['gateway'] === 'manual' ? $this->billing()->manualInstructions() : '',
        ]);
    }

    public function confirm(Request $request, string $id): Response
    {
        $this->authorizeBilling();
        $invoice = $this->findInvoice($id);
        $this->app->rateLimiter()->enforce('confirm:' . $this->workspaceId(), 10, 3600);
        $this->billing()->reportTransfer($invoice, $request->input('note'));
        return $this->redirect('/dashboard/billing/invoices/' . (int) $invoice['id'], 'success', 'Terima kasih. Admin akan memeriksa transfer Anda.');
    }

    public function cancel(Request $request, string $id): Response
    {
        $this->authorizeBilling();
        $this->billing()->cancel($this->findInvoice($id));
        return $this->redirect('/dashboard/billing', 'success', 'Invoice dibatalkan.');
    }
}
