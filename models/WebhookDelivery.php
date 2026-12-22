<?php

declare(strict_types=1);

namespace Bioz\Models;

final class WebhookDelivery extends Model
{
    protected $table = 'webhook_deliveries';

    public function dueIds(int $limit): array
    {
        $rows = $this->db->all(
            "SELECT d.id FROM webhook_deliveries d INNER JOIN webhook_endpoints e ON e.id = d.endpoint_id
             WHERE d.status = 'pending' AND d.next_attempt_at <= ? AND e.is_active = 1 ORDER BY d.next_attempt_at LIMIT ?",
            [now_utc(), $limit]
        );
        return array_map('intval', array_column($rows, 'id'));
    }

    public function recent(int $endpointId, int $limit = 10): array
    {
        return $this->db->all('SELECT * FROM webhook_deliveries WHERE endpoint_id = ? ORDER BY id DESC LIMIT ?', [$endpointId, $limit]);
    }

    public function purgeOld(int $days = 30): int
    {
        return $this->db->delete($this->table, "status <> 'pending' AND created_at < ?", [now_utc(-$days * 86400)]);
    }
}
