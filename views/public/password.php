<div class="card p-6">
    <h1 class="text-xl font-bold">Tautan ini berpassword</h1>
    <p class="mt-1 text-sm text-slate-500">Masukkan password dari pemilik tautan untuk melanjutkan.</p>
    <form method="post" action="<?= e($action) ?>" class="mt-4 space-y-4">
        <div>
            <label class="label" for="password">Password</label>
            <input class="input" type="password" id="password" name="password" required autofocus autocomplete="off">
            <?php if ($error !== ''): ?><p class="field-error" role="alert"><?= e($error) ?></p><?php endif; ?>
        </div>
        <button class="btn-primary w-full">Buka tautan</button>
    </form>
</div>
