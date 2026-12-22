<?php

declare(strict_types=1);

namespace Bioz\Services;

use Bioz\Core\Database;
use Bioz\Core\Request;
use Bioz\Core\ValidationException;
use Bioz\Models\Invoice;
use Bioz\Models\Plan;
use Bioz\Models\Subscription;
use Bioz\Models\Workspace;
use Bioz\Services\Payments\Gateway;
use Bioz\Services\Payments\GatewayException;
use Bioz\Services\Payments\ManualGateway;
use Bioz\Services\Payments\MidtransGateway;
use Bioz\Services\Payments\SignedGateway;
use Bioz\Services\Payments\TripayGateway;
use Bioz\Services\Payments\XenditGateway;
use DateTime;
use DateTimeZone;
use PDOException;

/**
 * Prepaid subscriptions: the customer pays an invoice for one month (or year);
 * nothing renews automatically. Access is time based (PlanService), so it ends
 * on its own if nobody pays.
 */
final class BillingService extends Service
{
    const GATEWAYS = [
        'manual' => ManualGateway::class,
        'midtrans' => MidtransGateway::class,
        'xendit' => XenditGateway::class,
        'tripay' => TripayGateway::class,
    ];
    const CYCLES = ['monthly' => 'Bulanan', 'yearly' => 'Tahunan'];
    const INSTRUCTIONS_SETTING = 'billing.manual_instructions';

    public function gateway(?string $name = null): Gateway
    {
        $name = $name ?? (string) $this->app->config()->get('billing.gateway', 'manual');
        $class = self::GATEWAYS[$name] ?? ManualGateway::class;
        return new $class($this->app);
    }

    public function gatewayName(): string
    {
        $name = (string) $this->app->config()->get('billing.gateway', 'manual');
        return isset(self::GATEWAYS[$name]) ? $name : 'manual';
    }

    public function manualInstructions(): string
    {
        return trim($this->app->get(SettingsService::class)->get(
            self::INSTRUCTIONS_SETTING,
            (string) $this->app->config()->get('billing.manual_instructions', '')
        ));
    }

    /** Whether customers can pay right now. */
    public function isOpen(): bool
    {
        if ($this->gatewayName() === 'manual') {
            return $this->manualInstructions() !== '';
        }
        return $this->gateway()->isConfigured();
    }

    public static function price(array $plan, string $cycle): int
    {
        return (int) ($cycle === 'yearly' ? $plan['price_yearly'] : $plan['price_monthly']);
    }

    /** The paid or trial period running now, or null when on the free plan. */
    public function currentPeriod(int $workspaceId): ?array
    {
        $plans = $this->model(PlanService::class);
        $subscription = $this->model(Subscription::class)->findByWorkspace($workspaceId);
        if ($subscription === null || !$plans->grantsPlan($subscription)) {
            return null;
        }
        $plan = $this->model(Plan::class)->find((int) $subscription['plan_id']);
        if ($plan === null || $plan['code'] === 'free') {
            return null;
        }
        $end = $subscription['status'] === 'trial' ? $subscription['trial_ends_at'] : $subscription['current_period_end'];
        return ['plan' => $plan, 'status' => $subscription['status'], 'ends_at' => $end];
    }

    /** Why the workspace may not buy this plan now, or null when it may. */
    public function purchaseBlocker(int $workspaceId, array $plan): ?string
    {
        $period = $this->currentPeriod($workspaceId);
        if ($period === null || (int) $period['plan']['id'] === (int) $plan['id'] || $period['status'] === 'trial') {
            return $period !== null && $period['ends_at'] === null && $period['status'] === 'active'
                ? 'Paket Anda aktif tanpa batas waktu.'
                : null;
        }
        if ($period['ends_at'] === null) {
            return 'Paket ' . $period['plan']['name'] . ' Anda aktif tanpa batas waktu. Hubungi pengelola Bioz untuk pindah paket.';
        }
        if ((int) $period['plan']['price_monthly'] > (int) $plan['price_monthly'] && $period['ends_at'] > now_utc()) {
            return 'Paket ' . $period['plan']['name'] . ' masih aktif sampai ' . format_datetime($period['ends_at'], 'd M Y')
                . '. Pindah ke ' . $plan['name'] . ' bisa dilakukan setelah itu.';
        }
        return null;
    }

