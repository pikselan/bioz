<?php
/** @var array|null $link */
$value = static function (string $key, $default = '') use ($link) {
    return old($key, $link[$key] ?? $default);
};
$locked = static function (string $feature) use ($plan) {
    return empty($plan[$feature]);
};
$upgrade = static function (string $feature) use ($plan) {
    return empty($plan[$feature]) ? '<a class="link" href="/dashboard/billing">Upgrade</a> untuk memakai fitur ini.' : '';
};
$kind = $value('kind', 'standard');
$rules = $link && $link['routing_rules'] ? (json_decode($link['routing_rules'], true) ?: []) : [];
$oldTypes = old('route_type', null);
if (is_array($oldTypes)) {
    $rules = [];
    foreach ($oldTypes as $i => $type) {
        $rules[] = ['type' => $type, 'value' => old('route_value')[$i] ?? '', 'url' => old('route_url')[$i] ?? ''];
    }
}
$rows = array_pad($rules, max(3, count($rules) + 1), ['type' => 'country', 'value' => '', 'url' => '']);
$rows = array_slice($rows, 0, \Bioz\Services\LinkService::MAX_ROUTES);
$action = $link ? '/dashboard/links/' . (int) $link['id'] : '/dashboard/links';
// After a validation error, unchecked boxes are simply absent from old input.
$resubmitted = old('url', null) !== null;
$isActive = $resubmitted ? old('is_active', '') === '1' : ($link === null || $link['is_active']);
$interstitial = $resubmitted ? old('show_interstitial', '') === '1' : ($link !== null && $link['show_interstitial']);
?>
<form method="post" action="<?= e($action) ?>" class="mx-auto max-w-3xl space-y-4">
    <?= csrf_field() ?>
    <section class="card space-y-4 p-5">
        <?= field_error('quota') ?>
        <div>
            <label class="label" for="url">URL tujuan</label>
            <input class="input" id="url" name="url" inputmode="url" required maxlength="2048" placeholder="https://shopee.co.id/produk-anda" value="<?= e($value('url', $link['destination_url'] ?? '')) ?>">
            <?= field_error('url') ?>
        </div>
        <div>
            <label class="label" for="alias">Alias <span class="font-normal text-slate-500">(opsional)</span></label>
            <div class="flex items-center gap-2">
                <span class="shrink-0 text-sm text-slate-500"><?= e(preg_replace('#^https?://#', '', absolute_url('/'))) ?></span>
                <input class="input" id="alias" name="alias" maxlength="64" pattern="[A-Za-z0-9][A-Za-z0-9_\-]{2,63}" placeholder="<?= $link ? e($link['slug']) : 'promo-akhir-tahun' ?>"
                       value="<?= e(old('alias', '')) ?>"<?= $locked('feature_custom_alias') ? ' disabled' : '' ?>>
            </div>
            <?= field_error('alias') ?>
            <p class="hint">
                <?php if ($link): ?>Kosongkan untuk tetap memakai <code><?= e($link['slug']) ?></code>. Mengganti alias membuat tautan lama tidak berfungsi.<?php else: ?>Kosongkan untuk kode acak.<?php endif; ?>
                <?= $upgrade('feature_custom_alias') ?>
            </p>
        </div>
        <div>
            <label class="label" for="title">Judul <span class="font-normal text-slate-500">(hanya untuk Anda)</span></label>
            <input class="input" id="title" name="title" maxlength="190" value="<?= e($value('title')) ?>">
        </div>
        <fieldset>
            <legend class="label">Jenis</legend>
            <div class="flex flex-wrap gap-4 text-sm">
                <label class="flex items-center gap-2"><input type="radio" name="kind" value="standard"<?= checked($kind !== 'affiliate') ?>> Shortlink biasa</label>
                <label class="flex items-center gap-2"><input type="radio" name="kind" value="affiliate"<?= checked($kind === 'affiliate') ?>> Link afiliasi</label>
            </div>
        </fieldset>
    </section>

    <details class="card p-5"<?= $kind === 'affiliate' || !empty($link['product_name']) || !empty($link['utm_source']) ? ' open' : '' ?>>
        <summary class="cursor-pointer font-bold">Produk, UTM &amp; sub-ID</summary>
        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="label" for="product_name">Nama produk</label>
                <input class="input" id="product_name" name="product_name" maxlength="190" value="<?= e($value('product_name')) ?>">
            </div>
            <div>
                <label class="label" for="product_price">Harga (Rp)</label>
                <input class="input" id="product_price" name="product_price" inputmode="decimal" placeholder="150.000"
                       value="<?= e(old('product_price', ($link['product_price'] ?? null) !== null ? format_number($link['product_price']) : '')) ?>">
                <?= field_error('product_price') ?>
            </div>
            <div>
                <label class="label" for="marketplace">Marketplace</label>
                <select class="input" id="marketplace" name="marketplace">
                    <option value="">Otomatis dari URL</option>
                    <?php foreach (\Bioz\Models\Link::MARKETPLACES as $key => $label): ?>
                        <option value="<?= $key ?>"<?= selected($key, $value('marketplace')) ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="label" for="sub_id_param">Parameter sub-ID</label>
                <input class="input" id="sub_id_param" name="sub_id_param" maxlength="32" placeholder="sub_id" value="<?= e($value('sub_id_param')) ?>"<?= $locked('feature_utm_builder') ? ' disabled' : '' ?>>
                <?= field_error('sub_id_param') ?>
            </div>
            <div>
                <label class="label" for="sub_id">Nilai sub-ID</label>
                <input class="input" id="sub_id" name="sub_id" maxlength="100" placeholder="otomatis = alias" value="<?= e($value('sub_id')) ?>"<?= $locked('feature_utm_builder') ? ' disabled' : '' ?>>
                <?= field_error('sub_id') ?>
            </div>
            <?php foreach (['utm_source' => 'UTM source', 'utm_medium' => 'UTM medium', 'utm_campaign' => 'UTM campaign', 'utm_term' => 'UTM term', 'utm_content' => 'UTM content'] as $key => $label): ?>
                <div>
                    <label class="label" for="<?= $key ?>"><?= $label ?></label>
                    <input class="input" id="<?= $key ?>" name="<?= $key ?>" maxlength="100" value="<?= e($value($key)) ?>"<?= $locked('feature_utm_builder') ? ' disabled' : '' ?>>
                    <?= field_error($key) ?>
                </div>
            <?php endforeach; ?>
            <p class="hint sm:col-span-2">Parameter yang sudah ada di URL tujuan tidak ditimpa. <?= $upgrade('feature_utm_builder') ?></p>
        </div>
    </details>

    <details class="card p-5"<?= $link !== null ? ' open' : '' ?>>
        <summary class="cursor-pointer font-bold">Pengaturan lanjutan</summary>
        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="is_active" value="1"<?= checked($isActive) ?>> Tautan aktif</label>
            <div>
                <label class="label" for="redirect_type">Tipe redirect</label>
                <select class="input" id="redirect_type" name="redirect_type">
                    <option value="302"<?= selected(302, $value('redirect_type', 302)) ?>>302 (sementara, disarankan)</option>
                    <option value="301"<?= selected(301, $value('redirect_type', 302)) ?>>301 (permanen, di-cache browser)</option>
                </select>
            </div>
            <div>
                <label class="label" for="expires_at">Kedaluwarsa pada</label>
                <input class="input" type="datetime-local" id="expires_at" name="expires_at" value="<?= e(old('expires_at', datetime_local($link['expires_at'] ?? null))) ?>"<?= $locked('feature_link_expiry') ? ' disabled' : '' ?>>
                <?= field_error('expires_at') ?>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="expired_url">Arahkan ke sini setelah kedaluwarsa <span class="font-normal text-slate-500">(opsional)</span></label>
                <input class="input" id="expired_url" name="expired_url" inputmode="url" maxlength="2048" value="<?= e($value('expired_url')) ?>"<?= $locked('feature_link_expiry') ? ' disabled' : '' ?>>
                <?= field_error('expired_url') ?>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="password">Password tautan</label>
                <input class="input" type="password" id="password" name="password" maxlength="72" autocomplete="new-password"
                       placeholder="<?= !empty($link['password_hash']) ? 'Biarkan kosong untuk tidak mengubah' : 'Tanpa password' ?>"<?= $locked('feature_link_password') ? ' disabled' : '' ?>>
                <?= field_error('password') ?>
                <?php if (!empty($link['password_hash'])): ?>
                    <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_password" value="1"> Hapus password</label>
                <?php endif; ?>
                <p class="hint"><?= $upgrade('feature_link_password') ?></p>
            </div>
            <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="show_interstitial" value="1"<?= checked($interstitial) ?>> Tampilkan halaman perantara (disclosure) sebelum redirect</label>
            <div class="sm:col-span-2">
                <label class="label" for="disclosure_text">Teks disclosure</label>
                <textarea class="input" id="disclosure_text" name="disclosure_text" rows="2" maxlength="500" placeholder="<?= e(\Bioz\Services\LinkService::DEFAULT_DISCLOSURE) ?>"><?= e($value('disclosure_text')) ?></textarea>
            </div>
        </div>
    </details>

    <details class="card p-5"<?= $rules !== [] ? ' open' : '' ?>>
        <summary class="cursor-pointer font-bold">Routing negara / perangkat / OS</summary>
        <p class="hint mt-2">Aturan pertama yang cocok dipakai; selain itu pengunjung ke URL tujuan. Negara memerlukan CDN/proxy tepercaya (mis. Cloudflare). <?= $upgrade('feature_routing') ?></p>
        <?= field_error('routing_rules') ?>
        <div class="mt-3 space-y-2">
            <?php foreach ($rows as $rule): ?>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-[10rem_8rem_1fr]">
                    <select class="input" name="route_type[]" aria-label="Jenis aturan"<?= $locked('feature_routing') ? ' disabled' : '' ?>>
                        <?php foreach (\Bioz\Services\LinkService::ROUTE_TYPES as $key => $label): ?>
                            <option value="<?= $key ?>"<?= selected($key, $rule['type']) ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input class="input" name="route_value[]" maxlength="10" placeholder="ID / mobile / ios" aria-label="Nilai" value="<?= e($rule['value']) ?>"<?= $locked('feature_routing') ? ' disabled' : '' ?>>
                    <input class="input" name="route_url[]" inputmode="url" maxlength="2048" placeholder="URL untuk yang cocok" aria-label="URL aturan" value="<?= e($rule['url']) ?>"<?= $locked('feature_routing') ? ' disabled' : '' ?>>
                </div>
            <?php endforeach; ?>
        </div>
    </details>

    <div class="flex justify-end gap-2">
        <a class="btn-ghost" href="<?= $link ? '/dashboard/links/' . (int) $link['id'] : '/dashboard/links' ?>">Batal</a>
        <button class="btn-primary"><?= $link ? 'Simpan' : 'Buat shortlink' ?></button>
    </div>
</form>
