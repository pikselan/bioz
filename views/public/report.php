<?php /** @var string $url */ ?>
<?= $view->partial('partials/flash') ?>
<div class="card p-6">
    <h1 class="text-xl font-bold">Laporkan tautan atau halaman</h1>
    <p class="mt-1 text-sm text-slate-500">Laporkan penipuan, phishing, atau pelanggaran lain pada tautan Bioz.</p>
    <form method="post" action="/report" class="mt-4 space-y-4">
        <?= csrf_field() ?>
        <div class="hidden" aria-hidden="true">
            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>
        <div>
            <label class="label" for="url">Alamat yang dilaporkan</label>
            <input class="input" id="url" name="url" required maxlength="500" value="<?= e(old('url', $url)) ?>" placeholder="https://bioz.my.id/contoh">
            <?= field_error('url') ?>
        </div>
        <div>
            <label class="label" for="reason">Alasan</label>
            <select class="input" id="reason" name="reason" required>
                <option value="">Pilih alasan…</option>
                <?php foreach (\Bioz\Controllers\ReportController::REASONS as $value => $label): ?>
                    <option value="<?= $value ?>"<?= selected($value, old('reason')) ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error('reason') ?>
        </div>
        <div>
            <label class="label" for="details">Detail (opsional)</label>
            <textarea class="input" id="details" name="details" rows="4" maxlength="2000"><?= e(old('details')) ?></textarea>
            <?= field_error('details') ?>
        </div>
        <div>
            <label class="label" for="email">Email Anda (opsional)</label>
            <input class="input" type="email" id="email" name="email" maxlength="190" value="<?= e(old('email')) ?>">
            <?= field_error('email') ?>
        </div>
        <button class="btn-primary w-full">Kirim laporan</button>
    </form>
</div>
