<?php
/** @var array $plan, $usage, $offers, $methods, $invoices; ?array $period; bool $open, $trialAvailable */
$meters = [
    'Shortlink' => [$usage['links'], $plan['max_links']],
    'Halaman bio' => [$usage['bio_pages'], $plan['max_bio_pages']],
    'Anggota tim' => [$usage['members'], $plan['max_team_members']],
    'API key' => [$usage['api_keys'], $plan['max_api_keys']],
    'Domain kustom' => [$usage['custom_domains'], $plan['max_custom_domains']],
];
?>
<section class="card p-5">
    <div class="flex flex-wrap items-center gap-2">
        <h2 class="text-lg font-bold">Paket <?= e($plan['name']) ?></h2>
        <?php if ($period === null): ?>
            <span class="badge badge-neutral">Gratis</span>
        <?php elseif ($period['status'] === 'trial'): ?>
            <span class="badge badge-brand">Masa coba sampai <?= e(format_datetime($period['ends_at'], 'd M Y')) ?></span>
        <?php elseif ($period['ends_at'] === null): ?>
            <span class="badge badge-success">Aktif</span>
        <?php elseif ($period['ends_at'] > now_utc()): ?>
            <span class="badge badge-success">Aktif sampai <?= e(format_datetime($period['ends_at'], 'd M Y')) ?></span>
        <?php else: ?>
            <span class="badge badge-warning">Masa tenggang: berakhir <?= e(format_datetime($period['ends_at'], 'd M Y')) ?></span>
        <?php endif; ?>
    </div>
    <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-5">
        <?php foreach ($meters as $label => $meter): ?>
            <div class="rounded-lg border border-slate-200 p-3 dark:border-slate-800">
                <dt class="text-xs text-slate-500"><?= e($label) ?></dt>
                <dd class="mt-1 font-bold"><?= e(format_number($meter[0])) ?> <span class="font-normal text-slate-500">/ <?= e(format_limit($meter[1])) ?></span></dd>
                <?php if ($meter[1] !== null && (int) $meter[1] > 0): ?>
                    <progress class="meter mt-2" max="<?= (int) $meter[1] ?>" value="<?= min((int) $meter[0], (int) $meter[1]) ?>"></progress>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </dl>
</section>

<?php if (!$open): ?>
    <div class="alert alert-warning mt-4"><span>Pembayaran belum diaktifkan oleh pengelola. Hubungi dukungan Bioz untuk upgrade.</span></div>
<?php endif; ?>
<?= field_error('plan') ?><?= field_error('cycle') ?><?= field_error('method') ?>

<div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
    <?php foreach ($offers as $offer): $item = $offer['plan']; $isCurrent = $period !== null && (int) $period['plan']['id'] === (int) $item['id']; ?>
        <section class="card flex flex-col p-5 <?= $isCurrent ? 'ring-2 ring-brand-500' : '' ?>">
            <h3 class="font-bold"><?= e($item['name']) ?></h3>
            <p class="mt-1 text-sm text-slate-500"><?= e($item['description']) ?></p>
            <p class="mt-3"><span class="text-2xl font-black"><?= e(format_idr($item['price_monthly'])) ?></span><span class="text-slate-500">/bulan</span></p>
            <ul class="mt-3 flex-1 space-y-1 text-sm">
                <li class="flex gap-2"><?= icon('check', 'mt-0.5 h-4 w-4 shrink-0 text-brand-600 dark:text-brand-400') ?><span><?= $item['max_links'] === null ? 'Shortlink tanpa batas' : e(format_limit($item['max_links'])) . ' shortlink' ?></span></li>
                <li class="flex gap-2"><?= icon('check', 'mt-0.5 h-4 w-4 shrink-0 text-brand-600 dark:text-brand-400') ?><span><?= $item['max_bio_pages'] === null ? 'Halaman bio tanpa batas' : e(format_limit($item['max_bio_pages'])) . ' halaman bio' ?></span></li>
                <li class="flex gap-2"><?= icon('check', 'mt-0.5 h-4 w-4 shrink-0 text-brand-600 dark:text-brand-400') ?><span>Analitik <?= (int) $item['analytics_days'] ?> hari</span></li>
            </ul>
            <?php if ($offer['blocker'] !== null): ?>
                <p class="mt-4 text-sm text-slate-500"><?= e($offer['blocker']) ?></p>
            <?php else: ?>
                <form method="post" action="/dashboard/billing/checkout" class="mt-4 space-y-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="plan" value="<?= e($item['code']) ?>">
                    <?php if ((int) $item['price_yearly'] > 0): ?>
                        <label class="sr-only" for="cycle-<?= e($item['code']) ?>">Periode</label>
                        <select class="input" id="cycle-<?= e($item['code']) ?>" name="cycle">
                            <option value="monthly">Bulanan — <?= e(format_idr($item['price_monthly'])) ?></option>
                            <option value="yearly">Tahunan — <?= e(format_idr($item['price_yearly'])) ?></option>
                        </select>
                    <?php endif; ?>
                    <?php if ($methods !== []): ?>
                        <label class="sr-only" for="method-<?= e($item['code']) ?>">Metode pembayaran</label>
                        <select class="input" id="method-<?= e($item['code']) ?>" name="method" required>
                            <option value="">Pilih metode pembayaran…</option>
                            <?php foreach ($methods as $code => $label): ?>
                                <option value="<?= e($code) ?>"><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                    <button class="btn-primary w-full"<?= $open ? '' : ' disabled' ?>><?= $isCurrent ? 'Perpanjang 1 periode' : 'Beli ' . e($item['name']) ?></button>
                </form>
                <?php if ($trialAvailable && (int) $item['trial_days'] > 0): ?>
                    <form method="post" action="/dashboard/billing/trial" class="mt-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="plan" value="<?= e($item['code']) ?>">
                        <button class="btn-secondary w-full">Coba gratis <?= (int) $item['trial_days'] ?> hari</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
<p class="mt-3 text-xs text-slate-500">Pembayaran prabayar: tidak ada perpanjangan otomatis. Setelah periode habis ada masa tenggang 7 hari, lalu akun kembali ke paket Free. Data Anda tidak dihapus.</p>

<section class="card mt-6 overflow-x-auto">
    <h2 class="p-5 pb-2 font-bold">Riwayat invoice</h2>
    <?php if ($invoices === []): ?>
        <p class="p-5 pt-0 text-sm text-slate-500">Belum ada invoice.</p>
    <?php else: ?>
        <table class="w-full text-sm">
            <thead class="text-left text-slate-500">
                <tr><th class="px-5 py-2 font-medium">Nomor</th><th class="px-3 py-2 font-medium">Paket</th><th class="px-3 py-2 font-medium">Jumlah</th><th class="px-3 py-2 font-medium">Status</th><th class="px-5 py-2 font-medium">Dibuat</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                <?php foreach ($invoices as $invoice): ?>
                    <tr>
                        <td class="whitespace-nowrap px-5 py-2"><a class="link" href="/dashboard/billing/invoices/<?= (int) $invoice['id'] ?>"><?= e($invoice['number']) ?></a></td>
                        <td class="px-3 py-2"><?= e($invoice['plan_name']) ?></td>
                        <td class="whitespace-nowrap px-3 py-2"><?= e(format_idr($invoice['amount'])) ?></td>
                        <td class="px-3 py-2"><?= $view->partial('partials/invoice-status', ['status' => $invoice['status']]) ?></td>
                        <td class="whitespace-nowrap px-5 py-2 text-slate-500"><?= e(format_datetime($invoice['created_at'], 'd M Y')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
