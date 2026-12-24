<?php
/** @var array $keys, $webhooks, $plan; ?string $newToken */
$apiAllowed = $plan['api_access'] !== 'none';
$oldScopes = (array) old('scopes', ['read']);
$oldEvents = (array) old('events', ['link.created']);
?>
<p class="text-sm text-slate-500">Hubungkan Bioz dengan aplikasi lain lewat REST API dan webhook. <a class="link" href="/dashboard/api/docs" target="_blank" rel="noopener">Baca panduan API</a></p>
<?= field_error('quota') ?>

<?php if ($newToken !== null): ?>
    <div class="card mt-4 border-emerald-400 p-4" role="status">
        <p class="font-semibold">API key baru Anda</p>
        <p class="mt-1 text-sm text-slate-500">Salin sekarang. Key ini tidak akan ditampilkan lagi.</p>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <code class="min-w-0 flex-1 break-all rounded-lg bg-slate-100 px-3 py-2 text-sm dark:bg-slate-800"><?= e($newToken) ?></code>
            <button type="button" class="btn-primary" data-copy="<?= e($newToken) ?>">Salin</button>
        </div>
    </div>
<?php endif; ?>

<section class="mt-6">
    <h2 class="text-lg font-bold">API key</h2>
    <?php if (!$apiAllowed): ?>
        <div class="card mt-3 p-5 text-sm">Akses API tersedia mulai paket Starter (baca) dan Premium (baca dan tulis). <a class="link" href="/dashboard/billing">Lihat paket</a></div>
    <?php else: ?>
        <form method="post" action="/dashboard/api/keys" class="card mt-3 space-y-3 p-4">
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="label" for="key-name">Nama</label>
                    <input class="input" id="key-name" name="name" maxlength="80" required placeholder="mis. Toko otomatis" value="<?= e(old('name')) ?>">
                    <?= field_error('name') ?>
                </div>
                <div>
                    <label class="label" for="key-expiry">Masa berlaku</label>
                    <select class="input" id="key-expiry" name="expires_in">
                        <?php foreach (\Bioz\Controllers\DeveloperController::EXPIRY_DAYS as $value => $label): ?>
                            <option value="<?= e((string) $value) ?>"<?= selected((string) $value, old('expires_in', '')) ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error('expires_in') ?>
                </div>
            </div>
            <fieldset>
                <legend class="label">Izin</legend>
                <?php foreach (\Bioz\Models\ApiKey::SCOPES as $scope => $label): ?>
                    <?php $locked = $plan['api_access'] !== 'full' && in_array($scope, \Bioz\Models\ApiKey::WRITE_SCOPES, true); ?>
                    <label class="mr-4 inline-flex items-center gap-2 py-1 text-sm <?= $locked ? 'opacity-50' : '' ?>">
                        <input type="checkbox" name="scopes[]" value="<?= e($scope) ?>"<?= checked(!$locked && in_array($scope, $oldScopes, true)) ?><?= $locked ? ' disabled' : '' ?>>
                        <span><?= e($label) ?> <code class="text-xs text-slate-500"><?= e($scope) ?></code></span>
                    </label>
                <?php endforeach; ?>
                <?= field_error('scopes') ?>
            </fieldset>
            <div class="flex flex-wrap items-center gap-3">
                <button class="btn-primary">Buat API key</button>
                <span class="text-xs text-slate-500"><?= count($keys) ?> / <?= (int) $plan['max_api_keys'] ?> key</span>
            </div>
            <?= csrf_field() ?>
        </form>
    <?php endif; ?>

    <?php foreach ($keys as $key): ?>
        <div class="card mt-3 flex flex-wrap items-center gap-3 p-4">
            <div class="min-w-0 flex-1">
                <p class="font-semibold"><?= e($key['name']) ?> <code class="ml-1 text-xs text-slate-500"><?= e($key['prefix']) ?>…</code></p>
                <p class="break-words text-xs text-slate-500">
                    <?= e($key['scopes']) ?> ·
                    <?= $key['last_used_at'] === null ? 'belum dipakai' : 'terakhir dipakai ' . e(format_datetime($key['last_used_at'])) ?>
                    <?php if ($key['expires_at'] !== null): ?> · <?= $key['expires_at'] <= now_utc() ? 'kedaluwarsa' : 'berlaku sampai ' . e(format_datetime($key['expires_at'])) ?><?php endif; ?>
                </p>
            </div>
            <form method="post" action="/dashboard/api/keys/<?= (int) $key['id'] ?>/revoke" data-confirm="Cabut key ini?">
                <?= csrf_field() ?>
                <button class="btn-ghost-danger">Cabut</button>
            </form>
        </div>
    <?php endforeach; ?>
