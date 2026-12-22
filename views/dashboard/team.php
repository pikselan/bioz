<?php /** @var array $members, $plan */ $me = (int) $app->auth()->id(); ?>
<?= field_error('quota') ?><?= field_error('team') ?>
<p class="text-sm text-slate-500"><?= count($members) ?> / <?= (int) $plan['max_team_members'] ?> anggota</p>
<div class="card mt-2 divide-y divide-slate-200 dark:divide-slate-800">
    <?php foreach ($members as $member): ?>
        <div class="flex flex-wrap items-center gap-3 p-4">
            <div class="min-w-0 flex-1">
                <p class="truncate font-semibold"><?= e($member['name']) ?><?= (int) $member['user_id'] === $me ? ' (Anda)' : '' ?></p>
                <p class="truncate text-sm text-slate-500"><?= e($member['email']) ?></p>
            </div>
            <?php if ($member['role'] === 'owner'): ?>
                <span class="badge badge-brand">Pemilik</span>
            <?php else: ?>
                <form method="post" action="/dashboard/team/<?= (int) $member['member_id'] ?>" class="flex items-center gap-1">
                    <?= csrf_field() ?>
                    <select class="input w-auto py-1 text-sm" name="role" aria-label="Peran <?= e($member['name']) ?>" data-autosubmit>
                        <?php foreach (\Bioz\Controllers\TeamController::ROLES as $value => $label): ?>
                            <option value="<?= $value ?>"<?= selected($value, $member['role']) ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button class="btn-secondary py-1 text-xs">Simpan</button></noscript>
                </form>
                <form method="post" action="/dashboard/team/<?= (int) $member['member_id'] ?>/delete" data-confirm="Keluarkan <?= e($member['name']) ?>?">
                    <?= csrf_field() ?>
                    <button class="btn-danger py-1 text-xs">Keluarkan</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
<?= field_error('role') ?>

<?php if ((int) $plan['max_team_members'] > 1): ?>
    <form method="post" action="/dashboard/team" class="card mt-4 flex flex-wrap items-end gap-2 p-4">
        <?= csrf_field() ?>
        <div class="min-w-0 flex-1">
            <label class="label" for="email">Email akun Bioz anggota</label>
            <input class="input" type="email" id="email" name="email" required value="<?= e(old('email')) ?>">
        </div>
        <div>
            <label class="label" for="role">Peran</label>
            <select class="input" id="role" name="role">
                <option value="editor">Editor</option>
                <option value="admin">Admin</option>
                <option value="viewer">Viewer</option>
            </select>
        </div>
        <button class="btn-primary">Tambah</button>
        <div class="w-full"><?= field_error('email') ?></div>
    </form>
    <p class="mt-2 text-xs text-slate-500">Admin: konten, tagihan, dan tim. Editor: shortlink dan halaman bio. Viewer: hanya melihat.</p>
<?php else: ?>
    <div class="card mt-4 p-5 text-sm">Paket <?= e($plan['name']) ?> hanya untuk satu pengguna. <a class="link" href="/dashboard/billing">Upgrade untuk mengundang tim</a></div>
<?php endif; ?>
