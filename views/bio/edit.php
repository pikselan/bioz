<?php

use Bioz\Models\BioBlock;

$id = (int) $page['id'];
$base = '/dashboard/bio/' . $id;
$url = absolute_url('/' . $page['slug']);
$canEdit = in_array($app->auth()->workspace()['role'], \Bioz\Controllers\Controller::EDITORS, true) && $app->auth()->isVerified();
$value = static function (string $key) use ($page) {
    return old($key, $page[$key] ?? '');
};
$resubmitted = old('display_name', null) !== null;
$published = $resubmitted ? old('is_published', '') === '1' : (bool) $page['is_published'];
$indexable = $resubmitted ? old('is_indexable', '') === '1' : (bool) $page['is_indexable'];
$branding = $resubmitted && $plan['feature_remove_branding'] ? old('show_branding', '') === '1' : (bool) $page['show_branding'];
$maxBlocks = $plan['max_blocks_per_page'];
$full = $maxBlocks !== null && count($blocks) >= (int) $maxBlocks;
?>
<div class="flex flex-wrap items-center gap-2">
    <a class="link truncate" href="<?= e($url) ?>" target="_blank" rel="noopener"><?= e(preg_replace('#^https?://#', '', $url)) ?></a>
    <button type="button" class="btn-ghost px-2 py-1 text-xs" data-copy="<?= e($url) ?>"><?= icon('copy', 'h-4 w-4') ?> Salin</button>
    <button type="button" class="btn-ghost px-2 py-1 text-xs" data-share="<?= e($url) ?>" data-share-title="<?= e($page['display_name']) ?>"><?= icon('qr-code', 'h-4 w-4') ?> Bagikan &amp; QR</button>
    <?php if (!$page['is_published']): ?><span class="badge badge-neutral">Draf</span><?php endif; ?>
    <?php if ($page['suspended_at'] !== null): ?><span class="badge badge-danger">Ditangguhkan</span><?php endif; ?>
    <a class="btn-secondary ml-auto py-1 text-xs lg:hidden" href="<?= $base ?>/preview" target="_blank" rel="noopener"><?= icon('eye', 'h-4 w-4') ?> Pratinjau</a>
</div>

