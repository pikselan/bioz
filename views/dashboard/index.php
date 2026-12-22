<div class="card p-6">
    <h2 class="text-xl font-bold">Halo, <?= e($app->auth()->user()['name']) ?> 👋</h2>
    <p class="mt-1 text-slate-500">Workspace: <?= e($workspace['name']) ?></p>
</div>
