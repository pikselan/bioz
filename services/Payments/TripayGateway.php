<?php

declare(strict_types=1);

namespace Bioz\Services\Payments;

use Bioz\Core\Request;

/** Tripay closed payments. Requests and callbacks are HMAC-SHA256 signed. */
final class TripayGateway extends Gateway
{
    const CHANNEL_NAMES = [
        'QRIS' => 'QRIS', 'QRIS2' => 'QRIS', 'QRISC' => 'QRIS',
        'BRIVA' => 'BRI Virtual Account', 'BNIVA' => 'BNI Virtual Account', 'BCAVA' => 'BCA Virtual Account',
        'MANDIRIVA' => 'Mandiri Virtual Account', 'PERMATAVA' => 'Permata Virtual Account', 'BSIVA' => 'BSI Virtual Account',
        'ALFAMART' => 'Alfamart', 'INDOMARET' => 'Indomaret', 'OVO' => 'OVO', 'DANA' => 'DANA', 'SHOPEEPAY' => 'ShopeePay',
    ];

    public function label(): string
    {
        return 'Tripay';
    }

    public function isConfigured(): bool
    {
        return $this->config('tripay_api_key') !== '' && $this->config('tripay_private_key') !== '' && $this->config('tripay_merchant_code') !== '';
    }

    /** Channel codes must be enabled in the merchant account (TRIPAY_CHANNELS). */
    public function methods(): array
    {
        $methods = [];
        foreach (array_filter(array_map('trim', explode(',', $this->config('tripay_channels')))) as $code) {
            $methods[$code] = self::CHANNEL_NAMES[$code] ?? $code;
        }
        return $methods;
    }

    public function createPayment(array $invoice, string $description, array $customer, string $method): array
    {
        $amount = (int) $invoice['amount'];
        $body = [
            'method' => $method,
            'merchant_ref' => $invoice['number'],
            'amount' => $amount,
            'customer_name' => mb_substr($customer['name'], 0, 100),
            'customer_email' => $customer['email'],
            'order_items' => [['name' => $description, 'price' => $amount, 'quantity' => 1]],
            'callback_url' => $this->webhookUrl('tripay'),
            'return_url' => $this->returnUrl($invoice),
            'expired_time' => time() + 86400,
            'signature' => hash_hmac('sha256', $this->config('tripay_merchant_code') . $invoice['number'] . $amount, $this->config('tripay_private_key')),
        ];
        $base = $this->isProduction() ? 'https://tripay.co.id/api' : 'https://tripay.co.id/api-sandbox';
        $data = $this->call('POST', $base . '/transaction/create', [
            'Accept: application/json',
            'Content-Type: application/x-www-form-urlencoded',
            'Authorization: Bearer ' . $this->config('tripay_api_key'),
        ], http_build_query($body));

        if (empty($data['success']) || empty($data['data']['checkout_url'])) {
            throw new GatewayException('Tripay menolak transaksi: ' . self::text($data, 'message'));
        }
        return ['payment_url' => (string) $data['data']['checkout_url'], 'reference' => self::text($data['data'], 'reference')];
    }

    public function parseNotification(Request $request): array
    {
        $key = $this->config('tripay_private_key');
        $expected = hash_hmac('sha256', $request->rawBody(), $key);
        if ($key === '' || !hash_equals($expected, $request->header('x-callback-signature'))) {
            $this->reject();
        }
        $data = $this->notificationBody($request);
        $event = $request->header('x-callback-event');
        $state = strtoupper(self::text($data, 'status'));
        $map = ['PAID' => 'paid', 'FAILED' => 'failed', 'EXPIRED' => 'failed', 'REFUND' => 'refunded'];
        $status = $event !== 'payment_status' ? 'ignored' : ($map[$state] ?? 'pending');
        $total = self::text($data, 'total_amount');
        return [
            'event_id' => self::text($data, 'reference') . ':' . $state,
            'type' => $event . ':' . $state,
            'invoice' => self::text($data, 'merchant_ref'),
            'status' => $status,
            // total_amount includes the fee charged to the customer.
            'amount' => is_numeric($total) ? (int) $total - (int) self::text($data, 'fee_customer') : null,
            'reference' => self::text($data, 'reference'),
            'method' => self::text($data, 'payment_method_code') ?: self::text($data, 'payment_method'),
        ];
    }
}
