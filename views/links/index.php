<?php $canEdit = in_array($app->auth()->workspace()['role'], \Bioz\Controllers\Controller::EDITORS, true); ?>
<div class="flex flex-wrap items-center gap-3">
    <p class="text-sm text-slate-500">
        <?= e(format_number($used)) ?> / <?= e(format_limit($plan['max_links'])) ?> shortlink terpakai
    </p>
    <?php if ($canEdit): ?><a class="btn-primary ml-auto" href="/dashboard/links/new"><?= icon('plus', 'h-4 w-4') ?> Buat shortlink</a><?php endif; ?>
</div>

<form method="get" action="/dashboard/links" class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-[1fr_auto_auto_auto_auto]">
    <input class="input col-span-2 sm:col-span-1" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Cari judul, alias, atau URL" aria-label="Cari">
    <select class="input" name="status" aria-label="Status">
        <option value="">Semua status</option>
        <?php foreach (['active' => 'Aktif', 'disabled' => 'Nonaktif', 'expired' => 'Kedaluwarsa', 'suspended' => 'Ditangguhkan'] as $value => $label): ?>
            <option value="<?= $value ?>"<?= selected($value, $filters['status']) ?>><?= $label ?></option>
        <?php endforeach; ?>
    </select>
    <select class="input" name="kind" aria-label="Jenis">
        <option value="">Semua jenis</option>
        <option value="standard"<?= selected('standard', $filters['kind']) ?>>Biasa</option>
        <option value="affiliate"<?= selected('affiliate', $filters['kind']) ?>>Afiliasi</option>
    </select>
    <select class="input" name="sort" aria-label="Urutkan">
        <option value="">Terbaru</option>
        <option value="clicks"<?= selected('clicks', $filters['sort']) ?>>Klik terbanyak</option>
    </select>
    <button class="btn-secondary">Terapkan</button>
</form>

<div class="card mt-4 divide-y divide-slate-200 dark:divide-slate-800">
    <?php if ($links === []): ?>
        <p class="p-8 text-center text-sm text-slate-500">
            <?= $total === 0 && array_filter($filters) === [] ? 'Belum ada shortlink. Buat yang pertama!' : 'Tidak ada shortlink yang cocok.' ?>
        </p>
    <?php endif; ?>
    <?php foreach ($links as $link): $short = absolute_url('/' . $link['slug']); ?>
        <div class="flex flex-col gap-2 p-4 sm:flex-row sm:items-center">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <a class="truncate font-semibold hover:underline" href="/dashboard/links/<?= (int) $link['id'] ?>"><?= e($link['title'] ?: $link['slug']) ?></a>
                    <?= $view->partial('partials/link-status', ['link' => $link]) ?>
                </div>
                <p class="mt-1 flex items-center gap-2 text-sm">
                    <a class="link truncate" href="<?= e($short) ?>" target="_blank" rel="noopener"><?= e(preg_replace('#^https?://#', '', $short)) ?></a>
                    <button type="button" class="btn-ghost px-2 py-0.5 text-xs" data-copy="<?= e($short) ?>"><?= icon('copy', 'h-3.5 w-3.5') ?> Salin</button>
                    <button type="button" class="btn-ghost px-2 py-0.5 text-xs" data-share="<?= e($short) ?>" data-share-title="<?= e($link['title'] ?: $link['slug']) ?>" aria-label="QR code <?= e($link['slug']) ?>"><?= icon('qr-code', 'h-3.5 w-3.5') ?> QR</button>
                </p>
                <p class="flex items-center gap-1 text-xs text-slate-500"><?= icon('arrow-right', 'h-3.5 w-3.5 shrink-0') ?><span class="truncate"><?= e($link['destination_url']) ?></span></p>
            </div>
            <div class="flex items-center gap-2 sm:justify-end">
                <span class="mr-2 text-sm"><strong><?= e(format_number($link['click_count'])) ?></strong> klik</span>
                <a class="btn-secondary py-1 text-xs" href="/dashboard/links/<?= (int) $link['id'] ?>">Statistik</a>
                <?php if ($canEdit): ?><a class="btn-secondary py-1 text-xs" href="/dashboard/links/<?= (int) $link['id'] ?>/edit">Ubah</a><?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?= $view->partial('partials/pagination', ['page' => $page, 'pages' => $pages, 'query' => $filters, 'path' => '/dashboard/links']) ?>