    /** Create (or reuse) an invoice and, for online gateways, its payment page. */
    public function checkout(array $workspace, array $user, string $planCode, string $cycle, string $method = ''): array
    {
        $workspaceId = (int) $workspace['id'];
        $plan = $this->model(Plan::class)->findByCode($planCode);
        if ($plan === null || !$plan['is_active'] || !$plan['is_public']) {
            throw ValidationException::single('plan', 'Paket tidak tersedia.');
        }
        $amount = isset(self::CYCLES[$cycle]) ? self::price($plan, $cycle) : 0;
        if ($amount <= 0) {
            throw ValidationException::single('cycle', 'Pilihan periode tidak tersedia untuk paket ini.');
        }
        $blocker = $this->purchaseBlocker($workspaceId, $plan);
        if ($blocker !== null) {
            throw ValidationException::single('plan', $blocker);
        }
        if (!$this->isOpen()) {
            throw ValidationException::single('plan', 'Pembayaran belum diaktifkan. Hubungi pengelola Bioz.');
        }
        $gatewayName = $this->gatewayName();
        $gateway = $this->gateway($gatewayName);
        $methods = $gateway->methods();
        if ($methods !== [] && !isset($methods[$method])) {
            throw ValidationException::single('method', 'Pilih metode pembayaran.');
        }
        $method = $methods === [] ? null : $method;

        $invoices = $this->model(Invoice::class);
        $existing = $invoices->reusable($workspaceId, (int) $plan['id'], $cycle, $amount, $gatewayName, $method);
        if ($existing !== null && ($gatewayName === 'manual' || $existing['payment_url'] !== null)) {
            return $existing;
        }

        $id = $invoices->create([
            'number' => $this->newNumber(),
            'workspace_id' => $workspaceId,
            'plan_id' => (int) $plan['id'],
            'billing_cycle' => $cycle,
            'amount' => $amount,
            'gateway' => $gatewayName,
            'payment_method' => $method,
            'due_at' => now_utc($gatewayName === 'manual' ? 3 * 86400 : 86400),
            'created_by' => (int) $user['id'],
            'created_at' => now_utc(),
            'updated_at' => now_utc(),
        ]);
        $invoice = $invoices->find($id);

        if ($gatewayName !== 'manual') {
            try {
                $payment = $gateway->createPayment(
                    $invoice,
                    'Bioz ' . $plan['name'] . ' (' . self::CYCLES[$cycle] . ')',
                    ['name' => $user['name'], 'email' => $user['email']],
                    (string) $method
                );
            } catch (GatewayException $exception) {
                $invoices->updateById($id, ['status' => 'failed', 'customer_note' => mb_substr($exception->getMessage(), 0, 500), 'updated_at' => now_utc()]);
                throw ValidationException::single('plan', 'Halaman pembayaran gagal dibuat. Coba lagi beberapa saat.');
            }
            $invoices->updateById($id, [
                'payment_url' => mb_substr((string) $payment['payment_url'], 0, 500),
                'gateway_reference' => mb_substr((string) $payment['reference'], 0, 190),
                'updated_at' => now_utc(),
            ]);
            $invoice = $invoices->find($id);
        }
        $this->app->get(AuditService::class)->log('billing.invoice_created', 'invoice', $invoice['number'], ['plan' => $plan['code'], 'amount' => $amount], $workspaceId);
        return $invoice;
    }

    /** Manual transfers: the customer reports that money was sent. */
    public function reportTransfer(array $invoice, string $note): void
    {
        if ($invoice['gateway'] !== 'manual' || $invoice['status'] !== 'pending') {
            throw ValidationException::single('invoice', 'Invoice ini tidak menunggu konfirmasi transfer.');
        }
        $note = trim($note);
        if (mb_strlen($note) < 3 || mb_strlen($note) > 500) {
            throw ValidationException::single('note', 'Tulis nama pengirim dan bank/e-wallet (3–500 karakter).');
        }
        $this->model(Invoice::class)->updateById((int) $invoice['id'], [
            'status' => 'awaiting_confirmation', 'customer_note' => $note, 'updated_at' => now_utc(),
        ]);
        $admins = $this->db()->all("SELECT email FROM users WHERE role = 'super_admin' AND status = 'active'");
        foreach ($admins as $admin) {
            $this->mail($admin['email'], 'Konfirmasi transfer ' . $invoice['number'], 'emails/notice', [
                'name' => 'Admin',
                'lines' => ['Invoice ' . $invoice['number'] . ' (' . format_idr($invoice['amount']) . ') menunggu konfirmasi.', 'Catatan pelanggan: ' . $note],
                'link' => absolute_url('/admin/payments?status=awaiting_confirmation'),
                'button' => 'Periksa pembayaran',
            ]);
        }
    }

