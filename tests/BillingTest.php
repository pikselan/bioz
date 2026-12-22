<?php

declare(strict_types=1);

namespace Bioz\Tests;

use Bioz\Services\BillingService;
use Bioz\Services\PlanService;
use Bioz\Tests\Fakes\FakeHttpClient;

final class BillingTest extends TestCase
{
    const BANK = "BCA 1234567890\na.n. Bioz";

    private function configure(array $billing): FakeHttpClient
    {
        $this->app = Harness::app(['billing' => $billing]);
        $http = new FakeHttpClient();
        $this->app->setHttpClient($http);
        return $http;
    }

    private function workspaceId(string $email): int
    {
        return (int) $this->app->db()->value('SELECT current_workspace_id FROM users WHERE email = ?', [$email]);
    }

    private function invoice(): array
    {
        return $this->app->db()->one('SELECT * FROM invoices ORDER BY id DESC LIMIT 1');
    }

    private function subscription(int $workspaceId): array
    {
        return $this->app->db()->one('SELECT s.*, p.code FROM subscriptions s INNER JOIN plans p ON p.id = s.plan_id WHERE s.workspace_id = ?', [$workspaceId]);
    }

    private function planCode(int $workspaceId): string
    {
        $plans = $this->app->get(PlanService::class);
        $plans->forget();
        return $plans->effectivePlan($workspaceId)['code'];
    }

    private function buy(Browser $browser, string $plan, array $extra = []): array
    {
        $response = $browser->post('/dashboard/billing/checkout', $extra + ['plan' => $plan, 'cycle' => 'monthly']);
        $this->assertStatus(303, $response);
        $errors = $browser->flash('_errors');
        $this->assertSame(null, $errors, 'checkout errors ' . var_export($errors, true));
        $invoice = $this->invoice();
        $this->assertRedirect('/dashboard/billing/invoices/' . $invoice['id'], $response);
        return $invoice;
    }

    public function testManualTransferFlowActivatesThePlanOnce(): void
    {
        $this->configure(['gateway' => 'manual', 'manual_instructions' => self::BANK]);
        $this->createUser('boss@bioz.test', true, 'super_admin');
        $owner = $this->loggedIn('ani@example.com');
        $workspaceId = $this->workspaceId('ani@example.com');
        $page = $owner->get('/dashboard/billing');
        $this->assertStatus(200, $page);
        $this->assertContains('Rp25.000', $page->body());

        $invoice = $this->buy($owner, 'starter');
        $this->assertSame(25000, (int) $invoice['amount']);
        $this->assertSame('pending', $invoice['status']);
        $show = $owner->get('/dashboard/billing/invoices/' . $invoice['id']);
        $this->assertContains('BCA 1234567890', $show->body());

        // Buying again reuses the open invoice.
        $this->assertSame($invoice['id'], $this->buy($owner, 'starter')['id']);

        $this->assertStatus(303, $owner->post('/dashboard/billing/invoices/' . $invoice['id'] . '/confirm', ['note' => 'Ani, BCA']));
        $this->assertSame('awaiting_confirmation', $this->invoice()['status']);
        $mails = array_column($this->app->mailer()->sent, 'to');
        $this->assertTrue(in_array('boss@bioz.test', $mails, true), 'admin was notified');
        $this->assertSame('free', $this->planCode($workspaceId), 'not active before confirmation');

        $billing = $this->app->get(BillingService::class);
        $this->assertTrue($billing->markPaid((int) $invoice['id'], 'transfer', '', 1));
        $this->assertTrue(!$billing->markPaid((int) $invoice['id']), 'second payment is ignored');
        $this->assertSame('starter', $this->planCode($workspaceId));
        $end = strtotime($this->subscription($workspaceId)['current_period_end'] . ' UTC');
        $this->assertTrue($end > time() + 27 * 86400 && $end < time() + 32 * 86400, 'about one month');
        $this->assertStatus(303, $owner->post('/dashboard/billing/invoices/' . $invoice['id'] . '/cancel'));
        $this->assertSame('paid', $this->invoice()['status'], 'a paid invoice cannot be cancelled');
    }

