<?php /* Filled and opened by app.js for [data-share] buttons. */ ?>
<dialog class="share-dialog" data-share-dialog aria-labelledby="share-heading">
    <div class="p-5">
        <div class="flex items-center gap-2">
            <h2 id="share-heading" class="min-w-0 flex-1 truncate text-left font-bold" data-share-heading>Bagikan</h2>
            <form method="dialog"><button class="btn-icon h-8 w-8" aria-label="Tutup"><?= icon('x', 'h-4 w-4') ?></button></form>
        </div>
        <div class="mx-auto mt-3 grid h-56 w-56 place-items-center rounded-xl border border-slate-200 bg-white p-1 text-sm text-slate-500" data-share-qr></div>
        <p class="mt-2 break-all font-mono text-sm" data-share-url></p>
        <div class="mt-4 grid grid-cols-2 gap-2">
            <button type="button" class="btn-primary" data-copy="" data-share-copy><?= icon('copy', 'h-4 w-4') ?> Salin link</button>
            <button type="button" class="btn-secondary" data-share-native hidden><?= icon('send', 'h-4 w-4') ?> Kirim</button>
            <button type="button" class="btn-secondary" data-share-download="svg"><?= icon('download', 'h-4 w-4') ?> QR (SVG)</button>
            <button type="button" class="btn-secondary" data-share-download="png"><?= icon('download', 'h-4 w-4') ?> QR (PNG)</button>
        </div>
        <p class="mt-3 text-xs text-slate-500">Tempel QR di slide, poster, kemasan, atau kartu nama.</p>
    </div>
</dialog>
