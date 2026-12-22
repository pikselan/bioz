<?php
$status = \Bioz\Models\Link::status($link);
$map = ['active' => ['badge-success', 'Aktif'], 'disabled' => ['badge-neutral', 'Nonaktif'], 'expired' => ['badge-warning', 'Kedaluwarsa'], 'suspended' => ['badge-danger', 'Ditangguhkan']];
?>
<span class="badge <?= $map[$status][0] ?>"><?= $map[$status][1] ?></span>
<?php if ($link['kind'] === 'affiliate'): ?><span class="badge badge-brand">Afiliasi</span><?php endif; ?>
<?php if ($link['marketplace']): ?><?= $view->partial('partials/marketplace-badge', ['marketplace' => $link['marketplace']]) ?><?php endif; ?>
<?php if ($link['password_hash'] !== null): ?><span class="badge badge-neutral">Berpassword</span><?php endif; ?>
<?php if ((int) $link['redirect_type'] === 301): ?><span class="badge badge-neutral">301</span><?php endif; ?>
<?php if ($link['routing_rules']): ?><span class="badge badge-neutral">Routing</span><?php endif; ?>
