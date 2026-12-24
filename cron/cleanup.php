<?php

declare(strict_types=1);

// Housekeeping: webhook retries, subscription/invoice expiry, plus purging of expired rate-limit buckets,
// sessions, tokens, old analytics and webhook logs.
// Cron (every 5 minutes): */5 * * * * php /path/to/bioz/cron/cleanup.php >/dev/null 2>&1
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/core/bootstrap.php';

use Bioz\Models\UserSession;
use Bioz\Models\UserToken;
use Bioz\Models\WebhookDelivery;
use Bioz\Services\AnalyticsService;
use Bioz\Services\BillingService;
use Bioz\Services\LinkService;
use Bioz\Services\WebhookService;

$app = bioz_app();

try {
    $report = [
        'rate_limits' => $app->rateLimiter()->purgeExpired(),
        'user_sessions' => $app->get(UserSession::class)->purgeExpired(),
        'user_tokens' => $app->get(UserToken::class)->purgeExpired(),
        'click_events' => $app->get(AnalyticsService::class)->purgeOlderThan(max(30, (int) $app->config()->get('analytics.retention_days'))),
        'webhook_deliveries' => $app->get(WebhookDelivery::class)->purgeOld(),
    ];
    $webhooks = $app->get(WebhookService::class)->retryDue();
    echo 'webhook: ' . $webhooks['delivered'] . ' terkirim, ' . $webhooks['failed'] . " gagal\n";
    $report['guest_shortlinks'] = $app->get(LinkService::class)->purgeExpiredGuestTrials();
    $billing = $app->get(BillingService::class)->expire();
    echo 'penagihan: ' . $billing['subscriptions'] . ' langganan berakhir, ' . $billing['invoices'] . " invoice kedaluwarsa\n";
} catch (Throwable $exception) {
    $app->logger()->exception($exception);
    fwrite(STDERR, 'Cleanup failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}

foreach ($report as $table => $count) {
    echo $table . ': ' . $count . " baris dihapus\n";
}
