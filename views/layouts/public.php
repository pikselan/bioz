<!doctype html>
<html lang="id" class="h-full">
<head>
    <?= $view->partial('partials/head', ['title' => $title ?? null, 'description' => $description ?? null]) ?>
</head>
<body class="flex min-h-full flex-col bg-slate-50 text-slate-800 antialiased dark:bg-slate-950 dark:text-slate-200">
<header class="border-b border-slate-200 bg-white/80 backdrop-blur dark:border-slate-800 dark:bg-slate-900/80">
    <div class="mx-auto flex h-16 max-w-6xl items-center gap-3 px-4">
        <?= $view->partial('partials/logo') ?>
        <nav class="ml-auto flex items-center gap-1 sm:gap-2">
            <a href="/pricing" class="btn-ghost hidden sm:inline-flex">Harga</a>
            <?= $view->partial('partials/theme-toggle') ?>
            <?php if ($app->auth()->check()): ?>
                <a href="/dashboard" class="btn-primary">Dashboard</a>
            <?php else: ?>
                <a href="/login" class="btn-ghost">Masuk</a>
                <a href="/register" class="btn-primary">Daftar</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="flex-1">
    <div class="mx-auto w-full max-w-6xl px-4 pt-4"><?= $view->partial('partials/flash') ?></div>
    <?= $content ?>
</main>
<footer class="border-t border-slate-200 py-8 text-sm text-slate-500 dark:border-slate-800 dark:text-slate-400">
    <div class="mx-auto flex max-w-6xl flex-col items-center gap-3 px-4 sm:flex-row sm:justify-between">
        <p>&copy; <?= gmdate('Y') ?> Bioz &mdash; bioz.my.id</p>
        <nav class="flex flex-wrap justify-center gap-4">
            <a class="hover:text-slate-800 dark:hover:text-slate-200" href="/pricing">Harga</a>
            <a class="hover:text-slate-800 dark:hover:text-slate-200" href="/report">Laporkan penyalahgunaan</a>
        </nav>
    </div>
</footer>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
