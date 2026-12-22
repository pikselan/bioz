<?= $view->partial('partials/admin-tabs', ['tab' => $tab]) ?>
<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    <?php
    $cards = [
        'Pengguna' => format_number($stats['users']) . ' (+' . format_number($stats['users_30d']) . ' / 30 hari)',
        'Shortlink' => format_number($stats['links']),
        'Halaman bio' => format_number($stats['pages']),
        'Klik 30 hari' => format_number($stats['clicks_30d']),
        'Pendapatan 30 hari' => format_idr($stats['revenue_30d']),
    ];
    ?>
    <?php foreach ($cards as $label => $value): ?>
        <div class="card p-4"><p class="text-xs text-slate-500"><?= e($label) ?></p><p class="text-xl font-black"><?= e($value) ?></p></div>
    <?php endforeach; ?>
    <a class="card p-4 hover:border-brand-500" href="/admin/payments?status=awaiting_confirmation">
        <p class="text-xs text-slate-500">Menunggu konfirmasi</p><p class="text-xl font-black"><?= (int) $stats['awaiting'] ?></p>
    </a>
    <a class="card p-4 hover:border-brand-500" href="/admin/reports">
        <p class="text-xs text-slate-500">Laporan belum selesai</p><p class="text-xl font-black"><?= (int) $stats['reports'] ?></p>
    </a>
</div>
<section class="card mt-4 p-5">
    <h2 class="font-bold">Pelanggan per paket</h2>
    <ul class="mt-2 text-sm">
        <?php foreach ($stats['plans'] as $row): ?>
            <li class="flex justify-between py-1"><span><?= e($row['name']) ?></span><strong><?= e(format_number($row['total'])) ?></strong></li>
        <?php endforeach; ?>
    </ul>
</section>
