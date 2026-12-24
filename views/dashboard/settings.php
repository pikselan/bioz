<div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
    <section class="card p-6">
        <h2 class="font-bold">Profil</h2>
        <form method="post" action="/dashboard/settings/profile" class="mt-4 space-y-4">
            <?= csrf_field() ?>
            <div>
                <label class="label" for="name">Nama</label>
                <input class="input" id="name" name="name" maxlength="100" required value="<?= e(old('name', $account['name'])) ?>">
                <?= field_error('name') ?>
            </div>
            <div>
                <label class="label" for="email">Email</label>
                <input class="input" id="email" name="email" type="email" maxlength="190" required value="<?= e(old('email', $account['email'])) ?>">
                <?= field_error('email') ?>
                <p class="hint">
                    <?= $account['email_verified_at'] !== null ? 'Terverifikasi.' : 'Belum diverifikasi.' ?>
                    Mengganti email butuh password saat ini.
                </p>
            </div>
            <div>
                <label class="label" for="profile_current_password">Password saat ini</label>
                <input class="input" id="profile_current_password" name="current_password" type="password" autocomplete="current-password">
                <?= field_error('current_password') ?>
            </div>
            <button class="btn-primary">Simpan profil</button>
        </form>
    </section>

    <section class="card p-6">
        <h2 class="font-bold">Ganti password</h2>
        <form method="post" action="/dashboard/settings/password" class="mt-4 space-y-4">
            <?= csrf_field() ?>
            <div>
                <label class="label" for="current_password">Password saat ini</label>
                <input class="input" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
            </div>
            <div>
                <label class="label" for="password">Password baru</label>
                <input class="input" id="password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                <?= field_error('password') ?>
            </div>
            <div>
                <label class="label" for="password_confirmation">Ulangi password baru</label>
                <input class="input" id="password_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
            </div>
            <button class="btn-primary">Ganti password</button>
        </form>
    </section>

    <section class="card p-6 lg:col-span-2">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="font-bold">Perangkat yang masuk</h2>
            <form method="post" action="/dashboard/settings/sessions/revoke-others" class="ml-auto" data-confirm="Keluarkan semua perangkat lain?">
                <?= csrf_field() ?>
                <button class="btn-secondary">Keluarkan perangkat lain</button>
            </form>
        </div>
        <ul class="mt-4 divide-y divide-slate-200 dark:divide-slate-800">
            <?php foreach ($sessions as $session): ?>
                <li class="flex items-center gap-3 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium"><?= e($session['user_agent'] !== '' ? $session['user_agent'] : 'Perangkat tidak dikenal') ?></p>
                        <p class="text-xs text-slate-500"><?= e($session['ip_address']) ?> · aktif <?= e(format_datetime($session['last_seen_at'])) ?> · masuk <?= e(format_datetime($session['created_at'])) ?></p>
                    </div>
                    <?php if ((int) $session['id'] === $currentSessionId): ?>
                        <span class="badge badge-success">Perangkat ini</span>
                    <?php else: ?>
                        <form method="post" action="/dashboard/settings/sessions/<?= (int) $session['id'] ?>/revoke">
                            <?= csrf_field() ?>
                            <button class="btn-danger py-1 text-xs">Cabut</button>
                        </form>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
<?php if ($app->auth()->workspace()['role'] !== 'owner'): ?>
    <section class="card mt-6 flex flex-wrap items-center gap-3 p-5">
        <p class="text-sm">Anda anggota workspace <strong><?= e($app->auth()->workspace()['name']) ?></strong>.</p>
        <form method="post" action="/dashboard/team/leave" class="ml-auto" data-confirm="Keluar dari workspace ini?">
            <?= csrf_field() ?>
            <button class="btn-danger">Keluar dari workspace</button>
        </form>
    </section>
<?php endif; ?>
