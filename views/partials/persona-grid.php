<?php
/**
 * @var array $personas config/personas.php
 * @var string|null $exclude key to leave out
 */
?>
<ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
    <?php foreach ($personas as $key => $persona): ?>
        <?php if ($key === ($exclude ?? null)) { continue; } ?>
        <li>
            <a class="card group flex h-full flex-col p-4 transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md dark:hover:border-brand-700" href="/untuk/<?= e($key) ?>">
                <span class="icon-badge"><?= icon($persona['icon'], 'h-5 w-5') ?></span>
                <h3 class="mt-3 font-bold leading-snug"><?= e($persona['label']) ?></h3>
                <p class="mt-1 flex-1 text-sm text-slate-600 dark:text-slate-400"><?= e($persona['summary']) ?></p>
                <span class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-brand-700 dark:text-brand-300">
                    Lihat contoh <?= icon('arrow-right', 'h-4 w-4 transition group-hover:translate-x-1') ?>
                </span>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
