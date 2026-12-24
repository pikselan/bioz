<?php

declare(strict_types=1);

namespace Bioz\Models;

final class User extends Model
{
    protected $table = 'users';

    public function findByEmail(string $email): ?array
    {
        return $this->db->one('SELECT * FROM users WHERE email = ?', [mb_strtolower(trim($email))]);
    }

    public function search(string $term, int $limit, int $offset): array
    {
        $where = '1=1';
        $params = [];
        if ($term !== '') {
            $where = '(u.email LIKE ? OR u.name LIKE ?)';
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $params = [$like, $like];
        }
        $rows = $this->db->all(
            'SELECT u.*, w.id AS workspace_id, w.name AS workspace_name, p.name AS plan_name, s.status AS subscription_status,
                    (SELECT COUNT(*) FROM links l WHERE l.workspace_id = w.id AND l.deleted_at IS NULL) AS link_count
             FROM users u
             LEFT JOIN workspaces w ON w.id = (SELECT MIN(id) FROM workspaces WHERE owner_id = u.id)
             LEFT JOIN subscriptions s ON s.workspace_id = w.id
             LEFT JOIN plans p ON p.id = s.plan_id
             WHERE ' . $where . '
             ORDER BY u.id DESC LIMIT ? OFFSET ?',
            array_merge($params, [$limit, $offset])
        );
        $total = (int) $this->db->value('SELECT COUNT(*) FROM users u WHERE ' . $where, $params);
        return ['rows' => $rows, 'total' => $total];
    }
}
