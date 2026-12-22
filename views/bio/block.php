<?php
$base = '/dashboard/bio/' . (int) $page['id'];
$action = $block === null ? $base . '/blocks' : $base . '/blocks/' . (int) $block['id'];
$data = $block === null ? [] : \Bioz\Models\BioBlock::data($block);
$value = static function (string $key, $default = '') use ($block) {
    return old($key, $block[$key] ?? $default);
};
// After a validation error, unchecked boxes are simply absent from old input.
$resubmitted = old('title', null) !== null;
$active = $resubmitted ? old('is_active', '') === '1' : ($block === null || $block['is_active']);
$titleLabels = ['announcement' => 'Judul pengumuman', 'product' => 'Nama produk', 'social' => 'Judul (opsional)', 'embed' => 'Judul (opsional)', 'profile' => 'Judul', 'divider' => 'Label (opsional)'];
?>
<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="card mx-auto max-w-xl space-y-4 p-5">
    <?= field_error('quota') ?><?= field_error('type') ?>

    <div>
        <label class="label" for="title"><?= e($titleLabels[$type] ?? 'Judul tombol') ?></label>
        <input class="input" id="title" name="title" maxlength="190" value="<?= e($value('title')) ?>"<?= in_array($type, ['link', 'product', 'announcement'], true) ? ' required' : '' ?>>
        <?= field_error('title') ?>
    </div>

    <?php if (in_array($type, ['link', 'product'], true)): ?>
        <div>
            <label class="label" for="url">URL tujuan</label>
            <input class="input" id="url" name="url" inputmode="url" maxlength="2048" placeholder="https://" value="<?= e($value('url')) ?>">
            <?= field_error('url') ?>
        </div>
        <?php if ($links !== []): ?>
            <div>
                <label class="label" for="link_id">Atau pakai shortlink Anda <span class="font-normal text-slate-500">(klik tercatat di statistik shortlink)</span></label>
                <select class="input" id="link_id" name="link_id">
                    <option value="0">— tidak —</option>
                    <?php foreach ($links as $link): ?>
                        <option value="<?= (int) $link['id'] ?>"<?= selected($link['id'], $value('link_id', 0)) ?>>/<?= e($link['slug']) ?> — <?= e(str_limit($link['title'] ?: $link['destination_url'], 50)) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('link_id') ?>
                <p class="hint">Jika dipilih, tombol mengikuti pengaturan shortlink (password, jadwal, UTM) dan URL di atas diabaikan.</p>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($type === 'product'): ?>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="label" for="price">Harga (Rp)</label>
                <input class="input" id="price" name="price" inputmode="decimal" placeholder="150.000" value="<?= e(old('price', ($block['price'] ?? null) !== null ? format_number($block['price']) : '')) ?>">
                <?= field_error('price') ?>
            </div>
            <div>
                <label class="label" for="marketplace">Marketplace</label>
                <select class="input" id="marketplace" name="marketplace">
                    <option value="">Otomatis dari URL</option>
                    <?php foreach (\Bioz\Models\Link::MARKETPLACES as $key => $label): ?>
                        <option value="<?= $key ?>"<?= selected($key, $value('marketplace')) ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('marketplace') ?>
            </div>
        </div>
        <div>
            <label class="label" for="cta_label">Teks tombol <span class="font-normal text-slate-500">(opsional)</span></label>
            <input class="input" id="cta_label" name="cta_label" maxlength="40" placeholder="Beli sekarang" value="<?= e($value('cta_label')) ?>">
        </div>
    <?php endif; ?>

    <?php if ($type === 'announcement'): ?>
        <div>
            <label class="label" for="url">Tautan <span class="font-normal text-slate-500">(opsional)</span></label>
            <input class="input" id="url" name="url" inputmode="url" maxlength="2048" value="<?= e($value('url')) ?>">
            <?= field_error('url') ?>
        </div>
    <?php endif; ?>

    <?php if (in_array($type, ['profile', 'announcement'], true)): ?>
        <div>
            <label class="label" for="text">Teks</label>
            <textarea class="input" id="text" name="text" rows="4" maxlength="1000"><?= e(old('text', $data['text'] ?? '')) ?></textarea>
            <?= field_error('text') ?>
        </div>
    <?php endif; ?>

    <?php if (in_array($type, ['link', 'product'], true)): ?>
        <div>
            <label class="label" for="image"><?= $type === 'product' ? 'Foto produk' : 'Gambar kecil (opsional)' ?></label>
            <?php if (!empty($block['image_path'])): ?>
                <img class="mb-2 h-20 w-20 rounded-lg object-cover" src="/media/<?= e($block['image_path']) ?>" alt="Gambar saat ini">
                <label class="mb-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_image" value="1"> Hapus gambar</label>
            <?php endif; ?>
            <input class="input" type="file" id="image" name="image" accept="image/jpeg,image/png,image/gif,image/webp">
            <?= field_error('image') ?>
            <p class="hint">Gambar dikompres otomatis.</p>
        </div>
    <?php endif; ?>

    <?php if ($type === 'social'): ?>
        <?php
        $items = old('items', $data['items'] ?? []);
        $items = array_values(is_array($items) ? $items : []);
        $rows = max(4, min(\Bioz\Services\BioService::MAX_SOCIALS, count($items) + 2));
        ?>
        <fieldset class="space-y-2">
            <legend class="label">Akun media sosial</legend>
            <p class="hint">Isi username (mis. @tokosaya), nomor WhatsApp (08…), email, atau URL lengkap. Baris kosong diabaikan.</p>
            <?php for ($i = 0; $i < $rows; $i++): ?>
                <div class="grid grid-cols-[9rem_1fr] gap-2">
                    <select class="input" name="items[<?= $i ?>][platform]" aria-label="Platform <?= $i + 1 ?>">
                        <?php $defaults = ['instagram', 'tiktok', 'whatsapp', 'youtube']; ?>
                        <?php foreach (\Bioz\Core\SocialIcons::platforms() as $platform => $label): ?>
                            <option value="<?= $platform ?>"<?= selected($platform, $items[$i]['platform'] ?? ($defaults[$i] ?? 'website')) ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input class="input" name="items[<?= $i ?>][url]" maxlength="2048" aria-label="Akun <?= $i + 1 ?>" value="<?= e($items[$i]['url'] ?? '') ?>">
                </div>
            <?php endfor; ?>
            <?= field_error('items') ?>
        </fieldset>
    <?php endif; ?>

    <?php if ($type === 'embed'): ?>
        <div>
            <label class="label" for="url">Tautan YouTube, Vimeo, atau Spotify</label>
            <input class="input" id="url" name="url" inputmode="url" required maxlength="2048" placeholder="https://youtu.be/…" value="<?= e($value('url')) ?>">
            <?= field_error('url') ?>
        </div>
    <?php endif; ?>

    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1"<?= checked($active) ?>> Tampilkan di halaman</label>

    <div class="flex justify-end gap-2">
        <?= csrf_field() ?>
        <?php if ($block === null): ?><input type="hidden" name="type" value="<?= e($type) ?>"><?php endif; ?>
        <a class="btn-ghost" href="<?= $base ?>#blocks">Batal</a>
        <button class="btn-primary"><?= $block === null ? 'Tambah' : 'Simpan' ?></button>
    </div>
</form>
<?php if ($block !== null): ?>
    <form method="post" action="<?= e($action) ?>/delete" class="mx-auto mt-4 max-w-xl text-right" data-confirm="Hapus blok?">
        <?= csrf_field() ?>
        <button class="btn-danger">Hapus blok</button>
    </form>
<?php endif; ?>