    public function cancel(array $invoice): void
    {
        $changed = $this->db()->update('invoices', ['status' => 'cancelled', 'updated_at' => now_utc()], "id = ? AND status IN ('pending', 'awaiting_confirmation')", [(int) $invoice['id']]);
        if ($changed === 0) {
            throw ValidationException::single('invoice', 'Invoice ini tidak bisa dibatalkan.');
        }
    }

    /**
     * Record a payment and extend the subscription, exactly once.
     * Money that arrives for a cancelled or expired invoice is still honoured.
     */
    public function markPaid(int $invoiceId, string $method = '', string $reference = '', ?int $confirmedBy = null): bool
    {
        $paid = $this->db()->transaction(function () use ($invoiceId, $method, $reference, $confirmedBy) {
            $invoice = $this->db()->one('SELECT * FROM invoices WHERE id = ? FOR UPDATE', [$invoiceId]);
            if ($invoice === null || in_array($invoice['status'], ['paid', 'refunded'], true)) {
                return null;
            }
            $this->model(Invoice::class)->updateById($invoiceId, [
                'status' => 'paid',
                'paid_at' => now_utc(),
                'payment_method' => mb_substr($method !== '' ? $method : (string) $invoice['payment_method'], 0, 50),
                'gateway_reference' => mb_substr($reference !== '' ? $reference : (string) $invoice['gateway_reference'], 0, 190),
                'confirmed_by' => $confirmedBy,
                'updated_at' => now_utc(),
            ]);
            $end = $this->activate($invoice);
            return $invoice + ['period_end' => $end];
        });
        if ($paid === null) {
            return false;
        }
        $plan = $this->model(Plan::class)->find((int) $paid['plan_id']);
        $this->app->get(AuditService::class)->log('billing.paid', 'invoice', $paid['number'], ['amount' => (int) $paid['amount']], (int) $paid['workspace_id']);
        $webhooks = $this->app->get(WebhookService::class);
        $webhooks->dispatch((int) $paid['workspace_id'], 'invoice.paid', [
            'number' => $paid['number'],
            'amount' => (int) $paid['amount'],
            'plan' => $plan['code'],
            'billing_cycle' => $paid['billing_cycle'],
            'period_end' => iso_utc($paid['period_end']),
        ]);
        $webhooks->subscriptionChanged((int) $paid['workspace_id']);
        $owner = $this->model(Workspace::class)->owner((int) $paid['workspace_id']);
        if ($owner !== null) {
            $this->mail($owner['email'], 'Pembayaran diterima: paket ' . $plan['name'], 'emails/notice', [
                'name' => $owner['name'],
                'lines' => [
                    'Pembayaran ' . format_idr($paid['amount']) . ' untuk invoice ' . $paid['number'] . ' sudah kami terima.',
                    'Paket ' . $plan['name'] . ' aktif sampai ' . format_datetime($paid['period_end'], 'd M Y H:i') . ' WIB.',
                ],
                'link' => absolute_url('/dashboard/billing'),
                'button' => 'Lihat paket',
            ]);
        }
        return true;
    }

