<?php

declare(strict_types=1);

namespace Bioz\Models;

final class CustomDomain extends Model
{
    protected $table = 'custom_domains';

    public function findVerified(string $domain): ?array
    {
        return $this->db->one('SELECT * FROM custom_domains WHERE domain = ? AND verified_at IS NOT NULL', [strtolower($domain)]);
    }

    public function listForWorkspace(int $workspaceId): array
    {
        return $this->db->all(
            'SELECT d.*, b.slug AS page_slug, b.display_name AS page_name FROM custom_domains d
             LEFT JOIN bio_pages b ON b.id = d.bio_page_id AND b.deleted_at IS NULL
             WHERE d.workspace_id = ? ORDER BY d.id DESC',
            [$workspaceId]
        );
    }

    public function findByDomain(string $domain): ?array
    {
        return $this->db->one('SELECT * FROM custom_domains WHERE domain = ?', [strtolower($domain)]);
    }
}
