<?= $view->partial('partials/admin-tabs', ['tab' => $tab]) ?>
<form method="post" action="/admin/blocked-domains" class="card flex flex-wrap gap-2 p-4">
    <?= csrf_field() ?>
    <input class="input w-auto flex-1" name="domain" required placeholder="domain atau URL" aria-label="Domain" value="<?= e(old('domain')) ?>">
    <input class="input w-auto flex-1" name="reason" maxlength="255" placeholder="Alasan" aria-label="Alasan">
    <button class="btn-danger">Blokir</button>
    <?= field_error('domain') ?>
</form>
<p class="mt-2 text-xs text-slate-500">Subdomain ikut diblokir. Shortlink dan tombol bio menuju domain ini berhenti mengalihkan.</p>
<div class="card mt-3 divide-y divide-slate-200 dark:divide-slate-800">
    <?php if ($domains === []): ?><p class="p-6 text-center text-sm text-slate-500">Belum ada domain diblokir.</p><?php endif; ?>
    <?php foreach ($domains as $domain): ?>
        <div class="flex items-center gap-3 p-4 text-sm">
            <div class="min-w-0 flex-1"><p class="truncate font-semibold"><?= e($domain['domain']) ?></p><p class="text-xs text-slate-500"><?= e($domain['reason']) ?> · <?= e(format_datetime($domain['created_at'])) ?></p></div>
            <form method="post" action="/admin/blocked-domains/<?= (int) $domain['id'] ?>/delete" data-confirm="Buka blokir <?= e($domain['domain']) ?>?">
                <?= csrf_field() ?>
                <button class="btn-secondary py-1 text-xs">Buka blokir</button>
            </form>
        </div>
    <?php endforeach; ?>
</div>
