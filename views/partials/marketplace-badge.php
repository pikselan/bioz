<?php
$styles = [
    'shopee' => 'bg-orange-500 text-white',
    'tokopedia' => 'bg-emerald-600 text-white',
    'tiktok' => 'bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900',
    'other' => 'bg-slate-500 text-white',
];
?>
<span class="badge <?= $styles[$marketplace] ?? $styles['other'] ?>"><?= e(\Bioz\Models\Link::MARKETPLACES[$marketplace] ?? 'Marketplace') ?></span>
