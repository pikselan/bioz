<div class="mx-auto max-w-lg px-4 py-20 text-center">
    <span class="icon-badge mx-auto mb-4 h-16 w-16"><?= icon([403 => 'shield-alert', 404 => 'search-x', 429 => 'hourglass'][(int) $status] ?? 'circle-question-mark', 'h-8 w-8') ?></span>
    <p class="text-6xl font-black text-brand-600 dark:text-brand-400"><?= (int) $status ?></p>
    <h1 class="mt-4 text-xl font-bold"><?= e($message) ?></h1>
    <p class="mt-6"><a class="btn-primary" href="/"><?= icon('house', 'h-4 w-4') ?> Ke beranda</a></p>
    <?php if (!empty($debug)): ?>
        <pre class="mt-8 overflow-x-auto rounded-lg bg-slate-900 p-4 text-left text-xs text-slate-100"><?= e($debug) ?></pre>
    <?php endif; ?>
</div>
