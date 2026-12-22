<div class="card p-6 text-center">
    <?php if ($link['marketplace']): ?>
        <?= $view->partial('partials/marketplace-badge', ['marketplace' => $link['marketplace']]) ?>
    <?php endif; ?>
    <h1 class="mt-3 break-words text-xl font-bold"><?= e($link['product_name'] ?: $link['title']) ?></h1>
    <?php if ($link['product_price'] !== null): ?>
        <p class="mt-2 text-2xl font-black text-brand-600 dark:text-brand-400"><?= e(format_idr($link['product_price'])) ?></p>
    <?php endif; ?>
    <p class="mt-3 text-sm text-slate-500">Anda akan diarahkan ke <strong class="break-all"><?= e($host) ?></strong></p>
    <a class="btn-primary mt-5 w-full" href="<?= e($continueUrl) ?>" rel="nofollow sponsored noopener">Lanjutkan</a>
    <?php if ($disclosure !== ''): ?>
        <p class="mt-4 rounded-lg bg-slate-100 p-3 text-left text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-400"><?= e($disclosure) ?></p>
    <?php endif; ?>
</div>
<p class="mt-4 text-center text-xs text-slate-500">
    <a class="hover:underline" href="/report?url=<?= e(rawurlencode(absolute_url('/' . $link['slug']))) ?>">Laporkan tautan ini</a>
</p>
