<!doctype html>
<html lang="id" class="h-full">
<head>
    <?= $view->partial('partials/head', [
        'title' => $title ?? null, 'fullTitle' => $fullTitle ?? false, 'description' => $description ?? null,
        'canonical' => $canonical ?? null, 'robots' => $robots ?? null, 'jsonld' => $jsonld ?? [],
    ]) ?>
</head>
<body class="flex min-h-full flex-col bg-slate-50 text-slate-800 antialiased dark:bg-slate-950 dark:text-slate-200">
<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/85 backdrop-blur dark:border-slate-800 dark:bg-slate-900/85">
    <div class="mx-auto flex h-16 max-w-6xl items-center gap-3 px-4">
        <?= $view->partial('partials/logo') ?>
        <nav class="ml-auto flex items-center gap-1 sm:gap-2" aria-label="Utama">
            <a href="/untuk" class="btn-ghost hidden md:inline-flex"><?= icon('users', 'h-4 w-4') ?> Untuk siapa</a>
            <a href="/pricing" class="btn-ghost hidden sm:inline-flex"><?= icon('receipt', 'h-4 w-4') ?> Harga</a>
            <?= $view->partial('partials/theme-toggle') ?>
            <?php if ($app->auth()->check()): ?>
                <a href="/dashboard" class="btn-primary"><?= icon('layout-grid', 'h-4 w-4') ?> Dashboard</a>
            <?php else: ?>
                <a href="/login" class="btn-ghost">Masuk</a>
                <a href="/register" class="btn-primary">Daftar</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="flex-1">
    <div class="mx-auto w-full max-w-6xl px-4 empty:hidden"><?= trim($view->partial('partials/flash')) ?></div>
    <?= $content ?>
</main>
<footer class="border-t border-slate-200 bg-white text-sm text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 md:grid-cols-[1.2fr_2fr_1fr]">
        <div>
            <?= $view->partial('partials/logo') ?>
            <p class="mt-3 max-w-xs">Satu link untuk materi, karya, jualan, dan semua akun Anda.</p>
        </div>
        <nav aria-label="Untuk siapa">
            <p class="font-semibold text-slate-800 dark:text-slate-200">Bioz untuk</p>
            <ul class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3">
                <?php foreach (\Bioz\Models\Persona::all() as $key => $persona): ?>
                    <li><a class="flex items-center gap-1.5 hover:text-brand-700 dark:hover:text-brand-300" href="/untuk/<?= e($key) ?>"><?= icon($persona['icon'], 'h-4 w-4 shrink-0 text-brand-500') ?><span><?= e($persona['label']) ?></span></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <nav aria-label="Bioz">
            <p class="font-semibold text-slate-800 dark:text-slate-200">Bioz</p>
            <ul class="mt-3 space-y-2">
                <li><a class="hover:text-brand-700 dark:hover:text-brand-300" href="/pricing">Harga</a></li>
                <li><a class="hover:text-brand-700 dark:hover:text-brand-300" href="/untuk">Untuk siapa</a></li>
                <li><a class="hover:text-brand-700 dark:hover:text-brand-300" href="/register">Daftar gratis</a></li>
                <li><a class="hover:text-brand-700 dark:hover:text-brand-300" href="/report">Laporkan penyalahgunaan</a></li>
            </ul>
        </nav>
    </div>
    <p class="border-t border-slate-200 py-4 text-center text-xs dark:border-slate-800">&copy; <?= gmdate('Y') ?> Bioz &mdash; bioz.my.id</p>
</footer>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
