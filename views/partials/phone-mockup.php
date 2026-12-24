<?php
/**
 * A drawing of an example bio page inside a phone.
 *
 * @var array $persona entry of config/personas.php
 * @var array $items view models from BioService::exampleItems()
 */
$theme = $persona['theme'];
?>
<div class="phone<?= $theme['theme'] === 'dark' ? ' dark' : '' ?>" role="img" aria-label="Contoh halaman Bioz untuk <?= e($persona['label']) ?>">
    <div class="phone-screen mock-bg-<?= e($theme['background']) ?> bio-shape-<?= e($theme['button_style']) ?>"
         style="--accent: <?= e($theme['accent_color']) ?>; --accent-contrast: <?= e(contrast_color($theme['accent_color'])) ?>" aria-hidden="true">
        <div class="relative px-4 pb-5 pt-8 text-center">
            <span class="bio-accent mx-auto grid h-16 w-16 place-items-center rounded-full text-2xl font-bold shadow-md ring-4 ring-white dark:ring-slate-800"><?= e(mb_strtoupper(mb_substr($persona['example']['name'], 0, 1))) ?></span>
            <p class="mt-3 font-extrabold"><?= e($persona['example']['name']) ?></p>
            <p class="mt-1 text-xs text-slate-600 dark:text-slate-300"><?= e($persona['example']['bio']) ?></p>
        </div>
        <div class="relative space-y-2.5 px-3 pb-6">
            <?php foreach ($items as $item): ?>
                <?= $view->partial('partials/bio-item', ['item' => $item, 'mode' => 'example']) ?>
            <?php endforeach; ?>
        </div>
    </div>
    <p class="phone-url"><?= icon('lock', 'h-3 w-3') ?> bioz.my.id/<?= e($persona['example']['slug']) ?></p>
</div>
