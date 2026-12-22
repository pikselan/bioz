<?php

declare(strict_types=1);

namespace Bioz\Services;

/** Append-only record of security relevant actions. */
final class AuditService extends Service
{
    public function log(string $action, string $targetType = '', $targetId = '', array $meta = [], ?int $workspaceId = null): void
    {
        $this->db()->insert('audit_logs', [
            'user_id' => $this->app->auth()->id(),
            'workspace_id' => $workspaceId,
            'action' => substr($action, 0, 80),
            'target_type' => substr($targetType, 0, 40),
            'target_id' => substr((string) $targetId, 0, 64),
            'meta' => $meta === [] ? null : json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip_address' => substr($this->app->request()->server('REMOTE_ADDR'), 0, 45),
            'created_at' => now_utc(),
        ]);
    }

    /** @return array{rows: array, total: int} */
    public function search(string $term, int $limit, int $offset): array
    {
        $where = '1=1';
        $params = [];
        if ($term !== '') {
            $where = '(a.action LIKE ? OR u.email LIKE ? OR a.target_id = ?)';
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $params = [$like, $like, $term];
        }
        $from = 'FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE ' . $where;
        return [
            'rows' => $this->db()->all("SELECT a.*, u.email AS user_email $from ORDER BY a.id DESC LIMIT ? OFFSET ?", array_merge($params, [$limit, $offset])),
            'total' => (int) $this->db()->value("SELECT COUNT(*) $from", $params),
        ];
    }
}
