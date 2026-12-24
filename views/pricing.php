<?php /** @var array $plans, $faq */ ?>
<section class="relative isolate overflow-hidden">
    <div class="hero-bg absolute inset-0 -z-10" style="background-image: url('<?= e(asset('img/hero-bg.svg')) ?>')"></div>
    <div class="mx-auto max-w-6xl px-4 py-12">
        <p class="badge badge-brand mx-auto px-3 py-1"><?= icon('receipt', 'h-3.5 w-3.5') ?> Harga</p>
        <h1 class="mt-4 text-center text-3xl font-black sm:text-4xl">Harga yang sederhana</h1>
        <p class="mb-10 mt-2 text-center text-slate-600 dark:text-slate-300">Mulai gratis, naik paket saat butuh lebih. Semua harga dalam Rupiah.</p>
        <?= $view->partial('partials/plan-cards', ['plans' => $plans]) ?>
        <ul class="mt-8 flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm text-slate-600 dark:text-slate-300">
            <li class="flex items-center gap-1.5"><?= icon('wallet', 'h-4 w-4 text-brand-600 dark:text-brand-400') ?> Prabayar, tanpa perpanjangan otomatis</li>
            <li class="flex items-center gap-1.5"><?= icon('hourglass', 'h-4 w-4 text-brand-600 dark:text-brand-400') ?> Masa tenggang 7 hari</li>
            <li class="flex items-center gap-1.5"><?= icon('shield-check', 'h-4 w-4 text-brand-600 dark:text-brand-400') ?> Data tetap ada saat turun paket</li>
        </ul>
    </div>
</section>
<section class="mx-auto max-w-6xl px-4 pb-16">
    <h2 class="section-title">Pertanyaan soal pembayaran</h2>
    <div class="mt-8"><?= $view->partial('partials/faq', ['faq' => $faq]) ?></div>
</section>