<div class="mt-4 grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
    <div class="min-w-0 space-y-6">
        <section id="blocks" class="card scroll-mt-20 p-5">
            <div class="flex items-center gap-2">
                <h2 class="font-bold">Blok</h2>
                <span class="text-sm text-slate-500"><?= count($blocks) ?> / <?= e(format_limit($maxBlocks)) ?></span>
                <span class="ml-auto text-sm text-emerald-600" data-sort-status role="status"></span>
            </div>

            <?php if ($canEdit): ?>
                <?php if ($full): ?>
                    <p class="hint mt-3">Batas blok per halaman tercapai. <a class="link" href="/pricing">Upgrade paket</a> untuk menambah.</p>
                <?php else: ?>
                    <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Tambah blok</p>
                    <div class="mt-2 grid grid-cols-3 gap-2 sm:grid-cols-4">
                        <?php foreach (BioBlock::TYPES as $type => $label): ?>
                            <?php $locked = $type === 'product' && !$plan['feature_product_blocks']; ?>
                            <a class="block-tile<?= $locked ? ' opacity-60' : '' ?>" href="<?= $locked ? '/pricing' : $base . '/blocks/new?type=' . e($type) ?>"<?= $locked ? ' title="Tersedia mulai paket Starter"' : '' ?>>
                                <span class="icon-badge-soft h-9 w-9"><?= icon($locked ? 'lock' : BioBlock::ICONS[$type], 'h-5 w-5') ?></span>
                                <?= e($label) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($blocks === []): ?>
                <p class="mt-4 rounded-lg bg-slate-100 p-4 text-center text-sm text-slate-500 dark:bg-slate-800">Belum ada blok.</p>
            <?php endif; ?>
            <ul class="mt-4 space-y-2" data-sortable="<?= $base ?>/reorder" data-token="<?= $canEdit ? e($app->csrf()->token()) : '' ?>">
                <?php foreach ($blocks as $index => $block): $data = BioBlock::data($block); $blockUrl = $base . '/blocks/' . (int) $block['id']; ?>
                    <li class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white p-2 dark:border-slate-700 dark:bg-slate-900" data-block-id="<?= (int) $block['id'] ?>">
                        <?php if ($canEdit): ?>
                            <span class="cursor-grab touch-none select-none text-slate-400" data-drag-handle title="Geser untuk mengurutkan" aria-hidden="true"><?= icon('grip-vertical', 'h-5 w-5') ?></span>
                        <?php endif; ?>
                        <?php if ($block['image_path']): ?>
                            <img class="h-10 w-10 shrink-0 rounded-lg object-cover" src="/media/<?= e($block['image_path']) ?>" alt="">
                        <?php else: ?>
                            <span class="icon-badge-soft h-10 w-10"><?= icon(BioBlock::ICONS[$block['type']], 'h-5 w-5') ?></span>
                        <?php endif; ?>
                        <div class="min-w-0 flex-1 <?= $block['is_active'] ? '' : 'opacity-50' ?>">
                            <p class="truncate text-sm font-semibold">
                                <?= e($block['title'] ?: ($data['text'] ?? '') ?: ($data['code'] ?? '') ?: BioBlock::TYPES[$block['type']]) ?>
                            </p>
                            <p class="truncate text-xs text-slate-500">
                                <?php if (!empty($data['sample']) && !$block['is_active']): ?><span class="badge badge-brand mr-1">Contoh</span><?php endif; ?>
                                <?= e(BioBlock::TYPES[$block['type']]) ?>
                                <?php if (!$block['is_active']): ?> · disembunyikan<?php endif; ?>
                                <?php if ($block['is_active'] && ($block['type'] === 'social' || in_array($block['type'], BioBlock::CLICKABLE, true))): ?> · <?= e(format_number($block['click_count'])) ?> klik<?php endif; ?>
                            </p>
                        </div>
                        <?php if ($canEdit): ?>
                            <div class="flex shrink-0 items-center">
                                <?php foreach (['up' => ['arrow-up', 'Naikkan', $index === 0], 'down' => ['arrow-down', 'Turunkan', $index === count($blocks) - 1]] as $direction => $button): ?>
                                    <form method="post" action="<?= $blockUrl ?>/move">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="direction" value="<?= $direction ?>">
                                        <button class="btn-icon h-8 w-8" aria-label="<?= $button[1] ?>" title="<?= $button[1] ?>"<?= $button[2] ? ' disabled' : '' ?>><?= icon($button[0], 'h-4 w-4') ?></button>
                                    </form>
                                <?php endforeach; ?>
                                <form method="post" action="<?= $blockUrl ?>/toggle" class="hidden sm:block">
                                    <?= csrf_field() ?>
                                    <button class="btn-icon h-8 w-8" aria-label="<?= $block['is_active'] ? 'Sembunyikan' : 'Tampilkan' ?>" title="<?= $block['is_active'] ? 'Sembunyikan' : 'Tampilkan' ?>">
                                        <?= icon($block['is_active'] ? 'eye' : 'eye-off', 'h-4 w-4') ?>
                                    </button>
                                </form>
                                <a class="btn-icon h-8 w-8" href="<?= $blockUrl ?>/edit" aria-label="Ubah" title="Ubah"><?= icon('pencil', 'h-4 w-4') ?></a>
                            </div>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <form method="post" action="<?= $base ?>" enctype="multipart/form-data" class="card space-y-4 p-5">
            <h2 class="font-bold">Profil &amp; tampilan</h2>
            <fieldset class="space-y-4"<?= $canEdit ? '' : ' disabled' ?>>
                <div>
                    <label class="label" for="slug">Alamat halaman</label>
                    <div class="flex items-center gap-2">
                        <span class="shrink-0 text-sm text-slate-500"><?= e(preg_replace('#^https?://#', '', absolute_url('/'))) ?></span>
                        <input class="input" id="slug" name="slug" required maxlength="64" value="<?= e($value('slug')) ?>">
                    </div>
                    <?= field_error('slug') ?>
                    <p class="hint">Mengganti alamat membuat tautan lama tidak berfungsi.</p>
                </div>
                <div>
                    <label class="label" for="display_name">Nama tampilan</label>
                    <input class="input" id="display_name" name="display_name" required maxlength="100" value="<?= e($value('display_name')) ?>">
                    <?= field_error('display_name') ?>
                </div>
                <div>
                    <label class="label" for="bio">Bio</label>
                    <textarea class="input" id="bio" name="bio" rows="3" maxlength="500"><?= e($value('bio')) ?></textarea>
                    <?= field_error('bio') ?>
                </div>
                <div>
                    <label class="label" for="avatar">Foto profil</label>
                    <input class="input" type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp">
                    <?= field_error('avatar') ?>
                    <?php if ($page['avatar_path']): ?>
                        <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_avatar" value="1"> Hapus foto saat ini</label>
                    <?php endif; ?>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <?php foreach (['theme' => ['Tema', \Bioz\Services\BioService::THEMES], 'button_style' => ['Bentuk tombol', \Bioz\Services\BioService::BUTTON_STYLES], 'background' => ['Latar', \Bioz\Services\BioService::BACKGROUNDS]] as $key => $field): ?>
                        <div>
                            <label class="label" for="<?= $key ?>"><?= $field[0] ?></label>
                            <select class="input" id="<?= $key ?>" name="<?= $key ?>">
                                <?php foreach ($field[1] as $option => $label): ?>
                                    <option value="<?= $option ?>"<?= selected($option, $value($key)) ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endforeach; ?>
                    <div>
                        <label class="label" for="accent_color">Warna aksen</label>
                        <input class="h-10 w-full cursor-pointer rounded-lg border border-slate-300 bg-white p-1 dark:border-slate-700 dark:bg-slate-950" type="color" id="accent_color" name="accent_color" value="<?= e($value('accent_color')) ?>">
                        <?= field_error('accent_color') ?>
                    </div>
                </div>
                <details>
                    <summary class="cursor-pointer text-sm font-semibold">Judul &amp; deskripsi untuk Google dan saat dibagikan</summary>
                    <div class="mt-3 space-y-3">
                        <div>
                            <label class="label" for="seo_title">Judul</label>
                            <input class="input" id="seo_title" name="seo_title" maxlength="120" value="<?= e($value('seo_title')) ?>" placeholder="<?= e($page['display_name']) ?>">
                        </div>
                        <div>
                            <label class="label" for="seo_description">Deskripsi</label>
                            <textarea class="input" id="seo_description" name="seo_description" rows="2" maxlength="200"><?= e($value('seo_description')) ?></textarea>
                        </div>
                    </div>
                </details>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_published" value="1"<?= checked($published) ?>> Terbitkan halaman</label>
                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" class="mt-0.5" name="is_indexable" value="1"<?= checked($indexable) ?>>
                    <span>Izinkan mesin pencari (Google, dll.) menampilkan halaman ini
                        <span class="block text-xs text-slate-500">Matikan bila halaman hanya untuk orang yang Anda beri link.</span></span>
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="show_branding" value="1"<?= checked($branding || !$plan['feature_remove_branding']) ?><?= $plan['feature_remove_branding'] ? '' : ' disabled' ?>>
                    Tampilkan label "Dibuat dengan Bioz"
                    <?php if (!$plan['feature_remove_branding']): ?><a class="link" href="/pricing">Upgrade</a><?php endif; ?>
                </label>
                <?= field_error('show_branding') ?>
            </fieldset>
            <?php if ($canEdit): ?>
                <div class="flex justify-end"><?= csrf_field() ?><button class="btn-primary">Simpan</button></div>
            <?php endif; ?>
        </form>

        <?php if ($canEdit): ?>
            <form method="post" action="<?= $base ?>/delete" class="card flex flex-wrap items-center gap-3 p-5" data-confirm="Hapus halaman?">
                <?= csrf_field() ?>
                <p class="text-sm text-slate-500">Menghapus halaman beserta semua bloknya.</p>
                <button class="btn-danger ml-auto">Hapus halaman</button>
            </form>
        <?php endif; ?>
    </div>

    <aside class="sticky top-20 hidden lg:block" aria-label="Pratinjau">
        <div class="overflow-hidden rounded-[2rem] border-8 border-slate-900 shadow-xl dark:border-slate-700">
            <iframe class="h-[640px] w-full bg-white" src="<?= $base ?>/preview" title="Pratinjau halaman" data-preview></iframe>
        </div>
    </aside>
</div>
