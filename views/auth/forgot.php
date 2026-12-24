<div class="mx-auto max-w-md px-4 py-10">
    <div class="card p-6 sm:p-8">
        <span class="icon-badge mb-3"><?= icon('mail', 'h-5 w-5') ?></span>
        <h1 class="text-2xl font-bold">Lupa password</h1>
        <p class="mt-1 text-sm text-slate-500">Kami akan mengirim tautan untuk membuat password baru.</p>
        <form method="post" action="/forgot-password" class="mt-6 space-y-4">
            <?= csrf_field() ?>
            <div>
                <label class="label" for="email">Email</label>
                <input class="input" id="email" name="email" type="email" required value="<?= e(old('email')) ?>">
                <?= field_error('email') ?>
            </div>
            <button class="btn-primary w-full">Kirim tautan reset</button>
        </form>
        <p class="mt-6 text-center text-sm"><a class="link" href="/login">Kembali ke halaman masuk</a></p>
    </div>
</div>
