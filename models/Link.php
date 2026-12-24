<?php

declare(strict_types=1);

namespace Bioz\Models;

final class Link extends Model
{
    protected $table = 'links';

    const MARKETPLACES = [
        'shopee' => 'Shopee',
        'tokopedia' => 'Tokopedia',
        'tiktok' => 'TikTok Shop',
        'other' => 'Marketplace lain',
    ];

    /** suspended | disabled | expired | active */
    public static function status(array $link): string
    {
        if ($link['suspended_at'] !== null) {
            return 'suspended';
        }
        if (!(int) $link['is_active']) {
            return 'disabled';
        }
        if ($link['expires_at'] !== null && $link['expires_at'] <= now_utc()) {
            return 'expired';
        }
        return 'active';
    }

    public function findOwned(int $id, int $workspaceId): ?array
    {
        return $this->db->one('SELECT * FROM links WHERE id = ? AND workspace_id = ? AND deleted_at IS NULL', [$id, $workspaceId]);
    }

    public function findLive(int $id): ?array
    {
        return $this->db->one('SELECT * FROM links WHERE id = ? AND deleted_at IS NULL', [$id]);
    }

    public function countActive(int $workspaceId): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM links WHERE workspace_id = ? AND deleted_at IS NULL', [$workspaceId]);
    }

    /**
     * @param array $filters q, status, kind, sort
     * @return array{rows: array, total: int}
     */
    public function search(int $workspaceId, array $filters, int $limit, int $offset): array
    {
        $where = ['workspace_id = ?', 'deleted_at IS NULL'];
        $params = [$workspaceId];

        $term = (string) ($filters['q'] ?? '');
        if ($term !== '') {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $where[] = '(title LIKE ? OR slug LIKE ? OR destination_url LIKE ? OR product_name LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        if (in_array($filters['kind'] ?? '', ['standard', 'affiliate'], true)) {
            $where[] = 'kind = ?';
            $params[] = $filters['kind'];
        }
        switch ($filters['status'] ?? '') {
            case 'active':
                $where[] = 'is_active = 1 AND suspended_at IS NULL AND (expires_at IS NULL OR expires_at > ?)';
                $params[] = now_utc();
                break;
            case 'disabled':
                $where[] = 'is_active = 0 AND suspended_at IS NULL';
                break;
            case 'expired':
                $where[] = 'expires_at IS NOT NULL AND expires_at <= ?';
                $params[] = now_utc();
                break;
            case 'suspended':
                $where[] = 'suspended_at IS NOT NULL';
                break;
        }
        $order = ($filters['sort'] ?? '') === 'clicks' ? 'click_count DESC, id DESC' : 'created_at DESC, id DESC';
        $sqlWhere = implode(' AND ', $where);

        return [
            'rows' => $this->db->all("SELECT * FROM links WHERE $sqlWhere ORDER BY $order LIMIT ? OFFSET ?", array_merge($params, [$limit, $offset])),
            'total' => (int) $this->db->value("SELECT COUNT(*) FROM links WHERE $sqlWhere", $params),
        ];
    }

    /** Small list for the bio editor's "use one of my links" select. */
    public function options(int $workspaceId): array
    {
        return $this->db->all(
            'SELECT id, slug, title, destination_url FROM links WHERE workspace_id = ? AND deleted_at IS NULL ORDER BY id DESC LIMIT 500',
            [$workspaceId]
        );
    }

    public function recordClick(int $id): void
    {
        $this->db->run('UPDATE links SET click_count = click_count + 1, last_clicked_at = ? WHERE id = ?', [now_utc(), $id]);
    }
}
