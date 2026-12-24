<?php

declare(strict_types=1);

namespace Bioz\Controllers\Api;

use Bioz\Controllers\Controller;
use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Services\BillingService;

/** Server-to-server payment notifications. Authenticated by signature, not session. */
final class BillingWebhookController extends Controller
{
    public function receive(Request $request, string $gateway = 'webhook'): Response
    {
        $this->app->rateLimiter()->enforce('billing-hook:' . $request->ip(), 300, 60);
        $result = $this->app->get(BillingService::class)->handleNotification($gateway, $request);
        // Gateways retry until they get a 2xx; "success" is what Tripay expects.
        return Response::json(['success' => true, 'result' => $result]);
    }
}
