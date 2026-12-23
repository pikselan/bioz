<?php /** @var string $heading, $href, $label */ ?>
<section class="mx-auto max-w-6xl px-4 pb-16">
    <div class="cta-band relative overflow-hidden rounded-3xl px-6 py-10 text-center text-white sm:px-12 sm:py-14" style="background-image: url('<?= e(asset('img/cta-bg.svg')) ?>'), linear-gradient(120deg, #6d28d9, #c026d3)">
        <h2 class="text-2xl font-black sm:text-3xl"><?= e($heading) ?></h2>
        <p class="mt-2 text-brand-100">Gratis, tanpa kartu kredit.</p>
        <a class="btn mt-6 bg-white px-6 py-3 text-base text-brand-700 shadow-lg hover:bg-brand-50" href="<?= e($href) ?>"><?= e($label) ?> <?= icon('arrow-right', 'h-5 w-5') ?></a>
    </div>
</section>
