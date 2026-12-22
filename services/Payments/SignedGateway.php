<?php

declare(strict_types=1);

namespace Bioz\Services\Payments;

use Bioz\Core\HttpException;
use Bioz\Core\Request;

/**
 * Generic notification for trusted systems (bank mutation checkers, resellers):
 * JSON {event_id, invoice, status, amount, reference?, method?} signed with
 * HMAC-SHA256 of the raw body in "X-Bioz-Signature: sha256=<hex>".
 */
final class SignedGateway extends Gateway
{
    public function label(): string
    {
        return 'Webhook Bioz';
    }

    public function isConfigured(): bool
    {
        return $this->config('webhook_secret') !== '';
    }

    public function createPayment(array $invoice, string $description, array $customer, string $method): array
    {
        throw new \LogicException('SignedGateway only receives notifications');
    }

    public function parseNotification(Request $request): array
    {
        $secret = $this->config('webhook_secret');
        if ($secret === '') {
            throw new HttpException(404);
        }
        $expected = 'sha256=' . hash_hmac('sha256', $request->rawBody(), $secret);
        if (!hash_equals($expected, $request->header('x-bioz-signature'))) {
            $this->reject();
        }
        $data = $this->notificationBody($request);
        $event = self::text($data, 'event_id');
        $status = self::text($data, 'status');
        if ($event === '' || self::text($data, 'invoice') === '' || !in_array($status, ['paid', 'failed', 'pending', 'refunded'], true)) {
            throw new HttpException(400, 'Wajib ada event_id, invoice, dan status (paid|failed|pending|refunded).', 'invalid_notification');
        }
        $amount = self::text($data, 'amount');
        return [
            'event_id' => mb_substr($event, 0, 190),
            'type' => $status,
            'invoice' => self::text($data, 'invoice'),
            'status' => $status,
            'amount' => is_numeric($amount) ? (int) round((float) $amount) : null,
            'reference' => self::text($data, 'reference'),
            'method' => self::text($data, 'method'),
        ];
    }
}
