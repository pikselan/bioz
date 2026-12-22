<?php
/** @var array $invoice, $plan; string $instructions */
$open = in_array($invoice['status'], ['pending', 'awaiting_confirmation'], true);
?>
<div class="mx-auto max-w-xl space-y-4">
    <section class="card p-5">
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="font-bold"><?= e($invoice['number']) ?></h2>
            <?= $view->partial('partials/invoice-status', ['status' => $invoice['status']]) ?>
        </div>
        <dl class="mt-4 space-y-2 text-sm">
            <div class="flex justify-between gap-3"><dt class="text-slate-500">Paket</dt><dd><?= e($plan['name']) ?> (<?= e(\Bioz\Services\BillingService::CYCLES[$invoice['billing_cycle']]) ?>)</dd></div>
            <div class="flex justify-between gap-3"><dt class="text-slate-500">Jumlah</dt><dd class="text-lg font-black"><?= e(format_idr($invoice['amount'])) ?></dd></div>
            <?php if ($invoice['payment_method']): ?>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Metode</dt><dd><?= e($invoice['payment_method']) ?></dd></div>
            <?php endif; ?>
            <?php if ($invoice['status'] === 'paid'): ?>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Dibayar</dt><dd><?= e(format_datetime($invoice['paid_at'])) ?></dd></div>
            <?php elseif ($open): ?>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Bayar sebelum</dt><dd><?= e(format_datetime($invoice['due_at'])) ?> WIB</dd></div>
            <?php endif; ?>
        </dl>
    </section>

    <?php if ($invoice['status'] === 'pending' && $invoice['gateway'] === 'manual'): ?>
        <section class="card p-5">
            <h3 class="font-bold">Cara membayar</h3>
            <p class="mt-2 text-sm">Transfer tepat <strong><?= e(format_idr($invoice['amount'])) ?></strong> dan cantumkan <strong><?= e($invoice['number']) ?></strong> pada berita transfer.</p>
            <p class="mt-3 whitespace-pre-line rounded-lg bg-slate-100 p-3 text-sm dark:bg-slate-800"><?= e($instructions !== '' ? $instructions : 'Rekening tujuan belum diatur. Hubungi pengelola.') ?></p>
            <form method="post" action="/dashboard/billing/invoices/<?= (int) $invoice['id'] ?>/confirm" class="mt-4 space-y-2">
                <?= csrf_field() ?>
                <label class="label" for="note">Sudah transfer? Tulis nama pengirim dan bank/e-wallet</label>
                <input class="input" id="note" name="note" maxlength="500" required value="<?= e(old('note')) ?>" placeholder="Ani Rahma, BCA">
                <?= field_error('note') ?><?= field_error('invoice') ?>
                <button class="btn-primary w-full">Saya sudah transfer</button>
            </form>
        </section>
    <?php elseif ($invoice['status'] === 'pending' && $invoice['payment_url']): ?>
        <section class="card p-5 text-center">
            <a class="btn-primary w-full" href="<?= e($invoice['payment_url']) ?>" rel="noopener">Bayar sekarang</a>
            <p class="mt-2 text-xs text-slate-500">Status diperbarui otomatis setelah pembayaran. Muat ulang halaman ini beberapa saat kemudian.</p>
        </section>
    <?php elseif ($invoice['status'] === 'awaiting_confirmation'): ?>
        <div class="alert alert-warning"><span>Menunggu admin memeriksa transfer Anda. Catatan: <?= e($invoice['customer_note']) ?></span></div>
    <?php endif; ?>

    <div class="flex flex-wrap justify-between gap-2">
        <a class="btn-ghost" href="/dashboard/billing">&larr; Paket &amp; Tagihan</a>
        <?php if ($open): ?>
            <form method="post" action="/dashboard/billing/invoices/<?= (int) $invoice['id'] ?>/cancel" data-confirm="Batalkan invoice ini?">
                <?= csrf_field() ?>
                <button class="btn-ghost text-rose-600">Batalkan invoice</button>
            </form>
        <?php endif; ?>
    </div>
</div>
