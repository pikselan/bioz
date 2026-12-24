<?php
/** @var array $plan, $summary, $links, $pages, $ranges; ?array $link, $page; int $days; bool $advanced */
$totals = $summary['totals'];
$query = array_filter(['link' => $link['id'] ?? null, 'page' => $page['id'] ?? null]);
$exportUrl = static function (string $format) use ($query, $days) {
    return '/dashboard/analytics/export?' . http_build_query($query + ['days' => $days, 'format' => $format]);
};
$countries = static function (string $code) {
    return $code === '' ? 'Tidak diketahui' : $code;
};
$breakdowns = [
    'referrers' => ['Sumber trafik', static function (string $value) { return $value === '' ? 'Langsung / tidak diketahui' : $value; }],
    'countries' => ['Negara', $countries],
    'devices' => ['Perangkat', static function (string $value) { return ['mobile' => 'Ponsel', 'tablet' => 'Tablet', 'desktop' => 'Desktop'][$value] ?? 'Lainnya'; }],
    'os' => ['Sistem operasi', static function (string $value) { return $value === '' ? 'Lainnya' : $value; }],
    'browsers' => ['Browser', static function (string $value) { return $value === '' ? 'Lainnya' : $value; }],
];
?>
<form method="get" action="/dashboard/analytics" class="flex flex-wrap items-end gap-2">
    <div>
        <label class="label" for="days">Periode</label>
        <select class="input" id="days" name="days" data-autosubmit>
            <?php foreach ($ranges as $range): ?>
                <option value="<?= $range ?>"<?= selected($range, $days) ?><?= $range > (int) $plan['analytics_days'] ? ' disabled' : '' ?>><?= $range ?> hari<?= $range > (int) $plan['analytics_days'] ? ' (upgrade)' : '' ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="min-w-0">
        <label class="label" for="link">Shortlink</label>
        <select class="input max-w-[16rem]" id="link" name="link" data-autosubmit>
            <option value="">Semua</option>
            <?php foreach ($links as $option): ?>
                <option value="<?= (int) $option['id'] ?>"<?= selected($option['id'], $link['id'] ?? '') ?>>/<?= e($option['slug']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="min-w-0">
        <label class="label" for="page">Halaman bio</label>
        <select class="input max-w-[16rem]" id="page" name="page" data-autosubmit>
            <option value="">Semua</option>
            <?php foreach ($pages as $option): ?>
                <option value="<?= (int) $option['id'] ?>"<?= selected($option['id'], $page['id'] ?? '') ?>>/<?= e($option['slug']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="btn-secondary">Tampilkan</button>
    <?php if (!empty($plan['feature_export'])): ?>
        <div class="ml-auto flex gap-2">
            <a class="btn-secondary" href="<?= e($exportUrl('csv')) ?>">Ekspor CSV</a>
            <?php if (\Bioz\Core\Spreadsheet::supportsXlsx()): ?><a class="btn-secondary" href="<?= e($exportUrl('xlsx')) ?>">Ekspor XLSX</a><?php endif; ?>
        </div>
    <?php endif; ?>
</form>

<div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-5">
    <?php foreach (['Klik' => $totals['clicks'], 'Klik unik' => $totals['unique_clicks'], 'Tayangan bio' => $totals['views'], 'Tayangan unik' => $totals['unique_views'], 'Pengunjung' => $totals['visitors']] as $label => $value): ?>
        <div class="card p-4"><p class="text-xs text-slate-500"><?= e($label) ?></p><p class="text-2xl font-black"><?= e(format_number($value)) ?></p></div>
    <?php endforeach; ?>
</div>

<div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
    <section class="card p-5">
        <h2 class="mb-3 font-bold">Klik harian</h2>
        <?= $view->partial('partials/bar-chart', ['daily' => $summary['daily'], 'key' => 'clicks', 'label' => 'Klik']) ?>
    </section>
    <section class="card p-5">
        <h2 class="mb-3 font-bold">Tayangan halaman bio</h2>
        <?= $view->partial('partials/bar-chart', ['daily' => $summary['daily'], 'key' => 'views', 'label' => 'Tayangan']) ?>
    </section>
    <?php if ($link === null): ?>
        <section class="card p-5">
            <h2 class="font-bold">Shortlink teratas</h2>
            <?php if ($summary['top_links'] === []): ?><p class="mt-2 text-sm text-slate-500">Belum ada klik.</p><?php endif; ?>
            <ul class="mt-2 divide-y divide-slate-200 dark:divide-slate-800">
                <?php foreach ($summary['top_links'] as $row): ?>
                    <li class="flex items-center gap-3 py-2 text-sm">
                        <a class="link min-w-0 flex-1 truncate" href="/dashboard/links/<?= (int) $row['id'] ?>"><?= e($row['title'] !== '' ? $row['title'] : '/' . $row['slug']) ?></a>
                        <span class="whitespace-nowrap"><strong><?= e(format_number($row['clicks'])) ?></strong> klik · <?= e(format_number($row['unique_clicks'])) ?> unik</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <section class="card p-5">
            <h2 class="font-bold">Tombol bio teratas</h2>
            <?php if ($summary['top_blocks'] === []): ?><p class="mt-2 text-sm text-slate-500">Belum ada klik tombol.</p><?php endif; ?>
            <ul class="mt-2 divide-y divide-slate-200 dark:divide-slate-800">
                <?php foreach ($summary['top_blocks'] as $row): ?>
                    <li class="flex items-center gap-3 py-2 text-sm">
                        <span class="min-w-0 flex-1 truncate"><?= e($row['title'] !== '' ? $row['title'] : \Bioz\Models\BioBlock::TYPES[$row['type']] ?? $row['type']) ?> <span class="text-slate-500">· /<?= e($row['page_slug']) ?></span></span>
                        <span class="whitespace-nowrap"><strong><?= e(format_number($row['clicks'])) ?></strong> klik<?= $row['ctr'] === null ? '' : ' · CTR ' . e(number_format($row['ctr'], 1, ',', '.')) . '%' ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
    <?php if ($advanced): ?>
        <?php foreach ($breakdowns as $key => $breakdown): ?>
            <section class="card p-5">
                <h2 class="font-bold"><?= e($breakdown[0]) ?></h2>
                <?php if ($summary[$key] === []): ?><p class="mt-2 text-sm text-slate-500">Belum ada data.</p><?php endif; ?>
                <?php $max = max(1, (int) ($summary[$key][0]['total'] ?? 1)); ?>
                <ul class="mt-2 space-y-2">
                    <?php foreach ($summary[$key] as $row): ?>
                        <li class="text-sm">
                            <div class="flex justify-between gap-3"><span class="truncate"><?= e($breakdown[1]((string) $row['label'])) ?></span><strong><?= e(format_number($row['total'])) ?></strong></div>
                            <progress class="meter mt-1" max="<?= $max ?>" value="<?= (int) $row['total'] ?>"></progress>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php if (!$advanced): ?>
    <div class="card mt-4 p-5 text-sm">
        Sumber trafik, negara, dan perangkat tersedia di paket berbayar. <a class="link" href="/dashboard/billing">Lihat paket</a>
    </div>
<?php endif; ?>
<p class="mt-3 text-xs text-slate-500">Bot tidak dihitung. Pengunjung unik dihitung per hari tanpa menyimpan alamat IP.</p>
