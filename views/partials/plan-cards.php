<div class="grid grid-cols-1 gap-6 md:grid-cols-3">
    <?php foreach ($plans as $plan): ?>
        <div class="card flex flex-col p-6 <?= $plan['code'] === 'starter' ? 'ring-2 ring-brand-500' : '' ?>">
            <h3 class="text-lg font-bold"><?= e($plan['name']) ?></h3>
            <p class="mt-1 text-sm text-slate-500"><?= e($plan['description']) ?></p>
            <p class="mt-4">
                <span class="text-3xl font-black"><?= (int) $plan['price_monthly'] === 0 ? 'Gratis' : e(format_idr($plan['price_monthly'])) ?></span>
                <?php if ((int) $plan['price_monthly'] > 0): ?><span class="text-slate-500">/bulan</span><?php endif; ?>
            </p>
            <?php if ((int) $plan['trial_days'] > 0): ?>
                <p class="text-sm font-medium text-brand-600 dark:text-brand-400">Coba gratis <?= (int) $plan['trial_days'] ?> hari</p>
            <?php endif; ?>
            <?php if ((int) $plan['price_yearly'] > 0): ?>
                <p class="text-sm text-slate-500">atau <?= e(format_idr($plan['price_yearly'])) ?>/tahun</p>
            <?php endif; ?>
            <ul class="mt-4 flex-1 space-y-2 text-sm">
                <li>✓ <?= $plan['max_links'] === null ? 'Shortlink tanpa batas' : e(format_limit($plan['max_links'])) . ' shortlink' ?></li>
                <li>✓ <?= $plan['max_bio_pages'] === null ? 'Halaman bio tanpa batas' : e(format_limit($plan['max_bio_pages'])) . ' halaman bio' ?></li>
                <li>✓ Analitik <?= (int) $plan['analytics_days'] ?> hari</li>
                <?php foreach (\Bioz\Models\Plan::FEATURES as $column => $label): ?>
                    <?php if ($column !== 'feature_link_expiry' && !empty($plan[$column])): ?><li>✓ <?= e($label) ?></li><?php endif; ?>
                <?php endforeach; ?>
                <?php if ((int) $plan['max_team_members'] > 1): ?><li>✓ Tim hingga <?= (int) $plan['max_team_members'] ?> anggota</li><?php endif; ?>
                <?php if ($plan['api_access'] !== 'none'): ?><li>✓ API <?= $plan['api_access'] === 'full' ? 'penuh' : 'baca (read-only)' ?></li><?php endif; ?>
            </ul>
            <a href="<?= $app->auth()->check() ? '/dashboard/billing' : '/register' ?>" class="mt-6 <?= $plan['code'] === 'starter' ? 'btn-primary' : 'btn-secondary' ?>">
                <?= (int) $plan['price_monthly'] === 0 ? 'Mulai gratis' : 'Pilih ' . e($plan['name']) ?>
            </a>
        </div>
    <?php endforeach; ?>
</div>
