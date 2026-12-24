<?php /** @var array $faq list of [question, answer] */ ?>
<div class="card mx-auto max-w-3xl divide-y divide-slate-200 dark:divide-slate-800">
    <?php foreach ($faq as $index => $pair): ?>
        <details class="group p-4 sm:px-6"<?= $index === 0 ? ' open' : '' ?>>
            <summary class="flex cursor-pointer list-none items-center gap-3 font-semibold [&::-webkit-details-marker]:hidden">
                <?= icon('circle-question-mark', 'h-5 w-5 shrink-0 text-brand-500') ?>
                <span class="flex-1"><?= e($pair[0]) ?></span>
                <?= icon('chevron-down', 'h-5 w-5 shrink-0 text-slate-400 transition group-open:rotate-180') ?>
            </summary>
            <p class="mt-2 pl-8 text-sm text-slate-600 dark:text-slate-400"><?= e($pair[1]) ?></p>
        </details>
    <?php endforeach; ?>
</div>
