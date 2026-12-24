<?php

declare(strict_types=1);

namespace Bioz\Services\Payments;

use Bioz\Core\Request;

/** Xendit Invoices. Callbacks carry the account's x-callback-token. */
final class XenditGateway extends Gateway
{
    public function label(): string
    {
        return 'Xendit';
    }

    public function isConfigured(): bool
    {
        return $this->config('xendit_secret_key') !== '' && $this->config('xendit_callback_token') !== '';
    }

    public function createPayment(array $invoice, string $description, array $customer, string $method): array
    {
        $body = [
            'external_id' => $invoice['number'],
            'amount' => (int) $invoice['amount'],
            'currency' => 'IDR',
            'description' => $description,
            'payer_email' => $customer['email'],
            'customer' => ['given_names' => mb_substr($customer['name'], 0, 100), 'email' => $customer['email']],
            'success_redirect_url' => $this->returnUrl($invoice),
            'failure_redirect_url' => $this->returnUrl($invoice),
            'invoice_duration' => 86400,
        ];
        $data = $this->call('POST', 'https://api.xendit.co/v2/invoices', [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($this->config('xendit_secret_key') . ':'),
        ], (string) json_encode($body));

        if (empty($data['invoice_url'])) {
            throw new GatewayException('Xendit tidak mengembalikan halaman pembayaran.');
        }
        return ['payment_url' => (string) $data['invoice_url'], 'reference' => self::text($data, 'id')];
    }

    public function parseNotification(Request $request): array
    {
        $token = $this->config('xendit_callback_token');
        if ($token === '' || !hash_equals($token, $request->header('x-callback-token'))) {
            $this->reject();
        }
        $data = $this->notificationBody($request);
        $state = strtoupper(self::text($data, 'status'));
        $status = in_array($state, ['PAID', 'SETTLED'], true) ? 'paid' : ($state === 'EXPIRED' ? 'failed' : 'pending');
        $amount = self::text($data, 'amount');
        return [
            'event_id' => self::text($data, 'id') . ':' . $state,
            'type' => $state,
            'invoice' => self::text($data, 'external_id'),
            'status' => $status,
            'amount' => is_numeric($amount) ? (int) round((float) $amount) : null,
            'reference' => self::text($data, 'id'),
            'method' => trim(self::text($data, 'payment_method') . ' ' . self::text($data, 'payment_channel')),
        ];
    }
}
