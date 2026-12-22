<?php
$id = (int) $page['id'];
$base = '/dashboard/bio/' . $id;
$url = absolute_url('/' . $page['slug']);
$canEdit = in_array($app->auth()->workspace()['role'], \Bioz\Controllers\Controller::EDITORS, true) && $app->auth()->isVerified();
$value = static function (string $key) use ($page) {
    return old($key, $page[$key] ?? '');
};
$resubmitted = old('display_name', null) !== null;
$published = $resubmitted ? old('is_published', '') === '1' : (bool) $page['is_published'];
$branding = $resubmitted && $plan['feature_remove_branding'] ? old('show_branding', '') === '1' : (bool) $page['show_branding'];
$maxBlocks = $plan['max_blocks_per_page'];
$full = $maxBlocks !== null && count($blocks) >= (int) $maxBlocks;
?>
<div class="flex flex-wrap items-center gap-2">
    <a class="link truncate" href="<?= e($url) ?>" target="_blank" rel="noopener"><?= e(preg_replace('#^https?://#', '', $url)) ?></a>
    <button type="button" class="btn-ghost px-2 py-1 text-xs" data-copy="<?= e($url) ?>">Salin</button>
    <?php if (!$page['is_published']): ?><span class="badge badge-neutral">Draf</span><?php endif; ?>
    <?php if ($page['suspended_at'] !== null): ?><span class="badge badge-danger">Ditangguhkan</span><?php endif; ?>
    <a class="btn-secondary ml-auto py-1 text-xs lg:hidden" href="<?= $base ?>/preview" target="_blank" rel="noopener">Pratinjau</a>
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
                    <div class="mt-3 flex flex-wrap gap-2">
                        <?php foreach (\Bioz\Models\BioBlock::TYPES as $type => $label): ?>
                            <?php if ($type === 'product' && !$plan['feature_product_blocks']): ?>
                                <a class="btn-secondary py-1 text-xs opacity-60" href="/pricing" title="Tersedia mulai paket Starter">+ <?= e($label) ?> 🔒</a>
                            <?php else: ?>
                                <a class="btn-secondary py-1 text-xs" href="<?= $base ?>/blocks/new?type=<?= e($type) ?>">+ <?= e($label) ?></a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($blocks === []): ?>
                <p class="mt-4 rounded-lg bg-slate-100 p-4 text-center text-sm text-slate-500 dark:bg-slate-800">Belum ada blok.</p>
            <?php endif; ?>
            <ul class="mt-4 space-y-2" data-sortable="<?= $base ?>/reorder" data-token="<?= $canEdit ? e($app->csrf()->token()) : '' ?>">
                <?php foreach ($blocks as $index => $block): $data = \Bioz\Models\BioBlock::data($block); $blockUrl = $base . '/blocks/' . (int) $block['id']; ?>
                    <li class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white p-2 dark:border-slate-700 dark:bg-slate-900" data-block-id="<?= (int) $block['id'] ?>">
                        <?php if ($canEdit): ?>
                            <span class="cursor-grab touch-none select-none px-1 text-slate-400" data-drag-handle title="Geser untuk mengurutkan" aria-hidden="true">⠿</span>
                        <?php endif; ?>
                        <?php if ($block['image_path']): ?>
                            <img class="h-10 w-10 shrink-0 rounded-lg object-cover" src="/media/<?= e($block['image_path']) ?>" alt="">
                        <?php endif; ?>
                        <div class="min-w-0 flex-1 <?= $block['is_active'] ? '' : 'opacity-50' ?>">
                            <p class="truncate text-sm font-semibold">
                                <?= e($block['title'] ?: ($data['text'] ?? '') ?: \Bioz\Models\BioBlock::TYPES[$block['type']]) ?>
                            </p>
                            <p class="truncate text-xs text-slate-500">
                                <?= e(\Bioz\Models\BioBlock::TYPES[$block['type']]) ?>
                                <?php if (!$block['is_active']): ?> · disembunyikan<?php endif; ?>
                                <?php if (in_array($block['type'], ['link', 'product', 'announcement', 'social'], true)): ?> · <?= e(format_number($block['click_count'])) ?> klik<?php endif; ?>
                            </p>
                        </div>
                        <?php if ($canEdit): ?>
                            <div class="flex shrink-0 items-center">
                                <?php foreach (['up' => ['↑', 'Naikkan', $index === 0], 'down' => ['↓', 'Turunkan', $index === count($blocks) - 1]] as $direction => $button): ?>
                                    <form method="post" action="<?= $blockUrl ?>/move">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="direction" value="<?= $direction ?>">
                                        <button class="btn-icon h-8 w-8" aria-label="<?= $button[1] ?>" title="<?= $button[1] ?>"<?= $button[2] ? ' disabled' : '' ?>><?= $button[0] ?></button>
                                    </form>
                                <?php endforeach; ?>
                                <form method="post" action="<?= $blockUrl ?>/toggle" class="hidden sm:block">
                                    <?= csrf_field() ?>
                                    <button class="btn-icon h-8 w-8" aria-label="<?= $block['is_active'] ? 'Sembunyikan' : 'Tampilkan' ?>" title="<?= $block['is_active'] ? 'Sembunyikan' : 'Tampilkan' ?>">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>
                                            <?php if (!$block['is_active']): ?><path d="M4 4l16 16"/><?php endif; ?>
                                        </svg>
                                    </button>
                                </form>
                                <a class="btn-icon h-8 w-8" href="<?= $blockUrl ?>/edit" aria-label="Ubah" title="Ubah">✎</a>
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
                    <summary class="cursor-pointer text-sm font-semibold">SEO (judul &amp; deskripsi saat dibagikan)</summary>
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
