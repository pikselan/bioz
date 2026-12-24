<?php
$badges = [
    'pending' => 'badge-warning',
    'awaiting_confirmation' => 'badge-brand',
    'paid' => 'badge-success',
    'failed' => 'badge-danger',
    'cancelled' => 'badge-neutral',
    'refunded' => 'badge-neutral',
];
?>
<span class="badge <?= $badges[$status] ?? 'badge-neutral' ?>"><?= e(\Bioz\Models\Invoice::STATUSES[$status] ?? $status) ?></span>
