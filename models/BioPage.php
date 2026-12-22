<?php

declare(strict_types=1);

namespace Bioz\Models;

final class BioPage extends Model
{
    protected $table = 'bio_pages';

    public function findLive(int $id): ?array
    {
        return $this->db->one('SELECT * FROM bio_pages WHERE id = ? AND deleted_at IS NULL', [$id]);
    }

    public function findOwned(int $id, int $workspaceId): ?array
    {
        return $this->db->one('SELECT * FROM bio_pages WHERE id = ? AND workspace_id = ? AND deleted_at IS NULL', [$id, $workspaceId]);
    }

    public function listForWorkspace(int $workspaceId): array
    {
        return $this->db->all(
            'SELECT b.*, (SELECT COUNT(*) FROM bio_blocks k WHERE k.page_id = b.id) AS block_count
             FROM bio_pages b WHERE b.workspace_id = ? AND b.deleted_at IS NULL ORDER BY b.is_default DESC, b.id',
            [$workspaceId]
        );
    }

    public function countActive(int $workspaceId): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM bio_pages WHERE workspace_id = ? AND deleted_at IS NULL', [$workspaceId]);
    }

    public function defaultFor(int $workspaceId): ?array
    {
        return $this->db->one(
            'SELECT * FROM bio_pages WHERE workspace_id = ? AND deleted_at IS NULL ORDER BY is_default DESC, id LIMIT 1',
            [$workspaceId]
        );
    }
}
