<?php
/**
 * One block of a bio page.
 *
 * @var array $item view model from BioService::viewItem()
 * @var string $mode "public", "preview" or "example"
 */

use Bioz\Core\SocialIcons;

// Examples and unedited template blocks are drawings: nothing is clickable.
$interactive = $mode !== 'example' && !$item['sample'];
$external = $mode === 'preview' ? ' target="_blank" rel="noopener"' : ' rel="ugc noopener"';
$href = $interactive ? $item['href'] : null;
$tag = $href === null ? 'div' : 'a';
$attributes = $href === null ? '' : ' href="' . e($href) . '"' . $external;
?>
<?php if ($item['sample'] && $mode === 'preview'): ?>
    <div class="bio-sample">
    <p class="bio-sample-label"><?= icon('pencil', 'h-3 w-3') ?> Contoh, masih tersembunyi</p>
<?php endif; ?>

<?php switch ($item['type']):
    case 'link':
    case 'whatsapp': ?>
        <<?= $tag ?> class="bio-button"<?= $attributes ?>>
            <?php $lead = true; ?>
            <?php if ($item['image']): ?>
                <img class="bio-thumb absolute left-1.5 top-1.5 h-10 w-10 object-cover" src="<?= e($item['image']) ?>" alt="" loading="lazy">
            <?php elseif ($item['icon']): ?>
                <span class="absolute left-4"><?= icon($item['icon'], 'h-5 w-5') ?></span>
            <?php elseif ($item['type'] === 'whatsapp'): ?>
                <span class="absolute left-4"><?= SocialIcons::svg('whatsapp', 'h-5 w-5') ?></span>
            <?php else: ?>
                <?php $lead = false; ?>
            <?php endif; ?>
            <span class="break-words<?= $lead ? ' px-9' : '' ?>"><?= e($item['title']) ?></span>
        </<?= $tag ?>>
    <?php break; case 'product': ?>
        <article class="bio-card flex gap-3 p-3">
            <?php if ($item['image']): ?>
                <img class="bio-thumb h-24 w-24 shrink-0 object-cover" src="<?= e($item['image']) ?>" alt="<?= e($item['title']) ?>" loading="lazy" width="96" height="96">
            <?php else: ?>
                <span class="bio-accent bio-thumb grid h-24 w-20 shrink-0 place-items-center"><?= icon('shopping-bag', 'h-8 w-8') ?></span>
            <?php endif; ?>
            <div class="flex min-w-0 flex-1 flex-col">
                <?php if ($item['marketplace']): ?><?= $view->partial('partials/marketplace-badge', ['marketplace' => $item['marketplace']]) ?><?php endif; ?>
                <h2 class="mt-1 break-words text-sm font-semibold leading-snug"><?= e($item['title']) ?></h2>
                <?php if ($item['price'] !== null): ?><p class="font-extrabold"><?= e($item['price']) ?></p><?php endif; ?>
                <<?= $tag ?> class="bio-accent bio-shape mt-auto inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-sm font-semibold hover:brightness-110"<?= $href === null ? '' : ' href="' . e($href) . '"' . ($mode === 'preview' ? ' target="_blank"' : '') . ' rel="nofollow sponsored noopener"' ?>>
                    <?= e($item['cta'] ?: 'Lihat produk') ?> <?= icon('arrow-right', 'h-4 w-4') ?>
                </<?= $tag ?>>
            </div>
        </article>
    <?php break; case 'social': ?>
        <nav class="py-1 text-center" aria-label="<?= e($item['title'] ?: 'Media sosial') ?>">
            <?php if ($item['title'] !== ''): ?><h2 class="mb-2 text-sm font-semibold"><?= e($item['title']) ?></h2><?php endif; ?>
            <div class="flex flex-wrap justify-center gap-2">
                <?php foreach ($item['socials'] as $social): $socialTag = $interactive && $social['href'] !== null ? 'a' : 'span'; ?>
                    <<?= $socialTag ?> class="bio-card grid h-11 w-11 place-items-center rounded-full transition hover:scale-105"<?= $socialTag === 'a' ? ' href="' . e($social['href']) . '"' . $external : '' ?> aria-label="<?= e(SocialIcons::label($social['platform'])) ?>" title="<?= e(SocialIcons::label($social['platform'])) ?>">
                        <?= SocialIcons::svg($social['platform'], 'h-5 w-5') ?>
                    </<?= $socialTag ?>>
                <?php endforeach; ?>
            </div>
        </nav>
    <?php break; case 'profile': ?>
        <section class="py-1 text-center">
            <?php if ($item['title'] !== ''): ?><h2 class="break-words font-bold"><?= e($item['title']) ?></h2><?php endif; ?>
            <?php if ($item['text'] !== ''): ?><p class="mt-1 break-words text-sm text-slate-600 dark:text-slate-300"><?= nl2br(e($item['text'])) ?></p><?php endif; ?>
        </section>
    <?php break; case 'announcement': ?>
        <aside class="bio-card bio-announcement p-4 text-sm">
            <h2 class="bio-heading"><span class="bio-chip"><?= icon('megaphone', 'h-4 w-4') ?></span><span class="min-w-0 break-words"><?= e($item['title']) ?></span></h2>
            <?php if ($item['text'] !== ''): ?><p class="mt-2 break-words text-slate-600 dark:text-slate-300"><?= nl2br(e($item['text'])) ?></p><?php endif; ?>
            <?php if ($href !== null): ?><a class="mt-2 inline-flex items-center gap-1 font-semibold underline" href="<?= e($href) ?>"<?= $external ?>>Selengkapnya <?= icon('arrow-right', 'h-4 w-4') ?></a><?php endif; ?>
        </aside>
    <?php break; case 'schedule': ?>
        <section class="bio-card p-4 text-sm">
            <h2 class="bio-heading"><span class="bio-chip"><?= icon('calendar-clock', 'h-4 w-4') ?></span><span class="min-w-0 break-words"><?= e($item['title'] ?: 'Jadwal') ?></span></h2>
            <ul class="mt-3 space-y-2">
                <?php foreach ($item['rows'] as $row): ?>
                    <li class="bio-row"><span class="bio-when"><?= e($row['when']) ?></span><span class="min-w-0 flex-1 break-words"><?= e($row['what']) ?></span></li>
                <?php endforeach; ?>
            </ul>
            <?php if ($item['text'] !== ''): ?><p class="mt-3 break-words text-xs text-slate-500 dark:text-slate-400"><?= nl2br(e($item['text'])) ?></p><?php endif; ?>
        </section>
    <?php break; case 'faq': ?>
        <section class="bio-card p-4 text-sm">
            <h2 class="bio-heading"><span class="bio-chip"><?= icon('circle-question-mark', 'h-4 w-4') ?></span><span class="min-w-0 break-words"><?= e($item['title'] ?: 'Tanya jawab') ?></span></h2>
            <div class="mt-2 divide-y divide-slate-200 dark:divide-slate-700">
                <?php foreach ($item['rows'] as $row): ?>
                    <details class="group py-2">
                        <summary class="flex cursor-pointer list-none items-center gap-2 font-medium [&::-webkit-details-marker]:hidden">
                            <span class="min-w-0 flex-1 break-words"><?= e($row['q']) ?></span>
                            <?= icon('chevron-down', 'h-4 w-4 shrink-0 transition group-open:rotate-180') ?>
                        </summary>
                        <p class="mt-1 break-words text-slate-600 dark:text-slate-300"><?= nl2br(e($row['a'])) ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
        </section>
    <?php break; case 'recipe': ?>
        <article class="bio-card overflow-hidden text-sm">
            <?php if ($item['image']): ?>
                <img class="aspect-[4/3] w-full object-cover" src="<?= e($item['image']) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
            <?php else: ?>
                <div class="bio-accent flex items-center justify-center py-4"><?= icon('chef-hat', 'h-9 w-9') ?></div>
            <?php endif; ?>
            <div class="p-4">
                <h2 class="break-words text-base font-bold"><?= e($item['title']) ?></h2>
                <?php if ($item['minutes'] > 0 || $item['servings'] !== ''): ?>
                    <p class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs font-medium text-slate-500 dark:text-slate-400">
                        <?php if ($item['minutes'] > 0): ?><span class="inline-flex items-center gap-1"><?= icon('timer', 'h-4 w-4') ?><?= (int) $item['minutes'] ?> menit</span><?php endif; ?>
                        <?php if ($item['servings'] !== ''): ?><span class="inline-flex items-center gap-1"><?= icon('users', 'h-4 w-4') ?><?= e($item['servings']) ?></span><?php endif; ?>
                    </p>
                <?php endif; ?>
                <?php if ($item['text'] !== ''): ?><p class="mt-2 break-words text-slate-600 dark:text-slate-300"><?= nl2br(e($item['text'])) ?></p><?php endif; ?>
                <details class="group mt-3">
                    <summary class="bio-outline bio-shape flex cursor-pointer list-none items-center justify-center gap-2 px-3 py-2 font-semibold [&::-webkit-details-marker]:hidden">
                        <?= icon('list-checks', 'h-4 w-4') ?> Bahan &amp; langkah <?= icon('chevron-down', 'h-4 w-4 transition group-open:rotate-180') ?>
                    </summary>
                    <h3 class="mt-3 font-bold">Bahan</h3>
                    <ul class="mt-1 space-y-1">
                        <?php foreach ($item['ingredients'] as $ingredient): ?>
                            <li><label class="flex items-start gap-2"><input type="checkbox" class="bio-check mt-0.5"><span class="break-words"><?= e($ingredient) ?></span></label></li>
                        <?php endforeach; ?>
                    </ul>
                    <h3 class="mt-3 font-bold">Cara membuat</h3>
                    <ol class="mt-1 space-y-2">
                        <?php foreach ($item['steps'] as $number => $step): ?>
                            <li class="flex gap-2"><span class="bio-step"><?= $number + 1 ?></span><span class="min-w-0 break-words"><?= e($step) ?></span></li>
                        <?php endforeach; ?>
                    </ol>
                </details>
                <?php if ($href !== null): ?>
                    <a class="bio-accent bio-shape mt-3 flex items-center justify-center gap-2 px-3 py-2 font-semibold hover:brightness-110" href="<?= e($href) ?>"<?= $external ?>><?= icon('square-play', 'h-4 w-4') ?> Lihat video atau resep lengkap</a>
                <?php endif; ?>
            </div>
        </article>
    <?php break; case 'code': ?>
        <section class="bio-card p-4 text-sm">
            <h2 class="bio-heading"><span class="bio-chip"><?= icon('ticket', 'h-4 w-4') ?></span><span class="min-w-0 break-words"><?= e($item['title']) ?></span></h2>
            <div class="mt-3 flex items-center gap-2 rounded-xl border-2 border-dashed border-slate-300 py-1.5 pl-3 pr-1.5 dark:border-slate-600">
                <code class="min-w-0 flex-1 break-all font-mono text-base font-bold"><?= e($item['code']) ?></code>
                <button type="button" class="bio-accent bio-shape inline-flex shrink-0 items-center gap-1 px-3 py-1.5 text-xs font-semibold"<?= $interactive ? ' data-copy="' . e($item['code']) . '"' : ' tabindex="-1"' ?>><?= icon('copy', 'h-4 w-4') ?> Salin</button>
            </div>
            <?php if ($item['text'] !== ''): ?><p class="mt-2 break-words text-slate-600 dark:text-slate-300"><?= e($item['text']) ?></p><?php endif; ?>
            <?php if ($href !== null): ?><a class="mt-2 inline-flex items-center gap-1 font-semibold underline" href="<?= e($href) ?>"<?= $external ?>>Pakai sekarang <?= icon('arrow-right', 'h-4 w-4') ?></a><?php endif; ?>
        </section>
    <?php break; case 'embed': ?>
        <section>
            <?php if ($item['title'] !== ''): ?><h2 class="mb-2 text-center text-sm font-semibold"><?= e($item['title']) ?></h2><?php endif; ?>
            <?php if ($item['embed_url'] !== null && $mode !== 'example'): ?>
                <iframe class="bio-card w-full overflow-hidden <?= $item['provider'] === 'spotify' ? 'h-[152px]' : 'aspect-video' ?>" src="<?= e($item['embed_url']) ?>"
                        title="<?= e($item['title'] ?: ucfirst($item['provider'])) ?>" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"
                        allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture" allowfullscreen></iframe>
            <?php else: ?>
                <div class="bio-card flex aspect-video flex-col items-center justify-center gap-2 text-slate-500 dark:text-slate-400">
                    <span class="bio-accent grid h-12 w-12 place-items-center rounded-full"><?= icon('play', 'h-6 w-6') ?></span>
                    <span class="text-xs">Video atau musik tampil di sini</span>
                </div>
            <?php endif; ?>
        </section>
    <?php break; case 'divider': ?>
        <div class="flex items-center gap-3 py-1 text-xs text-slate-500">
            <span class="h-px flex-1 bg-slate-300 dark:bg-slate-700"></span>
            <?php if ($item['title'] !== ''): ?><span><?= e($item['title']) ?></span><span class="h-px flex-1 bg-slate-300 dark:bg-slate-700"></span><?php endif; ?>
        </div>
    <?php break; endswitch; ?>

<?php if ($item['sample'] && $mode === 'preview'): ?>
    </div>
<?php endif; ?>
