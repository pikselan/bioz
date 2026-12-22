<?= $view->partial('partials/admin-tabs', ['tab' => $tab]) ?>
<form method="get" action="/admin/users" class="flex gap-2">
    <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau email" aria-label="Cari pengguna">
    <button class="btn-secondary">Cari</button>
</form>
<?= field_error('user') ?><?= field_error('plan') ?><?= field_error('months') ?>
<p class="mt-3 text-sm text-slate-500"><?= e(format_number($total)) ?> pengguna</p>
<div class="card mt-2 divide-y divide-slate-200 dark:divide-slate-800">
    <?php foreach ($users as $row): ?>
        <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center">
            <div class="min-w-0 flex-1">
                <p class="flex flex-wrap items-center gap-2 font-semibold"><?= e($row['name']) ?>
                    <?php if ($row['role'] === 'super_admin'): ?><span class="badge badge-brand">Super admin</span><?php endif; ?>
                    <?php if ($row['status'] !== 'active'): ?><span class="badge badge-danger">Ditangguhkan</span><?php endif; ?>
                    <?php if ($row['email_verified_at'] === null): ?><span class="badge badge-warning">Belum verifikasi</span><?php endif; ?>
                </p>
                <p class="break-words text-sm text-slate-500"><?= e($row['email']) ?> · <?= e($row['plan_name'] ?? '—') ?> (<?= e($row['subscription_status'] ?? '—') ?>) · <?= (int) $row['link_count'] ?> link · daftar <?= e(format_datetime($row['created_at'], 'd M Y')) ?></p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <?php if ($row['workspace_id'] !== null): ?>
                    <form method="post" action="/admin/workspaces/<?= (int) $row['workspace_id'] ?>/plan" class="flex flex-wrap items-center gap-1">
                        <?= csrf_field() ?>
                        <select class="input w-auto py-1 text-sm" name="plan_id" aria-label="Paket">
                            <?php foreach ($plans as $plan): ?>
                                <option value="<?= (int) $plan['id'] ?>"<?= selected($plan['name'], $row['plan_name']) ?>><?= e($plan['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input class="input w-24 py-1 text-sm" type="number" min="1" max="120" name="months" placeholder="bulan" aria-label="Lama berlaku dalam bulan">
                        <button class="btn-secondary py-1 text-xs">Atur paket</button>
                    </form>
                <?php endif; ?>
                <?php if ($row['role'] !== 'super_admin'): ?>
                    <form method="post" action="/admin/users/<?= (int) $row['id'] ?>/status"<?= $row['status'] === 'active' ? ' data-confirm="Tangguhkan pengguna ini beserta semua tautannya?"' : '' ?>>
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="<?= $row['status'] === 'active' ? 'suspended' : 'active' ?>">
                        <button class="<?= $row['status'] === 'active' ? 'btn-danger' : 'btn-secondary' ?> py-1 text-xs"><?= $row['status'] === 'active' ? 'Tangguhkan' : 'Aktifkan' ?></button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<p class="mt-2 text-xs text-slate-500">"Atur paket" memberi paket tanpa pembayaran. Kosongkan bulan untuk tanpa batas waktu.</p>
<?= $view->partial('partials/pagination', ['page' => $page, 'pages' => $pages, 'query' => ['q' => $q], 'path' => '/admin/users']) ?>
