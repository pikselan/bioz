<?php
/**
 * Homepage trial shortlink (banner form).
 *
 * @var bool $loggedIn
 * @var array{short_url: string, expires_at: string, destination_url: string}|null $guestLink
 */
?>
<div id="coba-shortlink" class="card mt-8 scroll-mt-24 p-4 text-left sm:p-5">
    <?php if ($loggedIn): ?>
        <p class="flex items-center gap-2 font-bold"><?= icon('link-2', 'h-5 w-5 text-brand-600 dark:text-brand-400') ?> Buat shortlink permanen</p>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Anda sudah masuk. Shortlink dari dashboard tidak kedaluwarsa untuk dicoba-coba.</p>
        <a href="/dashboard/links/new" class="btn-primary mt-3"><?= icon('plus', 'h-4 w-4') ?> Buat shortlink</a>
    <?php elseif ($guestLink !== null): ?>
        <p class="flex items-center gap-2 font-bold"><?= icon('circle-check', 'h-5 w-5 text-emerald-600 dark:text-emerald-400') ?> Shortlink tamu Anda sudah jadi</p>
        <p class="mt-2 break-all font-mono text-base font-bold">
            <a class="text-brand-700 hover:underline dark:text-brand-300" href="<?= e($guestLink['short_url']) ?>"><?= e($guestLink['short_url']) ?></a>
        </p>
        <p class="mt-1 flex items-start gap-1.5 text-sm text-slate-600 dark:text-slate-400">
            <?= icon('clock', 'h-4 w-4 shrink-0') ?>
            <span class="min-w-0 flex-1">Berlaku sampai <strong class="text-slate-800 dark:text-slate-100"><?= e(format_datetime($guestLink['expires_at'])) ?></strong> (3 hari), lalu nonaktif. Maksimal 1 shortlink tamu per perangkat.</span>
        </p>
        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" class="btn-primary" data-copy="<?= e($guestLink['short_url']) ?>"><?= icon('copy', 'h-4 w-4') ?> Salin link</button>
            <button type="button" class="btn-secondary" data-share="<?= e($guestLink['short_url']) ?>" data-share-title="Shortlink tamu"><?= icon('qr-code', 'h-4 w-4') ?> QR code</button>
            <a href="/register" class="btn-ghost"><?= icon('arrow-right', 'h-4 w-4') ?> Daftar biar permanen</a>
        </div>
        <?= $view->partial('partials/share-dialog') ?>
    <?php else: ?>
        <p class="flex items-center gap-2 font-bold"><?= icon('wand-sparkles', 'h-5 w-5 text-brand-600 dark:text-brand-400') ?> Coba shortlink tanpa daftar</p>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Tempel URL panjang dan dapatkan link pendek berisi huruf acak. Pas untuk mencoba-coba sebelum membuat akun.</p>
        <form method="post" action="/coba-shortlink" class="mt-3">
            <?= csrf_field() ?>
            <div class="hidden" aria-hidden="true">
                <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
            </div>
            <label class="sr-only" for="guest-url">URL tujuan</label>
            <div class="flex flex-col gap-2 sm:flex-row">
                <input class="input min-w-0 flex-1" type="text" id="guest-url" name="url" inputmode="url" autocomplete="off" spellcheck="false"
                       placeholder="https://tujuan.link/halaman-anda" maxlength="2048" required value="<?= e(old('url')) ?>">
                <button type="submit" class="btn-primary shrink-0 px-4"><?= icon('link-2', 'h-4 w-4') ?> Buat link</button>
            </div>
            <?= field_error('url') ?>
        </form>
        <p class="mt-2 flex items-start gap-1.5 text-xs text-slate-500 dark:text-slate-400">
            <?= icon('clock', 'h-3.5 w-3.5 shrink-0') ?>
            <span class="min-w-0 flex-1">Gratis tanpa daftar · maksimal 1 shortlink per perangkat · kedaluwarsa 3 hari.</span>
        </p>
    <?php endif; ?>
</div>
