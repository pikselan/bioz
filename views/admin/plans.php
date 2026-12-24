<?= $view->partial('partials/admin-tabs', ['tab' => $tab]) ?>
<?php foreach (array_merge(['name', 'price_monthly', 'price_yearly', 'trial_days', 'api_access', 'plan'], array_keys(\Bioz\Models\Plan::LIMITS)) as $field): ?><?= field_error($field) ?><?php endforeach; ?>
<div class="space-y-4">
    <?php foreach ($plans as $plan): $isFree = $plan['code'] === 'free'; ?>
        <details class="card p-5"<?= $plan['code'] === 'starter' ? ' open' : '' ?>>
            <summary class="cursor-pointer font-bold"><?= e($plan['name']) ?> <span class="font-normal text-slate-500">· <?= e(format_idr($plan['price_monthly'])) ?>/bulan · <?= (int) ($counts[$plan['id']] ?? 0) ?> langganan</span></summary>
            <form method="post" action="/admin/plans/<?= (int) $plan['id'] ?>" class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4">
                <?= csrf_field() ?>
                <label class="col-span-2 text-sm"><span class="label">Nama</span><input class="input" name="name" maxlength="80" required value="<?= e($plan['name']) ?>"></label>
                <label class="col-span-2 text-sm"><span class="label">Deskripsi</span><input class="input" name="description" maxlength="500" value="<?= e($plan['description']) ?>"></label>
                <label class="text-sm"><span class="label">Harga/bulan (Rp)</span><input class="input" type="number" min="0" name="price_monthly" value="<?= (int) $plan['price_monthly'] ?>"<?= $isFree ? ' readonly' : '' ?>></label>
                <label class="text-sm"><span class="label">Harga/tahun (0 = tidak ada)</span><input class="input" type="number" min="0" name="price_yearly" value="<?= (int) $plan['price_yearly'] ?>"<?= $isFree ? ' readonly' : '' ?>></label>
                <label class="text-sm"><span class="label">Masa coba (hari)</span><input class="input" type="number" min="0" name="trial_days" value="<?= (int) $plan['trial_days'] ?>"<?= $isFree ? ' readonly' : '' ?>></label>
                <label class="text-sm"><span class="label">Akses API</span>
                    <select class="input" name="api_access">
                        <?php foreach (['none' => 'Tidak ada', 'read' => 'Baca saja', 'full' => 'Penuh'] as $value => $label): ?>
                            <option value="<?= $value ?>"<?= selected($value, $plan['api_access']) ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php foreach (\Bioz\Models\Plan::LIMITS as $column => $label): ?>
                    <label class="text-sm"><span class="label"><?= e($label) ?></span><input class="input" type="number" min="0" name="<?= e($column) ?>" value="<?= e($plan[$column]) ?>"<?= in_array($column, ['max_links', 'max_bio_pages'], true) ? ' placeholder="tanpa batas"' : ' required' ?>></label>
                <?php endforeach; ?>
                <fieldset class="col-span-2 grid gap-1 text-sm sm:grid-cols-2 md:col-span-4 md:grid-cols-3">
                    <legend class="label">Fitur</legend>
                    <?php foreach (\Bioz\Models\Plan::FEATURES as $column => $label): ?>
                        <label class="flex items-center gap-2"><input type="checkbox" name="<?= e($column) ?>" value="1"<?= checked($plan[$column]) ?>> <?= e($label) ?></label>
                    <?php endforeach; ?>
                </fieldset>
                <?php if (!$isFree): ?>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1"<?= checked($plan['is_active']) ?>> Aktif</label>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_public" value="1"<?= checked($plan['is_public']) ?>> Tampil di harga</label>
                <?php endif; ?>
                <div class="col-span-2 flex justify-end md:col-span-4"><button class="btn-primary">Simpan <?= e($plan['name']) ?></button></div>
            </form>
        </details>
    <?php endforeach; ?>
</div>
