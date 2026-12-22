<?php

declare(strict_types=1);

namespace Bioz\Models;

/** API keys. The plain token is shown once; only its SHA-256 hash is stored. */
final class ApiKey extends Model
{
    protected $table = 'api_keys';

    const SCOPES = [
        'read' => 'Baca shortlink dan halaman bio',
        'links:write' => 'Buat, ubah, dan hapus shortlink',
        'bio:write' => 'Ubah halaman bio dan bloknya',
        'analytics:read' => 'Baca analitik',
    ];

    const WRITE_SCOPES = ['links:write', 'bio:write'];

    /** @return array{id: int, token: string} */
    public function issue(int $workspaceId, int $userId, string $name, array $scopes, ?string $expiresAt = null): array
    {
        $token = 'bioz_' . bin2hex(random_bytes(24));
        $id = $this->create([
            'workspace_id' => $workspaceId,
            'user_id' => $userId,
            'name' => mb_substr($name, 0, 80),
            'prefix' => substr($token, 0, 12),
            'key_hash' => hash('sha256', $token),
            'scopes' => implode(' ', array_intersect(array_keys(self::SCOPES), $scopes)),
            'expires_at' => $expiresAt,
            'created_at' => now_utc(),
        ]);
        return ['id' => $id, 'token' => $token];
    }

    /** Only returns keys that are neither revoked nor expired. */
    public function findUsable(string $token): ?array
    {
        if (!preg_match('/^bioz_[a-f0-9]{48}$/', $token)) {
            return null;
        }
        return $this->db->one(
            'SELECT * FROM api_keys WHERE key_hash = ? AND revoked_at IS NULL AND (expires_at IS NULL OR expires_at > ?)',
            [hash('sha256', $token), now_utc()]
        );
    }

    public function touch(array $key): void
    {
        if ($key['last_used_at'] === null || $key['last_used_at'] < now_utc(-60)) {
            $this->updateById((int) $key['id'], ['last_used_at' => now_utc()]);
        }
    }

    public function listForWorkspace(int $workspaceId): array
    {
        return $this->db->all(
            'SELECT * FROM api_keys WHERE workspace_id = ? AND revoked_at IS NULL ORDER BY id DESC',
            [$workspaceId]
        );
    }

    public function countActive(int $workspaceId): int
    {
        return (int) $this->db->value(
            'SELECT COUNT(*) FROM api_keys WHERE workspace_id = ? AND revoked_at IS NULL AND (expires_at IS NULL OR expires_at > ?)',
            [$workspaceId, now_utc()]
        );
    }

    public function revoke(int $id, int $workspaceId): bool
    {
        return $this->db->update($this->table, ['revoked_at' => now_utc()], 'id = ? AND workspace_id = ? AND revoked_at IS NULL', [$id, $workspaceId]) === 1;
    }
}
