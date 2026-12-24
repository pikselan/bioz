<?php
/**
 * @var array $plans, $faq, $personas
 * @var bool $loggedIn
 * @var array|null $guestLink active homepage trial link for this device
 * @var array $items example blocks of the "kuliner" persona
 */

use Bioz\Models\BioBlock;

$example = \Bioz\Models\Persona::find('kuliner');
$destinations = [
    ['book-open', 'Materi & tugas', 'Folder, modul, formulir'],
    ['chef-hat', 'Resep', 'Bahan dan langkah'],
    ['gamepad-2', 'ID game', 'Salin sekali ketuk'],
    ['shopping-bag', 'Toko & afiliasi', 'Shopee, Tokopedia, TikTok'],
    ['download', 'Produk digital', 'E-book, template, preset'],
    ['calendar-clock', 'Jadwal', 'Les, bimbingan, live'],
    ['message-circle', 'WhatsApp', 'Pesan sudah terisi'],
    ['square-play', 'Video & musik', 'YouTube, Vimeo, Spotify'],
];
$steps = [
    ['user-plus', 'Daftar gratis', 'Cukup nama, email, dan password.'],
    ['layout-template', 'Pilih template', 'Sesuai peran Anda, lalu isi tautannya.'],
    ['share-2', 'Bagikan', 'Tempel di bio, slide, poster, atau cetak QR code.'],
];
$features = [
    ['link-2', 'Shortlink', 'Link pendek yang rapi, dengan alias, masa berlaku, password, dan routing perangkat sesuai paket.'],
    ['layout-grid', 'Halaman link bio', count(BioBlock::TYPES) . ' jenis blok: produk, resep, jadwal, tanya jawab, kode, WhatsApp, video, dan lainnya.'],
    ['qr-code', 'QR code', 'Unduh QR code SVG yang tajam untuk slide, poster, kemasan, atau kartu nama.'],
    ['chart-column', 'Statistik privat', 'Klik, pengunjung unik, dan perangkat tanpa menyimpan alamat IP.'],
    ['search', 'Ramah mesin pencari', 'Judul dan deskripsi sendiri, data terstruktur, dan sitemap otomatis.'],
    ['users', 'Kerja tim', 'Undang pengurus atau asisten sebagai admin, editor, atau viewer (Premium).'],
    ['globe', 'Domain sendiri', 'Pakai alamat seperti link.namaanda.com (Premium).'],
    ['code', 'API & webhook', 'Sambungkan dengan sistem Anda: baca data di Starter, penuh di Premium.'],
];
?>
<section class="relative isolate overflow-hidden">
    <div class="hero-bg absolute inset-0 -z-10" style="background-image: url('<?= e(asset('img/hero-bg.svg')) ?>')"></div>
    <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-12 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)] lg:py-20">
        <div class="text-center lg:text-left">
            <p class="badge badge-brand mx-auto px-3 py-1 lg:mx-0"><?= icon('sparkles', 'h-3.5 w-3.5') ?> Link bio &amp; shortlink untuk semua</p>
            <h1 class="mt-4 text-4xl font-black tracking-tight sm:text-5xl">
                Satu link untuk <span class="bg-gradient-to-r from-brand-600 to-fuchsia-500 bg-clip-text text-transparent">karya, kelas, dan jualan</span> Anda
            </h1>
            <p class="mx-auto mt-4 max-w-xl text-lg text-slate-600 lg:mx-0 dark:text-slate-300">
                Materi kuliah, resep, ID game, e-book, jadwal les, sampai media sosial: rapi di satu halaman, lengkap dengan shortlink, QR code, dan statistik.
            </p>
            <div class="mt-8 flex flex-wrap justify-center gap-3 lg:justify-start">
                <a href="/register" class="btn-primary px-6 py-3 text-base"><?= icon('rocket', 'h-5 w-5') ?> Buat halaman gratis</a>
                <a href="/untuk" class="btn-secondary px-6 py-3 text-base"><?= icon('eye', 'h-5 w-5') ?> Lihat contoh</a>
            </div>
            <ul class="mt-6 flex flex-wrap justify-center gap-x-5 gap-y-2 text-sm text-slate-600 lg:justify-start dark:text-slate-300">
                <?php foreach (['Paket gratis tanpa batas waktu', 'Tanpa kartu kredit', 'Tanpa menyimpan IP pengunjung'] as $point): ?>
                    <li class="flex items-center gap-1.5"><?= icon('circle-check', 'h-4 w-4 text-brand-600 dark:text-brand-400') ?><?= e($point) ?></li>
                <?php endforeach; ?>
            </ul>
            <?= $view->partial('partials/guest-shortlink', ['loggedIn' => $loggedIn ?? false, 'guestLink' => $guestLink ?? null]) ?>
            <div class="mt-8">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Saya seorang…</p>
                <div class="mt-2 flex flex-wrap justify-center gap-2 lg:justify-start">
                    <?php foreach (['afiliator', 'gaming', 'kuliner', 'dosen', 'mahasiswa', 'tutor', 'produk-digital'] as $key): ?>
                        <a class="chip" href="/untuk/<?= e($key) ?>"><?= icon($personas[$key]['icon'], 'h-4 w-4') ?><?= e($personas[$key]['label']) ?></a>
                    <?php endforeach; ?>
                    <a class="chip" href="#untuk-siapa"><?= icon('plus', 'h-4 w-4') ?>Lainnya</a>
                </div>
            </div>
        </div>
        <div class="relative mx-auto w-full max-w-md">
            <?= $view->partial('partials/phone-mockup', ['persona' => $example, 'items' => $items]) ?>
            <?php // Placed beside the avatar and below the first card, so they cover nothing important.
            foreach ([
                ['book-open', 'Materi kuliah', 'left-0 top-8'],
                ['ticket', 'Kode voucher', 'right-0 top-16'],
                ['qr-code', 'QR code', 'left-2 bottom-12'],
                ['chart-column', 'Statistik klik', 'right-0 bottom-4'],
            ] as $float): ?>
                <span class="float-chip <?= $float[2] ?>" aria-hidden="true"><span class="icon-badge-soft h-7 w-7"><?= icon($float[0], 'h-4 w-4') ?></span><?= e($float[1]) ?></span>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section id="untuk-siapa" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-14">
    <h2 class="section-title">Dibuat untuk siapa pun yang punya sesuatu untuk dibagikan</h2>
    <p class="section-subtitle">Pilih peran Anda dan mulai dari contoh yang sudah jadi.</p>
    <div class="mt-8"><?= $view->partial('partials/persona-grid', ['personas' => $personas]) ?></div>
