<?php

declare(strict_types=1);

use Bioz\Core\Env;

/**
 * Application configuration built from environment variables (.env).
 * Optional overrides: config/local.php returning an array with the same shape.
 */
return static function (string $basePath): array {
    $storage = $basePath . '/storage';
    $env = Env::get('APP_ENV', 'production');
    $url = rtrim((string) Env::get('APP_URL', ''), '/');
    // Links in emails must never come from the (spoofable) Host header in production.
    if ($url === '' && !in_array($env, ['local', 'testing'], true)) {
        $url = 'https://bioz.my.id';
    }

    return [
        'base_path' => $basePath,
        'app' => [
            'name' => Env::get('APP_NAME', 'Bioz'),
            'env' => $env,
            'debug' => Env::bool('APP_DEBUG', false),
            'url' => $url,
            'key' => (string) Env::get('APP_KEY', ''),
            'timezone' => Env::get('APP_TIMEZONE', 'Asia/Jakarta'),
            'force_https' => Env::bool('FORCE_HTTPS', false),
        ],
        'db' => [
            'host' => Env::get('DB_HOST', '127.0.0.1'),
            'port' => (int) Env::get('DB_PORT', '3306'),
            'socket' => Env::get('DB_SOCKET', ''),
            'name' => Env::get('DB_NAME', 'bioz'),
            'user' => Env::get('DB_USER', 'root'),
            'pass' => Env::get('DB_PASS', ''),
        ],
        'session' => [
            'name' => 'bioz_session',
            'lifetime' => (int) Env::get('SESSION_LIFETIME', '10080'),
            'samesite' => Env::get('SESSION_SAMESITE', 'Lax'),
            'secure' => Env::get('SESSION_SECURE', 'auto'),
            'partitioned' => Env::bool('SESSION_PARTITIONED', false),
            'path' => $storage . '/sessions',
        ],
        'security' => [
            'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', (string) Env::get('TRUSTED_PROXIES', ''))))),
            'frame_ancestors' => Env::get('FRAME_ANCESTORS', "'self'"),
            'require_email_verification' => Env::bool('REQUIRE_EMAIL_VERIFICATION', true),
            'registration_enabled' => Env::bool('REGISTRATION_ENABLED', true),
        ],
        'mail' => [
            'driver' => Env::get('MAIL_DRIVER', 'log'),
            'from_address' => Env::get('MAIL_FROM_ADDRESS', 'no-reply@bioz.my.id'),
            'from_name' => Env::get('MAIL_FROM_NAME', 'Bioz'),
            'smtp' => [
                'host' => Env::get('SMTP_HOST', ''),
                'port' => (int) Env::get('SMTP_PORT', '587'),
                'user' => Env::get('SMTP_USER', ''),
                'pass' => Env::get('SMTP_PASS', ''),
                'encryption' => Env::get('SMTP_ENCRYPTION', 'tls'),
            ],
        ],
        'uploads' => [
            'path' => Env::get('UPLOAD_PATH', '') ?: $storage . '/uploads',
            'max_bytes' => (int) Env::get('UPLOAD_MAX_BYTES', (string) (5 * 1024 * 1024)),
            'max_dimension' => (int) Env::get('UPLOAD_MAX_DIMENSION', '1024'),
            'avatar_dimension' => 512,
            'max_pixels' => 24000000,
            'quality' => 82,
        ],
        'billing' => [
            'gateway' => Env::get('BILLING_GATEWAY', 'manual'),
            // false = gateway sandbox URLs
            'production' => Env::bool('BILLING_PRODUCTION', false),
            // Shown on manual invoices; the super admin can override it in the panel.
            'manual_instructions' => str_replace('\\n', "\n", (string) Env::get('MANUAL_PAYMENT_INSTRUCTIONS', '')),
            'webhook_secret' => (string) Env::get('BILLING_WEBHOOK_SECRET', ''),
            'midtrans_server_key' => (string) Env::get('MIDTRANS_SERVER_KEY', ''),
            'midtrans_signature_key' => (string) Env::get('MIDTRANS_SIGNATURE_KEY', ''),
            'xendit_secret_key' => (string) Env::get('XENDIT_SECRET_KEY', ''),
            'xendit_callback_token' => (string) Env::get('XENDIT_CALLBACK_TOKEN', ''),
            'tripay_api_key' => (string) Env::get('TRIPAY_API_KEY', ''),
            'tripay_private_key' => (string) Env::get('TRIPAY_PRIVATE_KEY', ''),
            'tripay_merchant_code' => (string) Env::get('TRIPAY_MERCHANT_CODE', ''),
            'tripay_channels' => Env::get('TRIPAY_CHANNELS', 'QRIS,BRIVA,BNIVA,MANDIRIVA,BCAVA'),
            'past_due_grace_days' => 7,
        ],
        'analytics' => [
            'retention_days' => (int) Env::get('ANALYTICS_RETENTION_DAYS', '400'),
        ],
        'logging' => [
            'path' => $storage . '/logs',
        ],
    ];
};
