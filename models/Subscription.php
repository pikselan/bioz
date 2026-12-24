<?php

declare(strict_types=1);

namespace Bioz\Models;

/** One current subscription per workspace; history lives in invoices and audit_logs. */
final class Subscription extends Model
{
    protected $table = 'subscriptions';

    const STATUSES = ['trial', 'active', 'past_due', 'expired', 'cancelled'];

    public function findByWorkspace(int $workspaceId): ?array
    {
        return $this->db->one(
            'SELECT s.*, p.code AS plan_code, p.name AS plan_name FROM subscriptions s
             INNER JOIN plans p ON p.id = s.plan_id WHERE s.workspace_id = ?',
            [$workspaceId]
        );
    }

    /** Insert or replace the workspace subscription. */
    public function save(int $workspaceId, array $data): void
    {
        $data['updated_at'] = now_utc();
        $existing = $this->db->value('SELECT id FROM subscriptions WHERE workspace_id = ?', [$workspaceId]);
        if ($existing !== null) {
            $this->updateById((int) $existing, $data);
            return;
        }
        $data['workspace_id'] = $workspaceId;
        $data['created_at'] = now_utc();
        $this->create($data);
    }
}
