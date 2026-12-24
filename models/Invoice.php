<?php

declare(strict_types=1);

namespace Bioz\Models;

final class Invoice extends Model
{
    protected $table = 'invoices';

    const STATUSES = [
        'pending' => 'Menunggu pembayaran',
        'awaiting_confirmation' => 'Menunggu konfirmasi',
        'paid' => 'Lunas',
        'failed' => 'Gagal',
        'cancelled' => 'Dibatalkan',
        'refunded' => 'Dikembalikan',
    ];

    public function findByNumber(string $number, bool $lock = false): ?array
    {
        return $this->db->one('SELECT * FROM invoices WHERE number = ?' . ($lock ? ' FOR UPDATE' : ''), [$number]);
    }

    public function listForWorkspace(int $workspaceId, int $limit = 50): array
    {
        return $this->db->all(
            'SELECT i.*, p.name AS plan_name FROM invoices i INNER JOIN plans p ON p.id = i.plan_id
             WHERE i.workspace_id = ? ORDER BY i.id DESC LIMIT ?',
            [$workspaceId, $limit]
        );
    }

    /** Unpaid invoice for the same purchase that the customer can still pay. */
    public function reusable(int $workspaceId, int $planId, string $cycle, int $amount, string $gateway, ?string $method): ?array
    {
        return $this->db->one(
            "SELECT * FROM invoices WHERE workspace_id = ? AND plan_id = ? AND billing_cycle = ? AND amount = ? AND gateway = ?
             AND (payment_method <=> ?) AND status = 'pending' AND due_at > ? ORDER BY id DESC LIMIT 1",
            [$workspaceId, $planId, $cycle, $amount, $gateway, $method, now_utc(3600)]
        );
    }

    /** @return array{rows: array, total: int} for the admin payments page */
    public function search(string $status, string $term, int $limit, int $offset): array
    {
        $where = ['1=1'];
        $params = [];
        if (isset(self::STATUSES[$status])) {
            $where[] = 'i.status = ?';
            $params[] = $status;
        }
        if ($term !== '') {
            $where[] = '(i.number LIKE ? OR w.name LIKE ? OR u.email LIKE ?)';
            $like = '%' . addcslashes($term, '%_\\') . '%';
            array_push($params, $like, $like, $like);
        }
        $from = 'FROM invoices i INNER JOIN plans p ON p.id = i.plan_id INNER JOIN workspaces w ON w.id = i.workspace_id
                 INNER JOIN users u ON u.id = w.owner_id WHERE ' . implode(' AND ', $where);
        return [
            'rows' => $this->db->all("SELECT i.*, p.name AS plan_name, w.name AS workspace_name, u.email AS owner_email $from ORDER BY i.id DESC LIMIT ? OFFSET ?", array_merge($params, [$limit, $offset])),
            'total' => (int) $this->db->value("SELECT COUNT(*) $from", $params),
        ];
    }
}
