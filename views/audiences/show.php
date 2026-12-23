<?php
/**
 * @var array $persona entry of config/personas.php with its "key"
 * @var array $items example blocks
 * @var array $personas
 */

use Bioz\Models\BioBlock;

$key = $persona['key'];
$start = $app->auth()->check() ? '/dashboard/bio/new?template=' . $key : '/register?untuk=' . $key;
?>
<section class="relative isolate overflow-hidden">
    <div class="hero-bg absolute inset-0 -z-10" style="background-image: url('<?= e(asset('img/hero-bg.svg')) ?>')"></div>
    <div class="mx-auto max-w-6xl px-4 pt-6">
        <nav class="flex flex-wrap items-center gap-1 text-sm text-slate-500 dark:text-slate-400" aria-label="Breadcrumb">
            <a class="hover:underline" href="/">Beranda</a> <?= icon('chevron-right', 'h-4 w-4') ?>
            <a class="hover:underline" href="/untuk">Untuk siapa</a> <?= icon('chevron-right', 'h-4 w-4') ?>
            <span class="font-medium text-slate-700 dark:text-slate-200" aria-current="page"><?= e($persona['label']) ?></span>
        </nav>
    </div>
    <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 pb-14 pt-8 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)]">
        <div class="text-center lg:text-left">
            <span class="icon-badge mx-auto h-16 w-16 lg:mx-0"><?= icon($persona['icon'], 'h-8 w-8') ?></span>
            <h1 class="mt-5 text-3xl font-black tracking-tight sm:text-5xl"><?= e($persona['headline']) ?></h1>
            <p class="mx-auto mt-4 max-w-xl text-lg text-slate-600 lg:mx-0 dark:text-slate-300"><?= e($persona['intro']) ?></p>
            <div class="mt-8 flex flex-wrap justify-center gap-3 lg:justify-start">
                <a href="<?= e($start) ?>" class="btn-primary px-6 py-3 text-base"><?= icon('layout-template', 'h-5 w-5') ?> Pakai template ini</a>
                <a href="/pricing" class="btn-secondary px-6 py-3 text-base"><?= icon('receipt', 'h-5 w-5') ?> Lihat paket</a>
            </div>
        </div>
        <div class="mx-auto w-full max-w-sm">
            <?= $view->partial('partials/phone-mockup', ['persona' => $persona, 'items' => $items]) ?>
            <p class="mt-3 text-center text-xs text-slate-500">Contoh ilustrasi; nama dan isi hanya contoh.</p>
        </div>
    </div>
</section>

<section class="mx-auto max-w-6xl px-4 py-12">
    <h2 class="section-title">Yang bisa Anda lakukan</h2>
    <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach ($persona['features'] as $feature): ?>
            <li class="card p-5">
                <span class="icon-badge-soft"><?= icon($feature[0], 'h-5 w-5') ?></span>
                <h3 class="mt-3 font-bold"><?= e($feature[1]) ?></h3>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400"><?= e($feature[2]) ?></p>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<section class="mx-auto max-w-3xl px-4 pb-12">
    <h2 class="section-title">Isi template <?= e($persona['label']) ?></h2>
    <p class="section-subtitle">Semua blok bisa diubah, ditambah, atau dihapus. Blok contoh tersembunyi sampai Anda mengisinya.</p>
    <ol class="mt-8 space-y-0">
        <?php foreach ($persona['blocks'] as $index => $block): ?>
            <li class="relative flex items-start gap-4 pb-4">
                <?php if ($index < count($persona['blocks']) - 1): ?><span class="absolute left-5 top-11 h-[calc(100%-2.75rem)] border-l-2 border-dashed border-brand-200 dark:border-brand-900" aria-hidden="true"></span><?php endif; ?>
                <span class="icon-badge-soft h-10 w-10"><?= icon(BioBlock::ICONS[$block['type']], 'h-5 w-5') ?></span>
                <span class="card flex min-w-0 flex-1 flex-col items-start gap-1 px-4 py-2.5 sm:flex-row sm:items-center sm:gap-2">
                    <span class="min-w-0 font-medium sm:flex-1"><?= e($block['title'] ?? 'Media sosial') ?></span>
                    <span class="badge badge-neutral"><?= e(BioBlock::TYPES[$block['type']]) ?></span>
                </span>
            </li>
        <?php endforeach; ?>
    </ol>
</section>

<section class="mx-auto max-w-6xl px-4 pb-12">
    <h2 class="section-title">Pertanyaan seputar <?= e($persona['label']) ?></h2>
    <div class="mt-8"><?= $view->partial('partials/faq', ['faq' => $persona['faq']]) ?></div>
</section>

<section class="mx-auto max-w-6xl px-4 pb-14">
    <h2 class="section-title">Lihat juga</h2>
    <div class="mt-8"><?= $view->partial('partials/persona-grid', ['personas' => $personas, 'exclude' => $key]) ?></div>
</section>

<?= $view->partial('partials/cta-band', ['heading' => 'Buat halaman ' . $persona['label'] . ' Anda hari ini', 'href' => $start, 'label' => 'Pakai template ini']) ?>
