<?php
/**
 * @var string|null $title, $description, $canonical, $robots
 * @var bool|null $fullTitle use $title as is, without the " · Bioz" suffix
 * @var array|null $jsonld schema.org nodes
 */
$heading = $title ?? 'Bioz';
$pageTitle = empty($fullTitle) ? $heading . ' · Bioz' : $heading;
$summary = $description ?? 'Bioz: halaman link bio dan shortlink untuk kreator, pengajar, pelajar, dan usaha di Indonesia.';
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light dark">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($summary) ?>">
<?php if (!empty($robots)): ?>
<meta name="robots" content="<?= e($robots) ?>">
<?php endif; ?>
<?php if (!empty($canonical)): ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Bioz">
<meta property="og:locale" content="id_ID">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($summary) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e(absolute_url(asset('img/og.jpg'))) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Bioz: satu link untuk karya, kelas, dan jualan">
<meta name="twitter:card" content="summary_large_image">
<?php endif; ?>
<meta name="theme-color" content="#7c3aed">
<link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
<script src="<?= e(asset('js/theme.js')) ?>"></script>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<?php foreach ($jsonld ?? [] as $node): ?>
<?= json_ld($node) . "\n" ?>
<?php endforeach; ?>
