<?php
/** Public bio page shell: no session, no dashboard chrome. */
$theme = $page['theme'];
?><!doctype html>
<html lang="id" class="h-full<?= $theme === 'dark' ? ' dark' : '' ?>"<?= $theme === 'auto' ? '' : ' data-theme-lock="' . e($theme) . '"' ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="<?= $theme === 'auto' ? 'light dark' : e($theme) ?>">
    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e($description) ?>">
    <?php if ($noindex): ?><meta name="robots" content="noindex"><?php endif; ?>
    <link rel="canonical" href="<?= e($url) ?>">
    <meta property="og:type" content="profile">
    <meta property="og:site_name" content="Bioz">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="<?= e($title) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:url" content="<?= e($url) ?>">
    <?php if ($image !== null): ?><meta property="og:image" content="<?= e($image) ?>"><?php endif; ?>
    <meta name="twitter:card" content="summary">
    <meta name="theme-color" content="<?= e($page['accent_color']) ?>">
    <link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
    <script src="<?= e(asset('js/theme.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <?php foreach ($jsonld as $node): ?>
        <?= json_ld($node) . "\n" ?>
    <?php endforeach; ?>
</head>
<body class="bio-body bio-bg-<?= e($page['background']) ?> bio-shape-<?= e($page['button_style']) ?> text-slate-800 antialiased dark:text-slate-100"
      style="--accent: <?= e($page['accent_color']) ?>; --accent-contrast: <?= e(contrast_color($page['accent_color'])) ?>">
<?= $content ?>
<?= $view->partial('partials/share-dialog') ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
