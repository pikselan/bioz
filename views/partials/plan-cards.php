<?php $planIcons = ['free' => 'gift', 'starter' => 'rocket', 'premium' => 'gem']; ?>
<div class="grid grid-cols-1 gap-6 md:grid-cols-3">
    <?php foreach ($plans as $plan): ?>
        <div class="card flex flex-col p-6 <?= $plan['code'] === 'starter' ? 'ring-2 ring-brand-500' : '' ?>">
            <span class="icon-badge-soft mb-3"><?= icon($planIcons[$plan['code']] ?? 'sparkles', 'h-5 w-5') ?></span>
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
                <li class="flex gap-2"><?= icon('check', 'mt-0.5 h-4 w-4 shrink-0 text-brand-600 dark:text-brand-400') ?><span><?= $plan['max_links'] === null ? 'Shortlink tanpa batas' : e(format_limit($plan['max_links'])) . ' shortlink' ?></span></li>
                <li class="flex gap-2"><?= icon('check', 'mt-0.5 h-4 w-4 shrink-0 text-brand-600 dark:text-brand-400') ?><span><?= $plan['max_bio_pages'] === null ? 'Halaman bio tanpa batas' : e(format_limit($plan['max_bio_pages'])) . ' halaman bio' ?></span></li>
                <li class="flex gap-2"><?= icon('check', 'mt-0.5 h-4 w-4 shrink-0 text-brand-600 dark:text-brand-400') ?><span>Analitik <?= (int) $plan['analytics_days'] ?> hari</span></li>
                <?php foreach (\Bioz\Models\Plan::FEATURES as $column => $label): ?>
                    <?php if ($column !== 'feature_link_expiry' && !empty($plan[$column])): ?><li class="flex gap-2"><?= icon('check', 'mt-0.5 h-4 w-4 shrink-0 text-brand-600 dark:text-brand-400') ?><span><?= e($label) ?></span></li><?php endif; ?>
                <?php endforeach; ?>
                <?php if ((int) $plan['max_team_members'] > 1): ?><li class="flex gap-2"><?= icon('check', 'mt-0.5 h-4 w-4 shrink-0 text-brand-600 dark:text-brand-400') ?><span>Tim hingga <?= (int) $plan['max_team_members'] ?> anggota</span></li><?php endif; ?>
                <?php if ($plan['api_access'] !== 'none'): ?><li class="flex gap-2"><?= icon('check', 'mt-0.5 h-4 w-4 shrink-0 text-brand-600 dark:text-brand-400') ?><span>API <?= $plan['api_access'] === 'full' ? 'penuh' : 'baca (read-only)' ?></span></li><?php endif; ?>
            </ul>
            <a href="<?= $app->auth()->check() ? '/dashboard/billing' : '/register' ?>" class="mt-6 <?= $plan['code'] === 'starter' ? 'btn-primary' : 'btn-secondary' ?>">
                <?= (int) $plan['price_monthly'] === 0 ? 'Mulai gratis' : 'Pilih ' . e($plan['name']) ?>
            </a>
        </div>
    <?php endforeach; ?>
</div>
