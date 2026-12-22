<section class="mx-auto max-w-6xl px-4 py-14 text-center sm:py-20">
    <p class="badge badge-brand mx-auto">Shortlink · Link Afiliasi · Link Bio</p>
    <h1 class="mx-auto mt-4 max-w-3xl text-4xl font-black tracking-tight sm:text-5xl">
        Satu tautan untuk semua <span class="bg-gradient-to-r from-brand-500 to-fuchsia-500 bg-clip-text text-transparent">konten dan produk</span> Anda
    </h1>
    <p class="mx-auto mt-4 max-w-2xl text-lg text-slate-600 dark:text-slate-400">
        Pendekkan link Shopee, Tokopedia, atau TikTok Shop, buat halaman bio dengan kartu produk, dan lihat apa yang benar-benar diklik.
    </p>
    <div class="mt-8 flex flex-wrap justify-center gap-3">
        <a href="/register" class="btn-primary px-6 py-3 text-base">Buat akun gratis</a>
        <a href="/pricing" class="btn-secondary px-6 py-3 text-base">Lihat paket</a>
    </div>
    <p class="mt-6 font-mono text-sm text-slate-500">bioz.my.id/<span class="text-brand-600 dark:text-brand-400">namakamu</span></p>
</section>

<section class="mx-auto grid max-w-6xl grid-cols-1 gap-6 px-4 sm:grid-cols-3">
    <?php foreach ([
        ['Shortlink & afiliasi', 'Alias kustom, UTM dan sub-ID otomatis, password, jadwal kedaluwarsa, dan routing per perangkat.'],
        ['Halaman bio', 'Susun profil, media sosial, tombol, produk, video, dan pengumuman. Pratinjau langsung, mode terang/gelap.'],
        ['Analitik privat', 'Klik, pengunjung unik, perangkat, asal trafik, dan CTR produk tanpa menyimpan alamat IP.'],
    ] as $feature): ?>
        <div class="card p-6">
            <h2 class="font-bold"><?= e($feature[0]) ?></h2>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400"><?= e($feature[1]) ?></p>
        </div>
    <?php endforeach; ?>
</section>

<section class="mx-auto max-w-6xl px-4 py-14">
    <h2 class="mb-6 text-center text-2xl font-bold">Pilih paket</h2>
    <?= $view->partial('partials/plan-cards', ['plans' => $plans]) ?>
</section>
