<?php
use Bioz\Core\SocialIcons;

$external = $preview ? ' target="_blank" rel="noopener"' : ' rel="noopener"';
?>
<main class="mx-auto flex min-h-screen w-full max-w-md flex-col px-4 pb-8 pt-10">
    <header class="text-center">
        <?php if ($page['avatar_path']): ?>
            <img class="mx-auto h-24 w-24 rounded-full object-cover shadow-md ring-4 ring-white dark:ring-slate-800" src="/media/<?= e($page['avatar_path']) ?>" alt="Foto <?= e($page['display_name']) ?>" width="96" height="96">
        <?php else: ?>
            <span class="bio-accent mx-auto grid h-24 w-24 place-items-center rounded-full text-4xl font-bold shadow-md" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($page['display_name'], 0, 1))) ?></span>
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
            <?php if ($item['type'] === 'link'): ?>
                <a class="bio-button" href="<?= e($item['href']) ?>"<?= $external ?>>
                    <?php if ($item['image']): ?><img class="bio-thumb absolute left-1.5 top-1.5 h-10 w-10 object-cover" src="<?= e($item['image']) ?>" alt="" loading="lazy"><?php endif; ?>
                    <span class="break-words <?= $item['image'] ? 'px-10' : '' ?>"><?= e($item['title']) ?></span>
                </a>
            <?php elseif ($item['type'] === 'product'): ?>
                <article class="bio-card flex gap-3 p-3">
                    <?php if ($item['image']): ?><img class="bio-thumb h-24 w-24 shrink-0 object-cover" src="<?= e($item['image']) ?>" alt="<?= e($item['title']) ?>" loading="lazy"><?php endif; ?>
                    <div class="flex min-w-0 flex-1 flex-col">
                        <?php if ($item['marketplace']): ?><?= $view->partial('partials/marketplace-badge', ['marketplace' => $item['marketplace']]) ?><?php endif; ?>
                        <h2 class="mt-1 break-words text-sm font-semibold leading-snug"><?= e($item['title']) ?></h2>
                        <?php if ($item['price'] !== null): ?><p class="font-extrabold"><?= e($item['price']) ?></p><?php endif; ?>
                        <a class="bio-accent bio-shape mt-auto inline-flex justify-center px-3 py-1.5 text-sm font-semibold hover:brightness-110" href="<?= e($item['href']) ?>"<?= $preview ? ' target="_blank"' : '' ?> rel="nofollow sponsored noopener">
                            <?= e($item['cta'] ?: 'Lihat produk') ?>
                        </a>
                    </div>
                </article>
            <?php elseif ($item['type'] === 'social'): ?>
                <nav class="py-1 text-center" aria-label="<?= e($item['title'] ?: 'Media sosial') ?>">
                    <?php if ($item['title'] !== ''): ?><h2 class="mb-2 text-sm font-semibold"><?= e($item['title']) ?></h2><?php endif; ?>
                    <div class="flex flex-wrap justify-center gap-2">
                        <?php foreach ($item['socials'] as $social): ?>
                            <a class="bio-card grid h-11 w-11 place-items-center rounded-full transition hover:scale-105" href="<?= e($social['href']) ?>" aria-label="<?= e(SocialIcons::label($social['platform'])) ?>" title="<?= e(SocialIcons::label($social['platform'])) ?>"<?= $external ?>>
                                <?= SocialIcons::svg($social['platform'], 'h-5 w-5') ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </nav>
            <?php elseif ($item['type'] === 'profile'): ?>
                <section class="py-1 text-center">
                    <?php if ($item['title'] !== ''): ?><h2 class="break-words font-bold"><?= e($item['title']) ?></h2><?php endif; ?>
                    <?php if ($item['text'] !== ''): ?><p class="mt-1 break-words text-sm text-slate-600 dark:text-slate-300"><?= nl2br(e($item['text'])) ?></p><?php endif; ?>
                </section>
            <?php elseif ($item['type'] === 'announcement'): ?>
                <aside class="bio-card bio-announcement p-4 text-sm">
                    <h2 class="break-words font-bold">📣 <?= e($item['title']) ?></h2>
                    <?php if ($item['text'] !== ''): ?><p class="mt-1 break-words text-slate-600 dark:text-slate-300"><?= nl2br(e($item['text'])) ?></p><?php endif; ?>
                    <?php if ($item['href'] !== null): ?><a class="mt-2 inline-block font-semibold underline" href="<?= e($item['href']) ?>"<?= $external ?>>Selengkapnya →</a><?php endif; ?>
                </aside>
            <?php elseif ($item['type'] === 'embed'): ?>
                <section>
                    <?php if ($item['title'] !== ''): ?><h2 class="mb-2 text-center text-sm font-semibold"><?= e($item['title']) ?></h2><?php endif; ?>
                    <iframe class="bio-card w-full overflow-hidden <?= $item['provider'] === 'spotify' ? 'h-[152px]' : 'aspect-video' ?>" src="<?= e($item['embed_url']) ?>"
                            title="<?= e($item['title'] ?: ucfirst($item['provider'])) ?>" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"
                            allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture" allowfullscreen></iframe>
                </section>
            <?php elseif ($item['type'] === 'divider'): ?>
                <div class="flex items-center gap-3 py-1 text-xs text-slate-500">
                    <span class="h-px flex-1 bg-slate-300 dark:bg-slate-700"></span>
                    <?php if ($item['title'] !== ''): ?><span><?= e($item['title']) ?></span><span class="h-px flex-1 bg-slate-300 dark:bg-slate-700"></span><?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <?php if ($affiliate): ?>
        <p class="mt-6 text-center text-xs text-slate-500 dark:text-slate-400">Halaman ini memuat link afiliasi. Pemilik dapat menerima komisi dari pembelian Anda, tanpa biaya tambahan.</p>
    <?php endif; ?>

    <footer class="mt-auto space-y-2 pt-8 text-center text-xs text-slate-500 dark:text-slate-400">
        <?php if ($showBranding): ?>
            <p><a class="bio-card inline-flex items-center gap-1 rounded-full px-3 py-1.5 font-semibold" href="<?= e(absolute_url('/')) ?>"<?= $external ?>>Dibuat dengan Bioz</a></p>
        <?php endif; ?>
        <p><a class="hover:underline" href="<?= e(absolute_url('/report?url=' . rawurlencode($url))) ?>"<?= $external ?>>Laporkan halaman</a></p>
    </footer>
</main>
