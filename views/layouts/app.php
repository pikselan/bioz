<?php
/** Dashboard and admin shell. $section highlights the active menu item. */
$user = $app->auth()->user();
$workspace = $app->auth()->workspace();
$section = $section ?? '';
$icons = [
    'home' => '<path stroke-linecap="round" stroke-linejoin="round" d="m3 11 9-8 9 8v9a2 2 0 0 1-2 2h-4v-7H9v7H5a2 2 0 0 1-2-2z"/>',
    'link' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
    'bio' => '<rect x="5" y="2" width="14" height="20" rx="3"/><path stroke-linecap="round" d="M9 7h6M8.5 12h7M8.5 16h7"/>',
    'chart' => '<path stroke-linecap="round" d="M4 20V10m6 10V4m6 16v-7m6 7H2"/>',
    'card' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
    'team' => '<circle cx="9" cy="8" r="3"/><path stroke-linecap="round" d="M3 20a6 6 0 0 1 12 0M16 5.5a3 3 0 0 1 0 5.6M18 14.5a5 5 0 0 1 3 4.5"/>',
    'gear' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.6 1.6 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.6 1.6 0 0 0-2.8 1.1V21a2 2 0 1 1-4 0v-.2a1.6 1.6 0 0 0-2.8-1.1l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.6 1.6 0 0 0 3.2 14H3a2 2 0 1 1 0-4h.2a1.6 1.6 0 0 0 1.1-2.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1A1.6 1.6 0 0 0 10 3.2V3a2 2 0 1 1 4 0v.2a1.6 1.6 0 0 0 2.8 1.1l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.6 1.6 0 0 0 1.1 2.8H21a2 2 0 1 1 0 4h-.2a1.6 1.6 0 0 0-1.4 1Z"/>',
    'key' => '<circle cx="7.5" cy="15.5" r="4.5"/><path stroke-linecap="round" d="m11 12 9-9m-4 4 3 3"/>',
    'hook' => '<path stroke-linecap="round" d="M13 3 4 14h7l-1 7 9-11h-7z"/>',
    'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
    'shield' => '<path stroke-linejoin="round" d="M12 3 4 6v6c0 4.5 3.4 8 8 9 4.6-1 8-4.5 8-9V6z"/>',
    'flag' => '<path stroke-linecap="round" d="M5 21V4h12l-2 4 2 4H5"/>',
    'users' => '<circle cx="12" cy="8" r="4"/><path stroke-linecap="round" d="M4 21a8 8 0 0 1 16 0"/>',
    'list' => '<path stroke-linecap="round" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
];
$menu = [
    'dashboard' => ['/dashboard', 'Dashboard', 'home'],
    'links' => ['/dashboard/links', 'Shortlink', 'link'],
    'bio' => ['/dashboard/bio', 'Halaman Bio', 'bio'],
    'analytics' => ['/dashboard/analytics', 'Analitik', 'chart'],
];
if ($workspace !== null && in_array($workspace['role'], \Bioz\Controllers\Controller::MANAGERS, true)) {
    $menu['team'] = ['/dashboard/team', 'Tim', 'team'];
    $menu['domains'] = ['/dashboard/domains', 'Domain', 'globe'];
    $menu['api'] = ['/dashboard/api', 'API & Webhook', 'key'];
    $menu['billing'] = ['/dashboard/billing', 'Paket & Tagihan', 'card'];
}
$menu['settings'] = ['/dashboard/settings', 'Akun', 'gear'];
if ($app->auth()->isSuperAdmin()) {
    $menu['admin'] = ['/admin', 'Admin', 'shield'];
}
?><!doctype html>
<html lang="id" class="h-full">
<head>
    <?= $view->partial('partials/head', ['title' => $title ?? null]) ?>
</head>
<body class="h-full bg-slate-50 text-slate-800 antialiased dark:bg-slate-950 dark:text-slate-200">
<div class="flex min-h-full">
    <div class="fixed inset-0 z-30 hidden bg-slate-900/50 lg:hidden" data-sidebar-backdrop></div>
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-slate-200 bg-white transition-transform lg:static lg:translate-x-0 dark:border-slate-800 dark:bg-slate-900">
        <div class="flex h-16 items-center px-4">
            <?= $view->partial('partials/logo', ['href' => '/dashboard']) ?>
        </div>
        <?php if ($user !== null): ?>
            <?php $workspaces = $app->get(\Bioz\Models\Workspace::class)->listForMember((int) $user['id']); ?>
            <?php if (count($workspaces) > 1): ?>
                <form method="post" action="/dashboard/workspace/switch" class="px-3 pb-2">
                    <?= csrf_field() ?>
                    <label class="sr-only" for="workspace-switch">Workspace</label>
                    <select id="workspace-switch" name="workspace_id" class="input py-1.5 text-sm" data-autosubmit>
                        <?php foreach ($workspaces as $item): ?>
                            <option value="<?= (int) $item['id'] ?>"<?= selected($item['id'], $workspace['id'] ?? 0) ?>><?= e($item['name']) ?> (<?= e($item['role']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button class="btn-secondary mt-1 w-full">Ganti</button></noscript>
                </form>
            <?php endif; ?>
        <?php endif; ?>
        <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 py-2">
            <?php foreach ($menu as $key => $item): ?>
                <a href="<?= e($item[0]) ?>" class="nav-item <?= $section === $key ? 'nav-item-active' : '' ?>"<?= $section === $key ? ' aria-current="page"' : '' ?>>
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><?= $icons[$item[2]] ?></svg>
                    <span><?= e($item[1]) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="space-y-1 border-t border-slate-200 p-3 dark:border-slate-800">
            <div class="flex items-center gap-2 px-2 pt-1">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold"><?= e($user['name'] ?? '') ?></p>
                    <p class="truncate text-xs text-slate-500"><?= e($user['email'] ?? '') ?></p>
                </div>
                <form method="post" action="/logout">
                    <?= csrf_field() ?>
                    <button class="btn-icon" aria-label="Keluar" title="Keluar">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h3M16 17l5-5-5-5m5 5H9"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur dark:border-slate-800 dark:bg-slate-900/90">
            <button type="button" class="btn-icon lg:hidden" data-sidebar-toggle aria-label="Buka menu" aria-controls="sidebar">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <h1 class="truncate text-lg font-bold"><?= e($title ?? 'Dashboard') ?></h1>
            <div class="ml-auto flex items-center gap-2">
                <?= $view->partial('partials/theme-toggle') ?>
            </div>
        </header>
        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6">
            <?= $view->partial('partials/flash') ?>
            <?php if ($user !== null && !$app->auth()->isVerified()): ?>
                <div class="alert alert-warning">
                    <span>Verifikasi email <strong><?= e($user['email']) ?></strong> untuk membuat link dan menerbitkan halaman bio.</span>
                    <form method="post" action="/email/resend" class="ml-auto">
                        <?= csrf_field() ?>
                        <button class="btn-secondary py-1 text-xs">Kirim ulang</button>
                    </form>
                </div>
            <?php endif; ?>
            <?= $content ?>
        </main>
    </div>
</div>
<?= $view->partial('partials/share-dialog') ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?php foreach ($scripts ?? [] as $script): ?>
    <script src="<?= e(asset('js/' . $script)) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
