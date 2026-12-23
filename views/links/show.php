<?php $canEdit = in_array($app->auth()->workspace()['role'], \Bioz\Controllers\Controller::EDITORS, true); ?>
<div class="card p-5">
    <div class="flex flex-wrap items-center gap-2"><?= $view->partial('partials/link-status', ['link' => $link]) ?></div>
    <p class="mt-3 flex flex-wrap items-center gap-2">
        <a class="link break-all text-lg" href="<?= e($shortUrl) ?>" target="_blank" rel="noopener"><?= e($shortUrl) ?></a>
        <button type="button" class="btn-secondary py-1 text-xs" data-copy="<?= e($shortUrl) ?>"><?= icon('copy', 'h-4 w-4') ?> Salin</button>
        <button type="button" class="btn-secondary py-1 text-xs" data-share="<?= e($shortUrl) ?>" data-share-title="<?= e($link['title'] ?: $link['slug']) ?>"><?= icon('qr-code', 'h-4 w-4') ?> Bagikan &amp; QR</button>
    </p>
    <p class="mt-1 flex items-start gap-1.5 break-all text-sm text-slate-500"><?= icon('arrow-right', 'mt-0.5 h-4 w-4 shrink-0') ?><span class="min-w-0"><?= e($link['destination_url']) ?></span></p>
    <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
        <div class="flex justify-between gap-3"><dt class="text-slate-500">Dibuat</dt><dd><?= e(format_datetime($link['created_at'])) ?></dd></div>
        <div class="flex justify-between gap-3"><dt class="text-slate-500">Klik terakhir</dt><dd><?= e(format_datetime($link['last_clicked_at'])) ?></dd></div>
        <?php if ($link['expires_at'] !== null): ?>
            <div class="flex justify-between gap-3"><dt class="text-slate-500">Kedaluwarsa</dt><dd><?= e(format_datetime($link['expires_at'])) ?></dd></div>
        <?php endif; ?>
        <?php if ($link['product_price'] !== null): ?>
            <div class="flex justify-between gap-3"><dt class="text-slate-500">Harga produk</dt><dd><?= e(format_idr($link['product_price'])) ?></dd></div>
        <?php endif; ?>
    </dl>
    <?php if ($canEdit): ?>
        <div class="mt-5 flex flex-wrap gap-2">
            <a class="btn-primary" href="/dashboard/links/<?= (int) $link['id'] ?>/edit">Ubah</a>
            <form method="post" action="/dashboard/links/<?= (int) $link['id'] ?>/toggle">
                <?= csrf_field() ?>
                <button class="btn-secondary"><?= $link['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
            </form>
            <form method="post" action="/dashboard/links/<?= (int) $link['id'] ?>/delete" data-confirm="Hapus shortlink ini?" class="ml-auto">
                <?= csrf_field() ?>
                <button class="btn-danger">Hapus</button>
            </form>
        </div>
    <?php endif; ?>
</div>

<div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
    <div class="card p-4"><p class="text-xs text-slate-500">Total klik</p><p class="text-2xl font-black"><?= e(format_number($link['click_count'])) ?></p></div>
    <div class="card p-4"><p class="text-xs text-slate-500">Klik <?= (int) $summary['days'] ?> hari</p><p class="text-2xl font-black"><?= e(format_number($summary['totals']['clicks'])) ?></p></div>
    <div class="card col-span-2 p-4 sm:col-span-1"><p class="text-xs text-slate-500">Pengunjung unik <?= (int) $summary['days'] ?> hari</p><p class="text-2xl font-black"><?= e(format_number($summary['totals']['unique_clicks'])) ?></p></div>
</div>

<div class="card mt-4 p-5">
    <div class="mb-3 flex items-center">
        <h2 class="font-bold">Klik harian</h2>
        <a class="link ml-auto text-sm" href="/dashboard/analytics?link=<?= (int) $link['id'] ?>">Analitik lengkap <?= icon('arrow-right', 'inline h-4 w-4') ?></a>
    </div>
    <?= $view->partial('partials/bar-chart', ['daily' => $summary['daily'], 'key' => 'clicks', 'label' => 'Klik']) ?>
</div>
