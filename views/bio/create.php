<?php
/**
 * @var array $personas
 * @var string $selected persona key preselected, "" for a blank page
 */
$template = old('template', null) ?? $selected;
$options = ['' => ['label' => 'Halaman kosong', 'icon' => 'circle-plus']] + $personas;
?>
<form method="post" action="/dashboard/bio" enctype="multipart/form-data" class="card mx-auto max-w-2xl space-y-5 p-5">
    <?= field_error('quota') ?>
    <fieldset>
        <legend class="label">Mulai dari template</legend>
        <p class="hint">Template mengatur warna dan menambahkan blok contoh. Blok contoh tersembunyi sampai Anda mengisinya.</p>
        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
            <?php foreach ($options as $key => $option): ?>
                <label class="block">
                    <input type="radio" class="peer sr-only" name="template" value="<?= e($key) ?>"<?= checked((string) $key === (string) $template) ?>>
                    <span class="option-tile">
                        <span class="icon-badge-soft h-10 w-10"><?= icon($option['icon'], 'h-5 w-5') ?></span>
                        <?= e($option['label']) ?>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <div>
        <label class="label" for="slug">Alamat halaman</label>
        <div class="flex items-center gap-2">
            <span class="shrink-0 text-sm text-slate-500"><?= e(preg_replace('#^https?://#', '', absolute_url('/'))) ?></span>
            <input class="input" id="slug" name="slug" required maxlength="64" pattern="[A-Za-z0-9][A-Za-z0-9_\-]{2,63}" placeholder="namakamu" value="<?= e(old('slug')) ?>">
        </div>
        <?= field_error('slug') ?>
    </div>
    <div>
        <label class="label" for="display_name">Nama tampilan</label>
        <input class="input" id="display_name" name="display_name" required maxlength="100" value="<?= e(old('display_name')) ?>">
        <?= field_error('display_name') ?>
    </div>
    <div>
        <label class="label" for="bio">Bio singkat <span class="font-normal text-slate-500">(opsional)</span></label>
        <textarea class="input" id="bio" name="bio" rows="3" maxlength="500"><?= e(old('bio')) ?></textarea>
        <?= field_error('bio') ?>
    </div>
    <div>
        <label class="label" for="avatar">Foto profil <span class="font-normal text-slate-500">(JPG, PNG, GIF, WebP)</span></label>
        <input class="input" type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp">
        <?= field_error('avatar') ?>
    </div>
    <div class="flex justify-end gap-2">
        <?= csrf_field() ?>
        <a class="btn-ghost" href="/dashboard/bio">Batal</a>
        <button class="btn-primary"><?= icon('check', 'h-4 w-4') ?> Buat halaman</button>
    </div>
</form>
