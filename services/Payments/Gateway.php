<?php

declare(strict_types=1);

namespace Bioz\Services\Payments;

use Bioz\Core\Application;
use Bioz\Core\HttpException;
use Bioz\Core\Request;

/** A payment provider. Amounts are whole rupiah. */
abstract class Gateway
{
    /** @var Application */
    protected $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    abstract public function label(): string;

    abstract public function isConfigured(): bool;

    /** @return array<string, string> channels the customer picks before paying ([] = chosen on the gateway page) */
    public function methods(): array
    {
        return [];
    }

    /**
     * @param array $invoice invoice row
     * @param array $customer name, email
     * @return array{payment_url: ?string, reference: ?string}
     */
    abstract public function createPayment(array $invoice, string $description, array $customer, string $method): array;

    /**
     * Verify and normalise a server-to-server notification.
     *
     * @return array{event_id: string, type: string, invoice: string, status: string, amount: ?int, reference: string, method: string}
     *         status is paid, failed, pending, refunded or ignored
     * @throws HttpException 403 when the signature is wrong
     */
    abstract public function parseNotification(Request $request): array;

    protected function config(string $key): string
    {
        return (string) $this->app->config()->get('billing.' . $key, '');
    }

    protected function isProduction(): bool
    {
        return (bool) $this->app->config()->get('billing.production', false);
    }

    /** Invoice page the customer returns to after paying. */
    protected function returnUrl(array $invoice): string
    {
        return $this->app->absoluteUrl('/dashboard/billing/invoices/' . (int) $invoice['id']);
    }

    protected function webhookUrl(string $name): string
    {
        return $this->app->absoluteUrl('/api/v1/webhooks/billing/' . $name);
    }

    /** Send a request and decode the JSON answer. */
    protected function call(string $method, string $url, array $headers, string $body): array
    {
        $response = $this->app->http()->request($method, $url, $headers, $body, ['timeout' => 20]);
        $data = json_decode($response['body'], true);
        if ($response['status'] < 200 || $response['status'] >= 300 || !is_array($data)) {
            $this->app->logger()->error('Payment gateway request failed', [
                'url' => $url,
                'status' => $response['status'],
                'error' => $response['error'],
                'body' => substr($response['body'], 0, 500),
            ]);
            throw new GatewayException('Gateway pembayaran tidak merespons dengan benar.');
        }
        return $data;
    }

    protected function notificationBody(Request $request): array
    {
        $data = json_decode($request->rawBody(), true);
        if (!is_array($data)) {
            throw new HttpException(400, 'Notifikasi tidak valid.', 'invalid_notification');
        }
        return $data;
    }

    protected function reject(): void
    {
        throw new HttpException(403, 'Tanda tangan notifikasi tidak cocok.', 'invalid_signature');
    }

    protected static function text(array $data, string $key): string
    {
        return isset($data[$key]) && is_scalar($data[$key]) ? (string) $data[$key] : '';
    }
}
