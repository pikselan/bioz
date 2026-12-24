<div class="mx-auto max-w-md px-4 py-10">
    <div class="card p-6 sm:p-8">
        <span class="icon-badge mb-3"><?= icon('lock', 'h-5 w-5') ?></span>
        <h1 class="text-2xl font-bold">Masuk ke Bioz</h1>
        <p class="mt-1 text-sm text-slate-500">Kelola shortlink dan halaman bio Anda.</p>
        <form method="post" action="/login" class="mt-6 space-y-4">
            <?= csrf_field() ?>
            <div>
                <label class="label" for="email">Email</label>
                <input class="input" id="email" name="email" type="email" autocomplete="username" required value="<?= e(old('email')) ?>" autofocus>
                <?= field_error('email') ?>
            </div>
            <div>
                <div class="flex items-center justify-between">
                    <label class="label" for="password">Password</label>
                    <a class="link text-sm" href="/forgot-password">Lupa password?</a>
                </div>
                <input class="input" id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <button class="btn-primary w-full">Masuk</button>
        </form>
        <p class="mt-6 text-center text-sm">Belum punya akun? <a class="link" href="/register">Daftar gratis</a></p>
    </div>
</div>