</section>

<section class="mt-8" id="webhooks">
    <h2 class="text-lg font-bold">Webhook</h2>
    <?php if (empty($plan['feature_webhooks'])): ?>
        <div class="card mt-3 p-5 text-sm">Webhook tersedia di paket Premium. <a class="link" href="/dashboard/billing">Lihat paket</a>
            <?php if ($webhooks !== []): ?><p class="mt-2 text-amber-700 dark:text-amber-300">Webhook di bawah tidak menerima kejadian selama paket ini.</p><?php endif; ?>
        </div>
    <?php else: ?>
        <form method="post" action="/dashboard/api/webhooks" class="card mt-3 space-y-3 p-4">
            <div>
                <label class="label" for="webhook-url">URL tujuan</label>
                <input class="input" id="webhook-url" name="url" type="url" required placeholder="https://contoh.com/webhook/bioz" value="<?= e(old('url')) ?>">
                <?= field_error('url') ?>
            </div>
            <fieldset>
                <legend class="label">Kejadian</legend>
                <?php foreach (\Bioz\Models\WebhookEndpoint::EVENTS as $event => $label): ?>
                    <label class="mr-4 inline-flex items-center gap-2 py-1 text-sm">
                        <input type="checkbox" name="events[]" value="<?= e($event) ?>"<?= checked(in_array($event, $oldEvents, true)) ?>>
                        <span><?= e($label) ?> <code class="text-xs text-slate-500"><?= e($event) ?></code></span>
                    </label>
                <?php endforeach; ?>
                <?= field_error('events') ?>
            </fieldset>
            <button class="btn-primary">Tambah webhook</button>
            <?= csrf_field() ?>
        </form>
    <?php endif; ?>

    <?php foreach ($webhooks as $webhook): ?>
        <div class="card mt-3 space-y-3 p-4">
            <div class="flex flex-wrap items-center gap-2">
                <p class="min-w-0 flex-1 break-all font-semibold"><?= e($webhook['url']) ?></p>
                <span class="badge <?= $webhook['is_active'] ? 'badge-success' : 'badge-neutral' ?>"><?= $webhook['is_active'] ? 'Aktif' : 'Nonaktif' ?></span>
            </div>
            <p class="break-words text-xs text-slate-500">
                <?= e(str_replace(',', ', ', $webhook['events'])) ?>
                <?php if ((int) $webhook['failure_count'] > 0): ?> · <?= (int) $webhook['failure_count'] ?> kegagalan beruntun<?php endif; ?>
            </p>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs text-slate-500">Secret: <code><?= e(substr($webhook['secret'], 0, 12)) ?>…</code></span>
                <button type="button" class="btn-ghost text-xs" data-copy="<?= e($webhook['secret']) ?>">Salin secret</button>
            </div>
            <?php if ($webhook['deliveries'] !== []): ?>
                <ul class="space-y-1 text-xs">
                    <?php foreach ($webhook['deliveries'] as $delivery): ?>
                        <li class="flex flex-wrap gap-x-2">
                            <span class="badge <?= $delivery['status'] === 'delivered' ? 'badge-success' : ($delivery['status'] === 'failed' ? 'badge-danger' : 'badge-warning') ?>"><?= $delivery['status'] === 'delivered' ? 'Terkirim' : ($delivery['status'] === 'failed' ? 'Gagal' : 'Menunggu') ?></span>
                            <code><?= e($delivery['event']) ?></code>
                            <span class="text-slate-500"><?= e(format_datetime($delivery['created_at'])) ?><?= $delivery['response_code'] !== null ? ' · HTTP ' . (int) $delivery['response_code'] : '' ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <div class="flex flex-wrap justify-end gap-2">
                <form method="post" action="/dashboard/api/webhooks/<?= (int) $webhook['id'] ?>/test">
                    <?= csrf_field() ?>
                    <button class="btn-secondary">Kirim uji</button>
                </form>
                <form method="post" action="/dashboard/api/webhooks/<?= (int) $webhook['id'] ?>/toggle">
                    <?= csrf_field() ?>
                    <button class="btn-secondary"><?= $webhook['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                </form>
                <form method="post" action="/dashboard/api/webhooks/<?= (int) $webhook['id'] ?>/delete" data-confirm="Hapus webhook?">
                    <?= csrf_field() ?>
                    <button class="btn-ghost-danger">Hapus</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</section>
