<?php $chosen = old('persona', null) ?? $persona; ?>
<div class="mx-auto max-w-md px-4 py-10">
    <div class="card p-6 sm:p-8">
        <span class="icon-badge mb-3"><?= icon('user-plus', 'h-5 w-5') ?></span>
        <h1 class="text-2xl font-bold">Buat akun Bioz</h1>
        <p class="mt-1 text-sm text-slate-500">Gratis. Tidak perlu kartu kredit.</p>
        <form method="post" action="/register" class="mt-6 space-y-4">
            <?= csrf_field() ?>
            <div class="hidden" aria-hidden="true">
                <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
            </div>
            <div>
                <label class="label" for="name">Nama</label>
                <input class="input" id="name" name="name" maxlength="100" autocomplete="name" required value="<?= e(old('name')) ?>">
                <?= field_error('name') ?>
            </div>
            <div>
                <label class="label" for="email">Email</label>
                <input class="input" id="email" name="email" type="email" maxlength="190" autocomplete="username" required value="<?= e(old('email')) ?>">
                <?= field_error('email') ?>
            </div>
            <div>
                <label class="label" for="password">Password</label>
                <input class="input" id="password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                <p class="hint">Minimal 8 karakter.</p>
                <?= field_error('password') ?>
            </div>
            <div>
                <label class="label" for="password_confirmation">Ulangi password</label>
                <input class="input" id="password_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
            </div>
            <fieldset>
                <legend class="label">Saya akan memakai Bioz sebagai <span class="font-normal text-slate-500">(opsional)</span></legend>
                <div class="grid grid-cols-3 gap-2">
                    <?php foreach ($personas + ['' => ['label' => 'Lainnya', 'icon' => 'sparkles']] as $key => $option): ?>
                        <label class="block">
                            <input type="radio" class="peer sr-only" name="persona" value="<?= e($key) ?>"<?= checked((string) $key === (string) $chosen) ?>>
                            <span class="option-tile gap-1 px-1 py-2"><?= icon($option['icon'], 'h-5 w-5 text-brand-600 dark:text-brand-400') ?><?= e($option['label']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="hint">Hanya untuk menyarankan template; semua fitur tetap sama.</p>
            </fieldset>
            <button class="btn-primary w-full">Daftar</button>
        </form>
        <p class="mt-6 text-center text-sm">Sudah punya akun? <a class="link" href="/login">Masuk</a></p>
    </div>
</div>
