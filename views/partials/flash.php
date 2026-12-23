<?php
$session = $app->session();
$messages = [
    'success' => $session->getFlash('success'),
    'error' => $session->getFlash('error'),
    'warning' => $session->getFlash('warning'),
];
$devLink = $session->getFlash('dev_link');
?>
<?php foreach ($messages as $type => $message): ?>
    <?php if (is_string($message) && $message !== ''): ?>
        <div class="alert alert-<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
            <span><?= e($message) ?></span>
            <button type="button" class="ml-auto opacity-60 hover:opacity-100" data-dismiss aria-label="Tutup"><?= icon('x', 'h-4 w-4') ?></button>
        </div>
    <?php endif; ?>
<?php endforeach; ?>
<?php if (is_array($devLink)): ?>
    <div class="alert alert-warning">
        <span><?= e($devLink['label']) ?><a class="link break-all" href="<?= e($devLink['url']) ?>"><?= e($devLink['url']) ?></a></span>
    </div>
<?php endif; ?>
