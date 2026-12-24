<?php /** @var array $domains, $pages, $plan; string $appHost */ ?>
<?= field_error('quota') ?>
<?php if (empty($plan['feature_custom_domain'])): ?>
    <div class="card p-5 text-sm">Domain sendiri (mis. link.tokoku.com) tersedia di paket Premium. <a class="link" href="/dashboard/billing">Lihat paket</a>
        <?php if ($domains !== []): ?><p class="mt-2 text-amber-700 dark:text-amber-300">Domain di bawah tidak aktif selama paket ini.</p><?php endif; ?>
    </div>
<?php else: ?>
    <form method="post" action="/dashboard/domains" class="card flex flex-wrap items-end gap-2 p-4">
        <?= csrf_field() ?>
        <div class="min-w-0 flex-1">
            <label class="label" for="domain">Domain atau subdomain Anda</label>
            <input class="input" id="domain" name="domain" required placeholder="link.tokoku.com" value="<?= e(old('domain')) ?>">
        </div>
        <button class="btn-primary">Tambah domain</button>
        <div class="w-full"><?= field_error('domain') ?></div>
    </form>
    <p class="mt-2 text-xs text-slate-500"><?= count($domains) ?> / <?= (int) $plan['max_custom_domains'] ?> domain</p>
<?php endif; ?>

<?php foreach ($domains as $domain): ?>
    <section class="card mt-4 p-5">
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="break-all font-bold"><?= e($domain['domain']) ?></h2>
            <?php if ($domain['verified_at'] !== null): ?><span class="badge badge-success">Terverifikasi</span><?php else: ?><span class="badge badge-warning">Menunggu verifikasi</span><?php endif; ?>
        </div>
        <?php if ($domain['verified_at'] === null): ?>
            <div class="mt-3 overflow-x-auto rounded-lg bg-slate-100 p-3 text-sm dark:bg-slate-800">
                <p>Tambahkan dua record di pengelola DNS domain Anda:</p>
                <p class="mt-2 font-mono text-xs">TXT&nbsp;&nbsp;_bioz-verify.<?= e($domain['domain']) ?><?= icon('arrow-right', 'mx-2 inline h-3.5 w-3.5 align-text-bottom') ?><?= e($domain['verification_token']) ?></p>
                <p class="mt-1 font-mono text-xs">CNAME&nbsp;&nbsp;<?= e($domain['domain']) ?><?= icon('arrow-right', 'mx-2 inline h-3.5 w-3.5 align-text-bottom') ?><?= e($appHost) ?></p>
            </div>
            <form method="post" action="/dashboard/domains/<?= (int) $domain['id'] ?>/verify" class="mt-3">
                <?= csrf_field() ?>
                <button class="btn-primary">Verifikasi</button>
            </form>
        <?php else: ?>
            <p class="mt-2 text-sm text-slate-500">Shortlink Anda juga bisa dibuka lewat https://<?= e($domain['domain']) ?>/alias. Sertifikat SSL domain diaktifkan oleh pengelola Bioz.</p>
            <form method="post" action="/dashboard/domains/<?= (int) $domain['id'] ?>" class="mt-3 flex flex-wrap items-end gap-2">
                <?= csrf_field() ?>
                <div>
                    <label class="label" for="page-<?= (int) $domain['id'] ?>">Halaman depan domain</label>
                    <select class="input" id="page-<?= (int) $domain['id'] ?>" name="bio_page_id">
                        <option value="0">Halaman bio utama</option>
                        <?php foreach ($pages as $page): ?>
                            <option value="<?= (int) $page['id'] ?>"<?= selected($page['id'], $domain['bio_page_id']) ?>>/<?= e($page['slug']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn-secondary">Simpan</button>
            </form>
        <?php endif; ?>
        <form method="post" action="/dashboard/domains/<?= (int) $domain['id'] ?>/delete" data-confirm="Hapus domain ini?" class="mt-3 text-right">
            <?= csrf_field() ?>
            <button class="btn-ghost-danger">Hapus domain</button>
        </form>
    </section>
<?php endforeach; ?>