    public function testCheckoutIsRefusedWhenNoPaymentMethodIsSetUp(): void
    {
        $this->configure(['gateway' => 'manual', 'manual_instructions' => '']);
        $owner = $this->loggedIn('ani@example.com');
        $owner->post('/dashboard/billing/checkout', ['plan' => 'starter', 'cycle' => 'monthly']);
        $this->assertTrue(isset($owner->flash('_errors')['plan']));
        $owner->post('/dashboard/billing/checkout', ['plan' => 'free', 'cycle' => 'monthly']);
        $this->assertTrue(isset($owner->flash('_errors')['cycle']), 'free cannot be bought');
        $owner->post('/dashboard/billing/checkout', ['plan' => 'starter', 'cycle' => 'yearly']);
        $this->assertTrue(isset($owner->flash('_errors')['cycle']), 'no yearly price');
        $this->assertSame(0, (int) $this->app->db()->value('SELECT COUNT(*) FROM invoices'));
    }

    private function midtransNotification(array $invoice, string $key, array $overrides = []): array
    {
        $body = $overrides + [
            'order_id' => $invoice['number'],
            'status_code' => '200',
            'gross_amount' => $invoice['amount'] . '.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'trx-' . $invoice['id'],
            'payment_type' => 'qris',
        ];
        $body['signature_key'] = hash('sha512', $body['order_id'] . $body['status_code'] . $body['gross_amount'] . $key);
        return $body;
    }

