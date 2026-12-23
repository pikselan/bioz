<div class="mx-auto max-w-md px-4 py-10">
    <div class="card p-6 sm:p-8">
        <span class="icon-badge mb-3"><?= icon('key-round', 'h-5 w-5') ?></span>
        <h1 class="text-2xl font-bold">Password baru</h1>
        <form method="post" action="/reset-password/<?= e($token) ?>" class="mt-6 space-y-4">
            <?= csrf_field() ?>
            <div>
                <label class="label" for="password">Password baru</label>
                <input class="input" id="password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                <?= field_error('password') ?>
            </div>
            <div>
                <label class="label" for="password_confirmation">Ulangi password baru</label>
                <input class="input" id="password_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
            </div>
            <button class="btn-primary w-full">Simpan password</button>
        </form>
    </div>
</div>
