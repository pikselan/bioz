<?= $view->partial('partials/admin-tabs', ['tab' => $tab]) ?>
<form method="post" action="/admin/settings" class="card max-w-2xl space-y-3 p-5">
    <?= csrf_field() ?>
    <h2 class="font-bold">Pembayaran</h2>
    <p class="text-sm text-slate-500">Gateway aktif: <strong><?= e($gateway) ?></strong> (<?= $configured ? 'siap menerima pembayaran' : 'belum lengkap, pembayaran ditutup' ?>). Ganti gateway dan kunci API di file <code>.env</code>.</p>
    <label class="label" for="manual_instructions">Instruksi transfer manual (bank, nomor rekening, atas nama)</label>
    <textarea class="input" id="manual_instructions" name="manual_instructions" rows="5" maxlength="1000"><?= e($instructions) ?></textarea>
    <p class="hint">Ditampilkan di invoice saat gateway = manual. Kosong = pembayaran manual ditutup.</p>
    <div class="flex justify-end"><button class="btn-primary">Simpan</button></div>
</form>