    public function testMidtransSnapAndSignedNotification(): void
    {
        $http = $this->configure(['gateway' => 'midtrans', 'midtrans_server_key' => 'SB-server', 'midtrans_signature_key' => 'sig-secret']);
        $owner = $this->loggedIn('ani@example.com');
        $workspaceId = $this->workspaceId('ani@example.com');
        $http->queue(201, ['token' => 'snap-token', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v3/redirection/snap-token']);
        $invoice = $this->buy($owner, 'starter');
        $this->assertSame('https://app.sandbox.midtrans.com/snap/v1/transactions', $http->requests[0]['url']);
        $this->assertTrue(in_array('Authorization: Basic ' . base64_encode('SB-server:'), $http->requests[0]['headers'], true));
        $sent = json_decode($http->requests[0]['body'], true);
        $this->assertSame(25000, $sent['transaction_details']['gross_amount']);
        $this->assertContains('snap/v3/redirection', $owner->get('/dashboard/billing/invoices/' . $invoice['id'])->body());

        $api = $this->browser();
        $hook = '/api/v1/webhooks/billing/midtrans';
        // Signed with the server key instead of the signature key: rejected.
        $this->assertStatus(403, $api->json('POST', $hook, $this->midtransNotification($invoice, 'SB-server')));
        $short = $api->json('POST', $hook, $this->midtransNotification($invoice, 'sig-secret', ['gross_amount' => '1000.00', 'transaction_id' => 'other']));
        $this->assertContains('amount_mismatch', $short->body());
        $this->assertSame('free', $this->planCode($workspaceId));

        $paid = $api->json('POST', $hook, $this->midtransNotification($invoice, 'sig-secret'));
        $this->assertStatus(200, $paid);
        $this->assertContains('"result":"paid"', $paid->body());
        $this->assertSame('starter', $this->planCode($workspaceId));
        $end = $this->subscription($workspaceId)['current_period_end'];
        $this->assertContains('duplicate', $api->json('POST', $hook, $this->midtransNotification($invoice, 'sig-secret'))->body());
        $this->assertSame($end, $this->subscription($workspaceId)['current_period_end'], 'replay does not extend');
        $this->assertContains('unknown_invoice', $api->json('POST', $hook, $this->midtransNotification(['number' => 'BZ-x', 'amount' => 1, 'id' => 0], 'sig-secret'))->body());
        // Signed but from another gateway's point of view: not configured.
        $this->assertStatus(404, $api->json('POST', '/api/v1/webhooks/billing/xendit', []));
    }

    public function testXenditInvoiceAndCallbackToken(): void
    {
        $http = $this->configure(['gateway' => 'xendit', 'xendit_secret_key' => 'xnd_sk', 'xendit_callback_token' => 'cb-token']);
        $owner = $this->loggedIn('ani@example.com');
        $http->queue(200, ['id' => 'inv_1', 'invoice_url' => 'https://checkout.xendit.co/web/inv_1']);
        $invoice = $this->buy($owner, 'premium');
        $this->assertSame('https://api.xendit.co/v2/invoices', $http->requests[0]['url']);
        $this->assertSame(100000, json_decode($http->requests[0]['body'], true)['amount']);

        $api = $this->browser();
        $body = ['id' => 'inv_1', 'external_id' => $invoice['number'], 'status' => 'PAID', 'amount' => 100000, 'payment_method' => 'BANK_TRANSFER', 'payment_channel' => 'BCA'];
        $this->assertStatus(403, $api->json('POST', '/api/v1/webhooks/billing/xendit', $body, ['x-callback-token' => 'wrong']));
        $this->assertStatus(403, $api->json('POST', '/api/v1/webhooks/billing/xendit', $body));
        $this->assertStatus(200, $api->json('POST', '/api/v1/webhooks/billing/xendit', $body, ['x-callback-token' => 'cb-token']));
        $this->assertSame('paid', $this->invoice()['status']);
        $this->assertSame('premium', $this->planCode($this->workspaceId('ani@example.com')));
    }

    public function testTripayRequestSignatureAndCallback(): void
    {
        $http = $this->configure(['gateway' => 'tripay', 'tripay_api_key' => 'api', 'tripay_private_key' => 'private', 'tripay_merchant_code' => 'T123', 'tripay_channels' => 'QRIS,BRIVA']);
        $owner = $this->loggedIn('ani@example.com');
        $owner->post('/dashboard/billing/checkout', ['plan' => 'starter', 'cycle' => 'monthly', 'method' => 'BOGUS']);
        $this->assertTrue(isset($owner->flash('_errors')['method']));

        $http->queue(200, ['success' => false, 'message' => 'channel off']);
        $owner->post('/dashboard/billing/checkout', ['plan' => 'starter', 'cycle' => 'monthly', 'method' => 'BRIVA']);
        $this->assertTrue(isset($owner->flash('_errors')['plan']));
        $this->assertSame('failed', $this->invoice()['status']);

        $http->queue(200, ['success' => true, 'data' => ['reference' => 'T-REF', 'checkout_url' => 'https://tripay.co.id/checkout/T-REF']]);
        $invoice = $this->buy($owner, 'starter', ['method' => 'QRIS']);
        $request = $http->requests[1];
        $this->assertSame('https://tripay.co.id/api-sandbox/transaction/create', $request['url']);
        parse_str($request['body'], $sent);
        $this->assertSame(hash_hmac('sha256', 'T123' . $invoice['number'] . '25000', 'private'), $sent['signature']);
        $this->assertSame('https://bioz.test/api/v1/webhooks/billing/tripay', $sent['callback_url']);

        $body = ['reference' => 'T-REF', 'merchant_ref' => $invoice['number'], 'status' => 'PAID', 'total_amount' => 25750, 'fee_customer' => 750, 'payment_method_code' => 'QRIS'];
        $api = $this->browser();
        $headers = ['x-callback-event' => 'payment_status', 'x-callback-signature' => hash_hmac('sha256', (string) json_encode($body), 'private')];
        $this->assertStatus(403, $api->json('POST', '/api/v1/webhooks/billing/tripay', $body, ['x-callback-signature' => 'x'] + $headers));
        $response = $api->json('POST', '/api/v1/webhooks/billing/tripay', $body, $headers);
        $this->assertContains('"success":true', $response->body());
        $this->assertSame('paid', $this->invoice()['status']);
    }

    public function testGenericWebhookNeedsItsSecret(): void
    {
        $this->configure(['gateway' => 'manual', 'manual_instructions' => self::BANK, 'webhook_secret' => '']);
        $this->assertStatus(404, $this->browser()->json('POST', '/api/v1/webhooks/billing', []));

        $this->configure(['gateway' => 'manual', 'manual_instructions' => self::BANK, 'webhook_secret' => 'shh']);
        $owner = $this->loggedIn('ani@example.com');
        $invoice = $this->buy($owner, 'starter');
        $body = ['event_id' => 'mutasi-1', 'invoice' => $invoice['number'], 'status' => 'paid', 'amount' => 25000];
        $sign = static function (array $body): array {
            return ['x-bioz-signature' => 'sha256=' . hash_hmac('sha256', (string) json_encode($body), 'shh')];
        };
        $api = $this->browser();
        $this->assertStatus(403, $api->json('POST', '/api/v1/webhooks/billing', $body));
        $this->assertStatus(400, $api->json('POST', '/api/v1/webhooks/billing', ['status' => 'paid'], $sign(['status' => 'paid'])));
        $this->assertStatus(200, $api->json('POST', '/api/v1/webhooks/billing', $body, $sign($body)));
        $this->assertSame('paid', $this->invoice()['status']);
        $refund = ['event_id' => 'mutasi-2', 'invoice' => $invoice['number'], 'status' => 'refunded'];
        $this->assertContains('refunded', $api->json('POST', '/api/v1/webhooks/billing', $refund, $sign($refund))->body());
    }

    public function testRenewalUpgradeAndDowngradeRules(): void
    {
        $this->configure(['gateway' => 'manual', 'manual_instructions' => self::BANK]);
        $owner = $this->loggedIn('ani@example.com');
        $workspaceId = $this->workspaceId('ani@example.com');
        $billing = $this->app->get(BillingService::class);

        $billing->markPaid((int) $this->buy($owner, 'starter')['id']);
        $first = $this->subscription($workspaceId)['current_period_end'];
        $billing->markPaid((int) $this->buy($owner, 'starter')['id']);
        $this->assertSame(BillingService::addMonths($first, 1), $this->subscription($workspaceId)['current_period_end'], 'renewal extends from the old end');

        // Upgrade: about 2 months of Starter (Rp25.000) are worth about half a month of Premium (Rp100.000).
        $before = strtotime($this->subscription($workspaceId)['current_period_end'] . ' UTC') - time();
        $billing->markPaid((int) $this->buy($owner, 'premium')['id']);
        $subscription = $this->subscription($workspaceId);
        $this->assertSame('premium', $subscription['code']);
        $oneMonth = strtotime(BillingService::addMonths(now_utc(), 1) . ' UTC') - time();
        $length = strtotime($subscription['current_period_end'] . ' UTC') - time();
        $this->assertTrue(abs($length - $oneMonth - intdiv($before, 4)) < 120, 'credit for unused Starter time');

        $owner->post('/dashboard/billing/checkout', ['plan' => 'starter', 'cycle' => 'monthly']);
        $this->assertContains('masih aktif', $owner->flash('_errors')['plan'][0]);
        $this->assertContains('masih aktif', $owner->get('/dashboard/billing')->body());
    }

    public function testMonthArithmeticClampsToShortMonths(): void
    {
        $this->assertSame('2027-02-28 10:00:00', BillingService::addMonths('2027-01-31 10:00:00', 1));
        $this->assertSame('2028-02-29 10:00:00', BillingService::addMonths('2028-01-31 10:00:00', 1));
        $this->assertSame('2027-12-30 00:00:00', BillingService::addMonths('2027-11-30 00:00:00', 1));
        $this->assertSame('2028-01-15 00:00:00', BillingService::addMonths('2027-01-15 00:00:00', 12));
    }

    public function testTrialIsOfferedOnceAndExpiresByItself(): void
    {
        $this->configure(['gateway' => 'manual', 'manual_instructions' => self::BANK]);
        $owner = $this->loggedIn('ani@example.com');
        $workspaceId = $this->workspaceId('ani@example.com');
        $this->assertContains('Coba gratis 14 hari', $owner->get('/dashboard/billing')->body());
        $this->assertStatus(303, $owner->post('/dashboard/billing/trial', ['plan' => 'starter']));
        $this->assertSame('starter', $this->planCode($workspaceId));
        $owner->post('/dashboard/billing/trial', ['plan' => 'starter']);
        $this->assertTrue(isset($owner->flash('_errors')['plan']), 'only one trial');

        $this->app->db()->run('UPDATE subscriptions SET trial_ends_at = ? WHERE workspace_id = ?', [now_utc(-60), $workspaceId]);
        $this->assertSame('free', $this->planCode($workspaceId));
        $result = $this->app->get(BillingService::class)->expire();
        $this->assertSame(1, $result['subscriptions']);
        $this->assertSame('expired', $this->subscription($workspaceId)['status']);
        $owner->post('/dashboard/billing/trial', ['plan' => 'starter']);
        $this->assertTrue(isset($owner->flash('_errors')['plan']), 'still only one trial');
    }

    public function testOnlyManagersSeeBillingAndInvoicesAreTenantScoped(): void
    {
        $this->configure(['gateway' => 'manual', 'manual_instructions' => self::BANK]);
        $owner = $this->loggedIn('ani@example.com');
        $invoice = $this->buy($owner, 'starter');
        $other = $this->loggedIn('budi@example.com');
        $this->assertStatus(404, $other->get('/dashboard/billing/invoices/' . $invoice['id']));
        $this->assertStatus(404, $other->post('/dashboard/billing/invoices/' . $invoice['id'] . '/cancel'));

        $workspaceId = $this->workspaceId('ani@example.com');
        $userId = (int) $this->app->db()->value("SELECT id FROM users WHERE email = 'budi@example.com'");
        $this->setPlan($workspaceId, 'premium');
        $this->app->get(\Bioz\Models\Workspace::class)->addMember($workspaceId, $userId, 'editor');
        $other->post('/dashboard/workspace/switch', ['workspace_id' => $workspaceId]);
        $this->assertStatus(403, $other->get('/dashboard/billing'));
        $this->assertStatus(403, $other->post('/dashboard/billing/checkout', ['plan' => 'starter', 'cycle' => 'monthly']));
    }
}
