<?= $view->partial('partials/admin-tabs', ['tab' => $tab]) ?>
<form method="get" action="/admin/audit" class="flex gap-2">
    <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Aksi, email, atau ID target" aria-label="Cari log">
    <button class="btn-secondary">Cari</button>
</form>
<div class="card mt-3 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="text-left text-slate-500">
            <tr><th class="px-4 py-2 font-medium">Waktu</th><th class="px-2 py-2 font-medium">Pengguna</th><th class="px-2 py-2 font-medium">Aksi</th><th class="px-2 py-2 font-medium">Target</th><th class="px-4 py-2 font-medium">IP</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td class="whitespace-nowrap px-4 py-2"><?= e(format_datetime($row['created_at'])) ?></td>
                    <td class="px-2 py-2"><?= e($row['user_email'] ?? '—') ?></td>
                    <td class="px-2 py-2"><?= e($row['action']) ?></td>
                    <td class="max-w-[16rem] truncate px-2 py-2" title="<?= e($row['meta']) ?>"><?= e($row['target_type'] . ' ' . $row['target_id']) ?></td>
                    <td class="px-4 py-2"><?= e($row['ip_address']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= $view->partial('partials/pagination', ['page' => $page, 'pages' => $pages, 'query' => ['q' => $q], 'path' => '/admin/audit']) ?>
