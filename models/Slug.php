<?php

declare(strict_types=1);

namespace Bioz\Models;

/**
 * The single namespace shared by short links and bio pages (bioz.my.id/{slug}).
 * Custom slugs are stored lower-case and match any letter case; generated
 * Base62 slugs are case sensitive. A released slug (target_id NULL) can only
 * be claimed again by the same workspace.
 */
final class Slug extends Model
{
    protected $table = 'slugs';

    /** @var string[]|null */
    private static $reserved;

    public static function isReserved(string $slug): bool
    {
        if (self::$reserved === null) {
            self::$reserved = require dirname(__DIR__) . '/config/reserved_slugs.php';
        }
        return $slug === '' || $slug[0] === '.' || in_array(strtolower($slug), self::$reserved, true);
    }

    /** Active slug row for a requested path segment, or null. */
    public function resolve(string $slug): ?array
    {
        $row = $this->db->one('SELECT * FROM slugs WHERE slug = ? AND target_id IS NOT NULL', [$slug]);
        if ($row !== null) {
            return $row;
        }
        $lower = strtolower($slug);
        if ($lower === $slug) {
            return null;
        }
        return $this->db->one(
            "SELECT s.* FROM slugs s LEFT JOIN links l ON s.target_type = 'link' AND l.id = s.target_id
             WHERE s.slug = ? AND s.target_id IS NOT NULL AND (s.target_type = 'bio' OR l.is_custom = 1 OR l.is_guest_trial = 1)",
            [$lower]
        );
    }

    /** Can this workspace claim the (custom) slug? */
    public function isAvailable(string $slug, int $workspaceId): bool
    {
        if (self::isReserved($slug)) {
            return false;
        }
        foreach ($this->db->all('SELECT * FROM slugs WHERE slug IN (?, ?)', [$slug, strtolower($slug)]) as $row) {
            if ($row['target_id'] !== null || (int) $row['workspace_id'] !== $workspaceId) {
                return false;
            }
        }
        return true;
    }

    /** True when no row at all uses the slug (used for generated slugs). */
    public function isUnused(string $slug): bool
    {
        return !self::isReserved($slug)
            && $this->db->value('SELECT 1 FROM slugs WHERE slug IN (?, ?) LIMIT 1', [$slug, strtolower($slug)]) === null;
    }

    /** @throws \PDOException duplicate key when someone else holds the slug */
    public function claim(string $slug, int $workspaceId, string $type, int $targetId): void
    {
        $updated = $this->db->update(
            $this->table,
            ['target_type' => $type, 'target_id' => $targetId],
            'slug = ? AND workspace_id = ? AND target_id IS NULL',
            [$slug, $workspaceId]
        );
        if ($updated === 0) {
            $this->db->insert($this->table, [
                'slug' => $slug,
                'workspace_id' => $workspaceId,
                'target_type' => $type,
                'target_id' => $targetId,
                'created_at' => now_utc(),
            ]);
        }
    }

    public function release(string $slug, string $type, int $targetId): void
    {
        $this->db->update($this->table, ['target_id' => null], 'slug = ? AND target_type = ? AND target_id = ?', [$slug, $type, $targetId]);
    }
}
