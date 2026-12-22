<form method="post" action="/dashboard/bio" enctype="multipart/form-data" class="card mx-auto max-w-xl space-y-4 p-5">
    <?= field_error('quota') ?>
    <div>
        <label class="label" for="slug">Alamat halaman</label>
        <div class="flex items-center gap-2">
            <span class="shrink-0 text-sm text-slate-500"><?= e(preg_replace('#^https?://#', '', absolute_url('/'))) ?></span>
            <input class="input" id="slug" name="slug" required maxlength="64" pattern="[A-Za-z0-9][A-Za-z0-9_\-]{2,63}" placeholder="namatoko" value="<?= e(old('slug')) ?>">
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
        <button class="btn-primary">Buat halaman</button>
    </div>
</form>
