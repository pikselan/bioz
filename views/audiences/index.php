<?php /** @var array $personas */ ?>
<section class="relative isolate overflow-hidden">
    <div class="hero-bg absolute inset-0 -z-10" style="background-image: url('<?= e(asset('img/hero-bg.svg')) ?>')"></div>
    <div class="mx-auto max-w-3xl px-4 py-14 text-center">
        <p class="badge badge-brand mx-auto px-3 py-1"><?= icon('users', 'h-3.5 w-3.5') ?> Untuk siapa</p>
        <h1 class="mt-4 text-3xl font-black tracking-tight sm:text-4xl">Link bio untuk kreator, pengajar, pelajar, dan usaha</h1>
        <p class="mt-4 text-lg text-slate-600 dark:text-slate-300">Setiap peran punya template sendiri: blok yang pas, contoh isi, dan tampilan yang tinggal disesuaikan.</p>
    </div>
</section>
<section class="mx-auto max-w-6xl px-4 py-12">
    <h2 class="sr-only">Pilih peran</h2>
    <?= $view->partial('partials/persona-grid', ['personas' => $personas]) ?>
</section>
<?= $view->partial('partials/cta-band', ['heading' => 'Peran Anda belum ada? Mulai dari halaman kosong.', 'href' => '/register', 'label' => 'Buat akun gratis']) ?>