</section>

<section class="border-y border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
    <div class="mx-auto max-w-6xl px-4 py-14 text-center">
        <h2 class="section-title">Satu link, banyak tujuan</h2>
        <p class="section-subtitle">Taruh satu alamat, arahkan pengunjung ke mana saja.</p>
        <p class="mt-8 inline-flex items-center gap-2 rounded-full bg-gradient-to-r from-brand-600 to-fuchsia-500 px-5 py-3 font-mono text-sm font-bold text-white shadow-lg sm:text-base">
            <?= icon('link-2', 'h-5 w-5') ?> bioz.my.id/namakamu
        </p>
        <svg class="mx-auto hidden h-14 w-full max-w-5xl md:block" viewBox="0 0 800 56" preserveAspectRatio="none" aria-hidden="true">
            <path class="fill-none stroke-brand-300 dark:stroke-brand-700" stroke-width="2" stroke-dasharray="6 5" vector-effect="non-scaling-stroke"
                  d="M400 0V24 M100 56V36Q100 24 112 24H688Q700 24 700 36V56 M300 24V56 M500 24V56"/>
        </svg>
        <ul class="mt-6 grid grid-cols-2 gap-3 text-left md:mt-0 md:grid-cols-4">
            <?php foreach ($destinations as $destination): ?>
                <li class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                    <span class="icon-badge-soft"><?= icon($destination[0], 'h-5 w-5') ?></span>
                    <span class="min-w-0">
                        <span class="block text-sm font-bold"><?= e($destination[1]) ?></span>
                        <span class="block text-xs text-slate-500 dark:text-slate-400"><?= e($destination[2]) ?></span>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="mx-auto max-w-6xl px-4 py-14">
    <h2 class="section-title">Mulai dalam tiga langkah</h2>
    <ol class="relative mt-10 grid gap-8 md:grid-cols-3">
        <li class="absolute left-[16%] right-[16%] top-8 hidden border-t-2 border-dashed border-brand-200 md:block dark:border-brand-900" aria-hidden="true"></li>
        <?php foreach ($steps as $number => $step): ?>
            <li class="relative flex flex-col items-center text-center">
                <span class="relative grid h-16 w-16 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-fuchsia-500 text-white shadow-lg">
                    <?= icon($step[0], 'h-7 w-7') ?>
                    <span class="absolute -right-2 -top-2 grid h-7 w-7 place-items-center rounded-full bg-white text-sm font-black text-brand-700 shadow dark:bg-slate-900 dark:text-brand-300"><?= $number + 1 ?></span>
                </span>
                <h3 class="mt-4 font-bold"><?= e($step[1]) ?></h3>
                <p class="mt-1 max-w-xs text-sm text-slate-600 dark:text-slate-400"><?= e($step[2]) ?></p>
            </li>
        <?php endforeach; ?>
    </ol>
</section>

<section class="mx-auto max-w-6xl px-4 pb-14">
    <h2 class="section-title">Lebih dari sekadar daftar link</h2>
    <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach ($features as $feature): ?>
            <li class="card p-5">
                <span class="icon-badge-soft"><?= icon($feature[0], 'h-5 w-5') ?></span>
                <h3 class="mt-3 font-bold"><?= e($feature[1]) ?></h3>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400"><?= e($feature[2]) ?></p>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<section class="mx-auto max-w-6xl px-4 pb-14">
    <h2 class="section-title">Pilih paket</h2>
    <p class="section-subtitle">Mulai gratis, naik paket saat butuh lebih.</p>
    <div class="mt-8"><?= $view->partial('partials/plan-cards', ['plans' => $plans]) ?></div>
</section>

<section class="mx-auto max-w-6xl px-4 pb-14">
    <h2 class="section-title">Pertanyaan yang sering diajukan</h2>
    <div class="mt-8"><?= $view->partial('partials/faq', ['faq' => $faq]) ?></div>
</section>

<?= $view->partial('partials/cta-band', ['heading' => 'Siap punya satu link untuk semuanya?', 'href' => '/register', 'label' => 'Buat akun gratis']) ?>
