<?php
$canEdit = in_array($app->auth()->workspace()['role'], \Bioz\Controllers\Controller::EDITORS, true);
$canCreate = $canEdit && ($plan['max_bio_pages'] === null || count($pages) < (int) $plan['max_bio_pages']);
?>
<div class="flex flex-wrap items-center gap-3">
    <p class="text-sm text-slate-500"><?= count($pages) ?> / <?= e(format_limit($plan['max_bio_pages'])) ?> halaman bio terpakai</p>
    <?php if ($canCreate): ?>
        <a class="btn-primary ml-auto" href="/dashboard/bio/new">+ Buat halaman</a>
    <?php elseif ($canEdit): ?>
        <a class="link ml-auto text-sm" href="/pricing">Upgrade untuk menambah halaman</a>
    <?php endif; ?>
</div>

<?php if ($pages === []): ?>
    <div class="card mt-4 p-8 text-center">
        <p class="font-semibold">Belum ada halaman bio.</p>
        <p class="mt-1 text-sm text-slate-500">Satu halaman untuk semua link, produk, dan media sosial Anda.</p>
    </div>
<?php endif; ?>

<div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
    <?php foreach ($pages as $item): $url = absolute_url('/' . $item['slug']); ?>
        <article class="card flex flex-col gap-3 p-5">
            <div class="flex items-center gap-3">
                <?php if ($item['avatar_path']): ?>
                    <img class="h-12 w-12 rounded-full object-cover" src="/media/<?= e($item['avatar_path']) ?>" alt="">
                <?php else: ?>
                    <span class="grid h-12 w-12 place-items-center rounded-full bg-brand-100 text-lg font-bold text-brand-800 dark:bg-brand-950 dark:text-brand-200"><?= e(mb_strtoupper(mb_substr($item['display_name'], 0, 1))) ?></span>
                <?php endif; ?>
                <div class="min-w-0">
                    <h2 class="truncate font-bold"><?= e($item['display_name']) ?></h2>
                    <a class="link truncate text-sm" href="<?= e($url) ?>" target="_blank" rel="noopener"><?= e(preg_replace('#^https?://#', '', $url)) ?></a>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                <?php if ($item['suspended_at'] !== null): ?>
                    <span class="badge badge-danger">Ditangguhkan</span>
                <?php elseif ($item['is_published']): ?>
                    <span class="badge badge-success">Terbit</span>
                <?php else: ?>
                    <span class="badge badge-neutral">Draf</span>
                <?php endif; ?>
                <span class="badge badge-neutral"><?= (int) $item['block_count'] ?> blok</span>
                <span class="badge badge-neutral"><?= e(format_number($item['view_count'])) ?> kunjungan</span>
            </div>
            <div class="mt-auto flex gap-2">
                <a class="btn-primary flex-1" href="/dashboard/bio/<?= (int) $item['id'] ?>"><?= $canEdit ? 'Edit' : 'Lihat' ?></a>
                <button type="button" class="btn-secondary" data-copy="<?= e($url) ?>">Salin link</button>
            </div>
        </article>
    <?php endforeach; ?>
</div>
