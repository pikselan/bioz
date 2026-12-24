<?php

declare(strict_types=1);

namespace Bioz\Models;

/** A workspace is the tenant: every content row carries its workspace_id. */
final class Workspace extends Model
{
    protected $table = 'workspaces';

    const MEMBER_SELECT = 'SELECT w.*, m.role AS role FROM workspaces w
        INNER JOIN workspace_members m ON m.workspace_id = w.id AND m.user_id = ?';

    public function createFor(int $userId, string $name): int
    {
        return $this->db->transaction(function () use ($userId, $name) {
            $id = $this->create([
                'owner_id' => $userId,
                'name' => mb_substr($name, 0, 100),
                'created_at' => now_utc(),
                'updated_at' => now_utc(),
            ]);
            $this->addMember($id, $userId, 'owner');
            return $id;
        });
    }

    public function findForMember(int $workspaceId, int $userId): ?array
    {
        return $this->db->one(self::MEMBER_SELECT . ' WHERE w.id = ?', [$userId, $workspaceId]);
    }

    public function firstForMember(int $userId): ?array
    {
        return $this->db->one(self::MEMBER_SELECT . " ORDER BY (m.role = 'owner') DESC, w.id ASC LIMIT 1", [$userId]);
    }

    public function listForMember(int $userId): array
    {
        return $this->db->all(self::MEMBER_SELECT . ' ORDER BY w.name ASC', [$userId]);
    }

    public function addMember(int $workspaceId, int $userId, string $role): void
    {
        $this->db->insert('workspace_members', [
            'workspace_id' => $workspaceId,
            'user_id' => $userId,
            'role' => $role,
            'created_at' => now_utc(),
        ]);
    }

    public function members(int $workspaceId): array
    {
        return $this->db->all(
            "SELECT m.id AS member_id, m.role, m.created_at, u.id AS user_id, u.name, u.email
             FROM workspace_members m INNER JOIN users u ON u.id = m.user_id
             WHERE m.workspace_id = ?
             ORDER BY FIELD(m.role, 'owner', 'admin', 'editor', 'viewer'), u.name",
            [$workspaceId]
        );
    }

    public function memberCount(int $workspaceId): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM workspace_members WHERE workspace_id = ?', [$workspaceId]);
    }

    public function findMember(int $workspaceId, int $memberId): ?array
    {
        return $this->db->one('SELECT * FROM workspace_members WHERE id = ? AND workspace_id = ?', [$memberId, $workspaceId]);
    }

    public function isMemberEmail(int $workspaceId, string $email): bool
    {
        return (bool) $this->db->value(
            'SELECT 1 FROM workspace_members m INNER JOIN users u ON u.id = m.user_id WHERE m.workspace_id = ? AND u.email = ?',
            [$workspaceId, $email]
        );
    }

    public function owner(int $workspaceId): ?array
    {
        return $this->db->one(
            'SELECT u.* FROM workspaces w INNER JOIN users u ON u.id = w.owner_id WHERE w.id = ?',
            [$workspaceId]
        );
    }
}
