<?php
/** Server-rendered SVG bar chart. $daily = [['date' => 'Y-m-d', $key => int]], $key, $label */
$max = 0;
foreach ($daily as $day) {
    $max = max($max, (int) $day[$key]);
}
$count = max(1, count($daily));
$width = 600;
$height = 140;
$slot = $width / $count;
$bar = max(1, $slot * 0.7);
?>
<figure>
    <svg viewBox="0 0 <?= $width ?> <?= $height ?>" preserveAspectRatio="none" class="h-36 w-full" role="img"
         aria-label="<?= e($label) ?> per hari, maksimum <?= (int) $max ?>">
        <line x1="0" y1="<?= $height - 1 ?>" x2="<?= $width ?>" y2="<?= $height - 1 ?>" class="stroke-slate-200 dark:stroke-slate-700" stroke-width="1"/>
        <?php foreach ($daily as $i => $day): ?>
            <?php $value = (int) $day[$key]; $h = $max > 0 ? max($value > 0 ? 2 : 0, ($height - 8) * $value / $max) : 0; ?>
            <rect x="<?= round($i * $slot + ($slot - $bar) / 2, 2) ?>" y="<?= round($height - 1 - $h, 2) ?>" width="<?= round($bar, 2) ?>" height="<?= round($h, 2) ?>" class="fill-brand-500">
                <title><?= e($day['date']) ?>: <?= $value ?></title>
            </rect>
        <?php endforeach; ?>
    </svg>
    <figcaption class="mt-1 flex justify-between text-xs text-slate-500">
        <span><?= e($daily[0]['date'] ?? '') ?></span>
        <span>Maks <?= e(format_number($max)) ?>/hari</span>
        <span><?= e($daily[$count - 1]['date'] ?? '') ?></span>
    </figcaption>
</figure>
