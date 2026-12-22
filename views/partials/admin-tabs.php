<?php
$tabs = [
    'index' => ['/admin', 'Ringkasan'],
    'users' => ['/admin/users', 'Pengguna'],
    'payments' => ['/admin/payments', 'Pembayaran'],
    'plans' => ['/admin/plans', 'Paket'],
    'reports' => ['/admin/reports', 'Laporan'],
    'domains' => ['/admin/blocked-domains', 'Domain diblokir'],
    'settings' => ['/admin/settings', 'Pengaturan'],
    'audit' => ['/admin/audit', 'Log audit'],
];
?>
<nav class="-mx-4 mb-4 flex gap-1 overflow-x-auto px-4 pb-1" aria-label="Menu admin">
    <?php foreach ($tabs as $key => $item): ?>
        <a class="whitespace-nowrap rounded-lg px-3 py-1.5 text-sm font-semibold <?= ($tab ?? '') === $key ? 'bg-brand-600 text-white' : 'text-slate-600 hover:bg-slate-200 dark:text-slate-300 dark:hover:bg-slate-800' ?>" href="<?= $item[0] ?>"<?= ($tab ?? '') === $key ? ' aria-current="page"' : '' ?>><?= e($item[1]) ?></a>
    <?php endforeach; ?>
</nav>
