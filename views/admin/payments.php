<?= $view->partial('partials/admin-tabs', ['tab' => $tab]) ?>
<form method="get" action="/admin/payments" class="flex flex-wrap gap-2">
    <select class="input w-auto" name="status" aria-label="Status">
        <option value="">Semua status</option>
        <?php foreach (\Bioz\Models\Invoice::STATUSES as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= selected($value, $filters['status']) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <input class="input w-auto flex-1" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Nomor, workspace, atau email" aria-label="Cari invoice">
    <button class="btn-secondary">Terapkan</button>
</form>
<div class="card mt-3 divide-y divide-slate-200 dark:divide-slate-800">
    <?php if ($invoices === []): ?><p class="p-6 text-center text-sm text-slate-500">Tidak ada invoice.</p><?php endif; ?>
    <?php foreach ($invoices as $invoice): ?>
        <div class="flex flex-col gap-2 p-4 md:flex-row md:items-center">
            <div class="min-w-0 flex-1 text-sm">
                <p class="flex flex-wrap items-center gap-2"><strong><?= e($invoice['number']) ?></strong> <?= $view->partial('partials/invoice-status', ['status' => $invoice['status']]) ?></p>
                <p class="truncate"><?= e($invoice['owner_email']) ?> · <?= e($invoice['plan_name']) ?> · <?= e(format_idr($invoice['amount'])) ?> · <?= e($invoice['gateway']) ?></p>
                <p class="text-xs text-slate-500">Dibuat <?= e(format_datetime($invoice['created_at'])) ?><?= $invoice['paid_at'] ? ' · lunas ' . e(format_datetime($invoice['paid_at'])) : '' ?></p>
                <?php if ($invoice['customer_note']): ?><p class="mt-1 text-xs">Catatan: <?= e($invoice['customer_note']) ?></p><?php endif; ?>
            </div>
            <?php if (!in_array($invoice['status'], ['paid', 'refunded'], true)): ?>
                <div class="flex gap-2">
                    <form method="post" action="/admin/payments/<?= (int) $invoice['id'] ?>" data-confirm="Tandai lunas dan aktifkan paket?">
                        <?= csrf_field() ?><input type="hidden" name="action" value="paid">
                        <button class="btn-primary py-1 text-xs">Tandai lunas</button>
                    </form>
                    <?php if (in_array($invoice['status'], ['pending', 'awaiting_confirmation'], true)): ?>
                        <form method="post" action="/admin/payments/<?= (int) $invoice['id'] ?>" data-confirm="Batalkan invoice ini?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="cancel">
                            <button class="btn-danger py-1 text-xs">Batalkan</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
<?= $view->partial('partials/pagination', ['page' => $page, 'pages' => $pages, 'query' => $filters, 'path' => '/admin/payments']) ?>
