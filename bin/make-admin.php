<?php

declare(strict_types=1);

// Usage: php bin/make-admin.php email@domain.com
// Promotes an existing account to super admin (register it in the browser first).
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/core/bootstrap.php';

use Bioz\Models\User;

$email = $argv[1] ?? '';
if ($email === '') {
    fwrite(STDERR, "Pakai: php bin/make-admin.php email@domain.com\n");
    exit(1);
}
$app = bioz_app();
$user = $app->get(User::class)->findByEmail($email);
if ($user === null) {
    fwrite(STDERR, "Tidak ada akun dengan email $email. Daftar dulu lewat /register.\n");
    exit(1);
}
$app->get(User::class)->updateById((int) $user['id'], [
    'role' => 'super_admin',
    'email_verified_at' => $user['email_verified_at'] ?? now_utc(),
    'updated_at' => now_utc(),
]);
echo "$email sekarang super admin. Buka /admin.\n";
