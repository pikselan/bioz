<?php

declare(strict_types=1);

namespace Bioz\Models;

final class WebhookEndpoint extends Model
{
    protected $table = 'webhook_endpoints';

    const EVENTS = [
        'link.created' => 'Shortlink dibuat',
        'link.updated' => 'Shortlink diubah',
        'link.deleted' => 'Shortlink dihapus',
        'bio.updated' => 'Halaman bio diubah',
        'invoice.paid' => 'Invoice dibayar',
        'subscription.updated' => 'Status langganan berubah',
    ];

    public function listForWorkspace(int $workspaceId): array
    {
        return $this->db->all('SELECT * FROM webhook_endpoints WHERE workspace_id = ? ORDER BY id DESC', [$workspaceId]);
    }

    public function activeFor(int $workspaceId, string $event): array
    {
        return $this->db->all(
            'SELECT * FROM webhook_endpoints WHERE workspace_id = ? AND is_active = 1 AND FIND_IN_SET(?, events) > 0',
            [$workspaceId, $event]
        );
    }
}
