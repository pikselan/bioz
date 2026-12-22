<?php
/** @var int $page, $pages; $query = current filters; $path */
if ($pages <= 1) {
    return;
}
$url = static function ($number) use ($query, $path) {
    $params = array_filter($query, static function ($value) {
        return $value !== '' && $value !== null;
    });
    $params['page'] = $number;
    return $path . '?' . http_build_query($params);
};
?>
<nav class="mt-4 flex items-center justify-between gap-3 text-sm" aria-label="Halaman">
    <?php if ($page > 1): ?>
        <a class="btn-secondary" href="<?= e($url($page - 1)) ?>">&larr; Sebelumnya</a>
    <?php else: ?><span></span><?php endif; ?>
    <span class="text-slate-500">Halaman <?= (int) $page ?> dari <?= (int) $pages ?></span>
    <?php if ($page < $pages): ?>
        <a class="btn-secondary" href="<?= e($url($page + 1)) ?>">Berikutnya &rarr;</a>
    <?php else: ?><span></span><?php endif; ?>
</nav>