    /** @return string new end of the paid period (UTC) */
    private function activate(array $invoice): string
    {
        $workspaceId = (int) $invoice['workspace_id'];
        $planId = (int) $invoice['plan_id'];
        $subscriptions = $this->model(Subscription::class);
        $current = $subscriptions->findByWorkspace($workspaceId);
        $now = now_utc();
        $start = $now;
        $periodStart = $now;
        $credit = 0;

        if ($current !== null && $this->model(PlanService::class)->grantsPlan($current)) {
            $end = $current['status'] === 'trial' ? $current['trial_ends_at'] : $current['current_period_end'];
            if ((int) $current['plan_id'] === $planId && $end !== null) {
                // Renewal (or paying during the trial or grace period): continue from the old end.
                $start = $end;
                $periodStart = $current['current_period_start'] ?? $now;
            } elseif ($current['status'] === 'active' && $end !== null && $end > $now) {
                // Upgrade: unused value of the old plan becomes extra time on the new one.
                $old = $this->model(Plan::class)->find((int) $current['plan_id']);
                $new = $this->model(Plan::class)->find($planId);
                if ((int) $new['price_monthly'] > 0) {
                    $remaining = strtotime($end . ' UTC') - time();
                    $credit = (int) floor($remaining * (int) $old['price_monthly'] / (int) $new['price_monthly']);
                }
            }
        }
        $periodEnd = self::addMonths($start, $invoice['billing_cycle'] === 'yearly' ? 12 : 1);
        if ($credit > 0) {
            $periodEnd = gmdate('Y-m-d H:i:s', strtotime($periodEnd . ' UTC') + $credit);
        }
        $subscriptions->save($workspaceId, [
            'plan_id' => $planId,
            'status' => 'active',
            'billing_cycle' => $invoice['billing_cycle'],
            'trial_ends_at' => null,
            'current_period_start' => $periodStart,
            'current_period_end' => $periodEnd,
            'cancel_at_period_end' => 0,
            'cancelled_at' => null,
            'gateway' => $invoice['gateway'],
            'gateway_reference' => $invoice['number'],
        ]);
        $this->model(PlanService::class)->forget();
        return $periodEnd;
    }

    /** Calendar months, clamped to the end of shorter months (31 Jan + 1 = 28 Feb). */
    public static function addMonths(string $utc, int $months): string
    {
        $date = new DateTime($utc, new DateTimeZone('UTC'));
        $day = (int) $date->format('j');
        $date->modify('first day of this month')->modify('+' . $months . ' month');
        $date->setDate((int) $date->format('Y'), (int) $date->format('n'), min($day, (int) $date->format('t')));
        return $date->format('Y-m-d H:i:s');
    }

    /** One free trial per workspace, only from the free plan. */
    public function startTrial(array $workspace, string $planCode): array
    {
        $workspaceId = (int) $workspace['id'];
        $plan = $this->model(Plan::class)->findByCode($planCode);
        if ($plan === null || !$plan['is_active'] || !$plan['is_public'] || (int) $plan['trial_days'] <= 0) {
            throw ValidationException::single('plan', 'Paket ini tidak punya masa coba.');
        }
        $this->db()->transaction(function () use ($workspaceId, $plan) {
            $this->model(PlanService::class)->lockWorkspace($workspaceId);
            $this->model(PlanService::class)->forget();
            if (!$this->trialAvailable($workspaceId)) {
                throw ValidationException::single('plan', 'Masa coba sudah pernah dipakai atau Anda sedang di paket berbayar.');
            }
            $end = now_utc((int) $plan['trial_days'] * 86400);
            $this->model(Subscription::class)->save($workspaceId, [
                'plan_id' => (int) $plan['id'],
                'status' => 'trial',
                'trial_ends_at' => $end,
                'current_period_start' => now_utc(),
                'current_period_end' => null,
                'gateway' => 'manual',
                'gateway_reference' => null,
            ]);
            $this->model(Workspace::class)->updateById($workspaceId, ['trial_used_at' => now_utc(), 'updated_at' => now_utc()]);
        });
        $this->model(PlanService::class)->forget();
        $this->app->get(AuditService::class)->log('billing.trial_started', 'workspace', $workspaceId, ['plan' => $plan['code']], $workspaceId);
        $this->app->get(WebhookService::class)->subscriptionChanged($workspaceId);
        return $plan;
    }

    public function trialAvailable(int $workspaceId): bool
    {
        $workspace = $this->model(Workspace::class)->find($workspaceId);
        return $workspace !== null && $workspace['trial_used_at'] === null && $this->currentPeriod($workspaceId) === null;
    }

