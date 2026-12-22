<?php

declare(strict_types=1);

namespace Bioz\Services\Payments;

use Bioz\Core\HttpException;
use Bioz\Core\Request;

/** Bank transfer confirmed by the super admin. No external service. */
final class ManualGateway extends Gateway
{
    public function label(): string
    {
        return 'Transfer manual';
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function createPayment(array $invoice, string $description, array $customer, string $method): array
    {
        return ['payment_url' => null, 'reference' => null];
    }

    public function parseNotification(Request $request): array
    {
        throw new HttpException(404);
    }
}
