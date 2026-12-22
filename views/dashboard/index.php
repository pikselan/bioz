<?php
/** @var array $workspace, $plan, $usage, $summary, $pages */
$canEdit = in_array($workspace['role'], \Bioz\Controllers\Controller::EDITORS, true);
$totals = $summary['totals'];
?>
<div class="flex flex-wrap items-center gap-3">
    <div class="min-w-0">
        <h2 class="truncate text-xl font-bold">Halo, <?= e($app->auth()->user()['name']) ?> 👋</h2>
        <p class="truncate text-sm text-slate-500">Workspace <?= e($workspace['name']) ?> · paket <?= e($plan['name']) ?></p>
    </div>
    <?php if ($canEdit): ?>
        <div class="ml-auto flex gap-2">
            <a class="btn-primary" href="/dashboard/links/new">+ Shortlink</a>
            <a class="btn-secondary" href="/dashboard/bio/new">+ Halaman bio</a>
        </div>
    <?php endif; ?>
</div>

<div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <div class="card p-4"><p class="text-xs text-slate-500">Klik <?= (int) $summary['days'] ?> hari</p><p class="text-2xl font-black"><?= e(format_number($totals['clicks'])) ?></p></div>
    <div class="card p-4"><p class="text-xs text-slate-500">Tayangan bio <?= (int) $summary['days'] ?> hari</p><p class="text-2xl font-black"><?= e(format_number($totals['views'])) ?></p></div>
    <a class="card p-4 hover:border-brand-500" href="/dashboard/links"><p class="text-xs text-slate-500">Shortlink</p><p class="text-2xl font-black"><?= e(format_number($usage['links'])) ?><span class="text-sm font-normal text-slate-500"> / <?= e(format_limit($plan['max_links'])) ?></span></p></a>
    <a class="card p-4 hover:border-brand-500" href="/dashboard/bio"><p class="text-xs text-slate-500">Halaman bio</p><p class="text-2xl font-black"><?= e(format_number($usage['bio_pages'])) ?><span class="text-sm font-normal text-slate-500"> / <?= e(format_limit($plan['max_bio_pages'])) ?></span></p></a>
</div>

<div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
    <section class="card p-5 lg:col-span-2">
        <div class="mb-3 flex items-center">
            <h3 class="font-bold">Klik harian</h3>
            <a class="link ml-auto text-sm" href="/dashboard/analytics">Analitik lengkap →</a>
        </div>
        <?= $view->partial('partials/bar-chart', ['daily' => $summary['daily'], 'key' => 'clicks', 'label' => 'Klik']) ?>
    </section>
    <section class="card p-5">
        <h3 class="font-bold">Halaman bio Anda</h3>
        <?php if ($pages === []): ?>
            <p class="mt-2 text-sm text-slate-500">Belum ada. Buat halaman untuk bio Instagram atau TikTok Anda.</p>
        <?php endif; ?>
        <ul class="mt-2 space-y-2 text-sm">
            <?php foreach (array_slice($pages, 0, 5) as $item): ?>
                <li class="flex items-center gap-2">
                    <a class="link min-w-0 flex-1 truncate" href="/dashboard/bio/<?= (int) $item['id'] ?>">/<?= e($item['slug']) ?></a>
                    <button type="button" class="btn-ghost px-2 py-0.5 text-xs" data-copy="<?= e(absolute_url('/' . $item['slug'])) ?>">Salin</button>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
