<!doctype html>
<html lang="id" class="h-full">
<head>
    <?= $view->partial('partials/head', ['title' => $title ?? null]) ?>
    <meta name="robots" content="noindex">
</head>
<body class="flex min-h-full flex-col items-center bg-slate-50 px-4 text-slate-800 antialiased dark:bg-slate-950 dark:text-slate-200">
<header class="flex w-full max-w-md items-center justify-between py-4">
    <?= $view->partial('partials/logo') ?>
    <?= $view->partial('partials/theme-toggle') ?>
</header>
<main class="flex w-full max-w-md flex-1 flex-col justify-center pb-16">
    <?= $content ?>
</main>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
