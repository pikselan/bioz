<div style="font-family:Arial,Helvetica,sans-serif;font-size:15px;color:#1e293b;max-width:520px">
    <p>Halo <?= e($name) ?>,</p>
    <?php foreach ($lines as $line): ?>
        <p><?= e($line) ?></p>
    <?php endforeach; ?>
    <?php if (!empty($link)): ?>
        <p><a href="<?= e($link) ?>" style="display:inline-block;background:#7c3aed;color:#ffffff;padding:12px 20px;border-radius:8px;text-decoration:none"><?= e($button) ?></a></p>
        <p style="word-break:break-all;color:#64748b"><?= e($link) ?></p>
    <?php endif; ?>
</div>
