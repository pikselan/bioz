<?= $view->partial('partials/admin-tabs', ['tab' => $tab]) ?>
<section class="card p-5">
    <h2 class="font-bold">Tangguhkan / pulihkan langsung</h2>
    <form method="post" action="/admin/moderate" class="mt-3 flex flex-wrap gap-2">
        <?= csrf_field() ?>
        <input class="input w-auto flex-1" name="target" required placeholder="Alamat, mis. bioz.my.id/promo" aria-label="Alamat tautan atau halaman">
        <input class="input w-auto flex-1" name="reason" maxlength="255" placeholder="Alasan (opsional)" aria-label="Alasan">
        <button class="btn-danger" name="action" value="suspend">Tangguhkan</button>
        <button class="btn-secondary" name="action" value="restore">Pulihkan</button>
    </form>
    <?= field_error('target') ?>
</section>

<nav class="mt-4 flex gap-2 text-sm" aria-label="Status laporan">
    <?php foreach (['open' => 'Baru', 'reviewing' => 'Ditinjau', 'resolved' => 'Selesai', 'dismissed' => 'Ditutup', 'all' => 'Semua'] as $value => $label): ?>
        <a class="rounded-lg px-3 py-1 font-semibold <?= $status === $value ? 'bg-slate-200 dark:bg-slate-800' : 'text-slate-500' ?>" href="/admin/reports?status=<?= $value ?>"><?= $label ?></a>
    <?php endforeach; ?>
</nav>
<div class="card mt-2 divide-y divide-slate-200 dark:divide-slate-800">
    <?php if ($reports === []): ?><p class="p-6 text-center text-sm text-slate-500">Tidak ada laporan.</p><?php endif; ?>
    <?php foreach ($reports as $report): ?>
        <?php
        $type = $report['link_id'] !== null ? 'link' : ($report['page_id'] !== null ? 'bio' : null);
        $suspended = $type === 'link' ? $report['link_suspended'] !== null : $report['page_suspended'] !== null;
        ?>
        <div class="p-4 text-sm">
            <p class="flex flex-wrap items-center gap-2">
                <span class="badge badge-warning"><?= e(\Bioz\Controllers\ReportController::REASONS[$report['reason']] ?? $report['reason']) ?></span>
                <span class="break-all font-semibold"><?= e($report['reported_url']) ?></span>
                <?php if ($type !== null && $suspended): ?><span class="badge badge-danger">Ditangguhkan</span><?php endif; ?>
            </p>
            <?php if ($report['destination_url'] !== null): ?><p class="mt-1 break-all text-slate-500">Tujuan: <?= e($report['destination_url']) ?></p><?php endif; ?>
            <?php if ($report['details']): ?><p class="mt-1 whitespace-pre-line"><?= e($report['details']) ?></p><?php endif; ?>
            <p class="mt-1 text-xs text-slate-500"><?= e(format_datetime($report['created_at'])) ?><?= $report['reporter_email'] ? ' · ' . e($report['reporter_email']) : '' ?><?= $report['resolution_note'] ? ' · Catatan: ' . e($report['resolution_note']) : '' ?></p>
            <div class="mt-2 flex flex-wrap gap-2">
                <?php if ($type !== null): ?>
                    <form method="post" action="/admin/moderate">
                        <?= csrf_field() ?>
                        <input type="hidden" name="type" value="<?= $type ?>">
                        <input type="hidden" name="id" value="<?= (int) ($type === 'link' ? $report['link_id'] : $report['page_id']) ?>">
                        <input type="hidden" name="action" value="<?= $suspended ? 'restore' : 'suspend' ?>">
                        <button class="<?= $suspended ? 'btn-secondary' : 'btn-danger' ?> py-1 text-xs"><?= $suspended ? 'Pulihkan' : 'Tangguhkan' ?></button>
                    </form>
                <?php endif; ?>
                <?php if ($report['destination_url'] !== null): ?>
                    <form method="post" action="/admin/blocked-domains" data-confirm="Blokir domain tujuan untuk semua pengguna?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="domain" value="<?= e($report['destination_url']) ?>">
                        <input type="hidden" name="reason" value="Laporan #<?= (int) $report['id'] ?>">
                        <button class="btn-secondary py-1 text-xs">Blokir domain tujuan</button>
                    </form>
                <?php endif; ?>
                <form method="post" action="/admin/reports/<?= (int) $report['id'] ?>" class="ml-auto flex flex-wrap gap-1">
                    <?= csrf_field() ?>
                    <input class="input w-40 py-1 text-xs" name="note" maxlength="500" placeholder="Catatan" aria-label="Catatan">
                    <button class="btn-secondary py-1 text-xs" name="status" value="resolved">Selesai</button>
                    <button class="btn-ghost py-1 text-xs" name="status" value="dismissed">Tutup</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?= $view->partial('partials/pagination', ['page' => $page, 'pages' => $pages, 'query' => ['status' => $status], 'path' => '/admin/reports']) ?>
