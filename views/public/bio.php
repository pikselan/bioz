<?php
$external = $preview ? ' target="_blank" rel="noopener"' : ' rel="noopener"';
$initial = mb_strtoupper(mb_substr($page['display_name'], 0, 1));
?>
<main class="relative mx-auto flex min-h-screen w-full max-w-md flex-col px-4 pb-8 pt-12">
    <button type="button" class="bio-card absolute right-4 top-3 grid h-10 w-10 place-items-center rounded-full transition hover:scale-105"
            data-share="<?= e($url) ?>" data-share-title="<?= e($page['display_name']) ?>" aria-label="Bagikan halaman" title="Bagikan"><?= icon('share-2', 'h-5 w-5') ?></button>
    <header class="text-center">
        <?php if ($page['avatar_path']): ?>
            <img class="mx-auto h-24 w-24 rounded-full object-cover shadow-md ring-4 ring-white dark:ring-slate-800" src="/media/<?= e($page['avatar_path']) ?>" alt="Foto <?= e($page['display_name']) ?>" width="96" height="96">
        <?php else: ?>
            <span class="bio-accent mx-auto grid h-24 w-24 place-items-center rounded-full text-4xl font-bold shadow-md ring-4 ring-white dark:ring-slate-800" aria-hidden="true"><?= e($initial) ?></span>
        <?php endif; ?>
        <h1 class="mt-4 flex items-center justify-center gap-1.5 break-words text-xl font-extrabold">
            <?= e($page['display_name']) ?>
            <?php if ($page['is_verified']): ?>
                <svg class="h-5 w-5 shrink-0 text-sky-500" viewBox="0 0 24 24" fill="currentColor" role="img" aria-label="Terverifikasi"><path d="m12 1 2.8 2.1 3.5-.1 1 3.4 2.9 2-1.2 3.3 1.2 3.3-2.9 2-1 3.4-3.5-.1L12 23l-2.8-2.1-3.5.1-1-3.4-2.9-2L3 12.3 1.8 9l2.9-2 1-3.4 3.5.1zm-1.2 14.6 6-6-1.6-1.6-4.4 4.4-2-2-1.6 1.6z"/></svg>
            <?php endif; ?>
        </h1>
        <?php if ($page['bio'] !== ''): ?>
            <p class="mx-auto mt-2 max-w-sm break-words text-sm text-slate-600 dark:text-slate-300"><?= nl2br(e($page['bio'])) ?></p>
        <?php endif; ?>
    </header>

    <div class="mt-6 space-y-3">
        <?php foreach ($items as $item): ?>
            <?= $view->partial('partials/bio-item', ['item' => $item, 'mode' => $preview ? 'preview' : 'public']) ?>
        <?php endforeach; ?>
    </div>

    <?php if ($affiliate): ?>
        <p class="mt-6 flex items-start justify-center gap-1.5 text-center text-xs text-slate-500 dark:text-slate-400">
            <?= icon('info', 'mt-0.5 h-3.5 w-3.5 shrink-0') ?>
            <span>Halaman ini memuat link afiliasi. Pemilik dapat menerima komisi dari pembelian Anda, tanpa biaya tambahan.</span>
        </p>
    <?php endif; ?>

    <footer class="mt-auto space-y-3 pt-8 text-center text-xs text-slate-500 dark:text-slate-400">
        <?php if ($showBranding): ?>
            <p><a class="bio-card inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 font-semibold" href="<?= e(absolute_url('/')) ?>"<?= $external ?>><?= icon('link-2', 'h-3.5 w-3.5 text-brand-500') ?> Dibuat dengan Bioz</a></p>
        <?php endif; ?>
        <p><a class="inline-flex items-center gap-1 hover:underline" href="<?= e(absolute_url('/report?url=' . rawurlencode($url))) ?>"<?= $external ?>><?= icon('flag', 'h-3.5 w-3.5') ?> Laporkan halaman</a></p>
    </footer>
</main>
