<?php

declare(strict_types=1);

namespace Bioz\Services\Payments;

use Bioz\Core\Request;

/**
 * Midtrans Snap. Notifications are signed with SHA-512 over order_id +
 * status_code + gross_amount + the Signature Secret Key (before October 2026,
 * and until regenerated, that key equals the Server Key).
 */
final class MidtransGateway extends Gateway
{
    public function label(): string
    {
        return 'Midtrans';
    }

    public function isConfigured(): bool
    {
        return $this->config('midtrans_server_key') !== '';
    }

    public function createPayment(array $invoice, string $description, array $customer, string $method): array
    {
        $amount = (int) $invoice['amount'];
        $body = [
            'transaction_details' => ['order_id' => $invoice['number'], 'gross_amount' => $amount],
            'item_details' => [['id' => 'plan-' . (int) $invoice['plan_id'], 'price' => $amount, 'quantity' => 1, 'name' => mb_substr($description, 0, 50)]],
            'customer_details' => ['first_name' => mb_substr($customer['name'], 0, 50), 'email' => $customer['email']],
            'callbacks' => ['finish' => $this->returnUrl($invoice)],
            'expiry' => ['unit' => 'hours', 'duration' => 24],
        ];
        $host = $this->isProduction() ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
        $data = $this->call('POST', $host . '/snap/v1/transactions', [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($this->config('midtrans_server_key') . ':'),
        ], (string) json_encode($body));

        if (empty($data['redirect_url'])) {
            throw new GatewayException('Midtrans tidak mengembalikan halaman pembayaran.');
        }
        return ['payment_url' => (string) $data['redirect_url'], 'reference' => self::text($data, 'token')];
    }

    public function parseNotification(Request $request): array
    {
        $data = $this->notificationBody($request);
        $order = self::text($data, 'order_id');
        $signed = $order . self::text($data, 'status_code') . self::text($data, 'gross_amount');
        $given = self::text($data, 'signature_key');
        $valid = false;
        // Comma separated so the old and new key both work during a rotation.
        $keys = $this->config('midtrans_signature_key') ?: $this->config('midtrans_server_key');
        foreach (array_filter(array_map('trim', explode(',', $keys))) as $key) {
            $valid = $valid || hash_equals(hash('sha512', $signed . $key), $given);
        }
        if (!$valid) {
            $this->reject();
        }

        $transaction = self::text($data, 'transaction_status');
        $fraud = self::text($data, 'fraud_status');
        if ($transaction === 'settlement' || ($transaction === 'capture' && $fraud === 'accept')) {
            $status = 'paid';
        } elseif (in_array($transaction, ['deny', 'cancel', 'expire', 'failure'], true)) {
            $status = 'failed';
        } elseif (in_array($transaction, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true)) {
            $status = 'refunded';
        } else {
            $status = 'pending';
        }
        $amount = self::text($data, 'gross_amount');
        return [
            'event_id' => (self::text($data, 'transaction_id') ?: $order) . ':' . $transaction . ($fraud !== '' ? ':' . $fraud : ''),
            'type' => $transaction,
            'invoice' => $order,
            'status' => $status,
            'amount' => is_numeric($amount) ? (int) round((float) $amount) : null,
            'reference' => self::text($data, 'transaction_id'),
            'method' => self::text($data, 'payment_type'),
        ];
    }
}