    /**
     * Apply a verified gateway notification once (payment_events is the lock).
     *
     * @return string what happened, also stored with the event
     */
    public function handleNotification(string $gatewayName, Request $request): string
    {
        $gateway = $gatewayName === 'webhook' ? new SignedGateway($this->app) : $this->gateway($gatewayName);
        if (!$gateway->isConfigured()) {
            throw new \Bioz\Core\HttpException(404);
        }
        $event = $gateway->parseNotification($request);
        $invoiceRow = $this->model(Invoice::class)->findByNumber($event['invoice']);

        try {
            return $this->db()->transaction(function () use ($gatewayName, $event, $invoiceRow, $request) {
                $eventRow = $this->db()->insert('payment_events', [
                    'gateway' => $gatewayName,
                    'event_id' => mb_substr($event['event_id'], 0, 190),
                    'event_type' => mb_substr($event['type'], 0, 60),
                    'invoice_number' => mb_substr($event['invoice'], 0, 32),
                    'payload' => mb_strcut($request->rawBody(), 0, 60000),
                    'created_at' => now_utc(),
                ]);
                $result = $this->apply($gatewayName, $event, $invoiceRow);
                $this->db()->update('payment_events', ['result' => mb_substr($result, 0, 190)], 'id = ?', [$eventRow]);
                return $result;
            });
        } catch (PDOException $exception) {
            if (Database::isDuplicateKey($exception)) {
                return 'duplicate';
            }
            throw $exception;
        }
    }

    private function apply(string $gatewayName, array $event, ?array $invoice): string
    {
        if ($invoice === null) {
            return 'unknown_invoice';
        }
        if ($gatewayName !== 'webhook' && $invoice['gateway'] !== $gatewayName) {
            return 'gateway_mismatch';
        }
        switch ($event['status']) {
            case 'paid':
                if ($event['amount'] === null || $event['amount'] !== (int) $invoice['amount']) {
                    $this->app->logger()->error('Payment amount mismatch', ['invoice' => $invoice['number'], 'expected' => (int) $invoice['amount'], 'got' => $event['amount']]);
                    return 'amount_mismatch';
                }
                return $this->markPaid((int) $invoice['id'], $event['method'], $event['reference']) ? 'paid' : 'already_settled';
            case 'failed':
                $changed = $this->db()->update('invoices', ['status' => 'failed', 'updated_at' => now_utc()], "id = ? AND status = 'pending'", [(int) $invoice['id']]);
                return $changed ? 'failed' : 'ignored';
            case 'refunded':
                // Access is not revoked automatically; the super admin decides.
                $changed = $this->db()->update('invoices', ['status' => 'refunded', 'updated_at' => now_utc()], "id = ? AND status = 'paid'", [(int) $invoice['id']]);
                if ($changed) {
                    $this->app->get(AuditService::class)->log('billing.refunded', 'invoice', $invoice['number'], [], (int) $invoice['workspace_id']);
                }
                return $changed ? 'refunded' : 'ignored';
        }
        return 'ignored';
    }

    /** Cron: keep stored statuses in line with time-based access. */
    public function expire(): array
    {
        $grace = now_utc(-(int) $this->app->config()->get('billing.past_due_grace_days', 7) * 86400);
        $subscriptions = $this->db()->run(
            "UPDATE subscriptions SET status = 'expired', updated_at = ?
             WHERE (status IN ('active', 'past_due') AND current_period_end IS NOT NULL AND current_period_end < ?)
                OR (status = 'trial' AND trial_ends_at < ?)",
            [now_utc(), $grace, now_utc()]
        )->rowCount();
        $invoices = $this->db()->update('invoices', ['status' => 'cancelled', 'updated_at' => now_utc()], "status = 'pending' AND due_at < ?", [now_utc()]);
        return ['subscriptions' => $subscriptions, 'invoices' => $invoices];
    }

    private function newNumber(): string
    {
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $suffix = '';
        for ($i = 0; $i < 8; $i++) {
            $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return 'BZ-' . gmdate('ymd') . '-' . $suffix;
    }

    private function mail(string $to, string $subject, string $template, array $data): void
    {
        $html = $this->app->view()->partial($template, $data);
        $this->app->defer(function () use ($to, $subject, $html) {
            $this->app->mailer()->send($to, $subject, $html);
        });
    }
}
