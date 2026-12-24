<?php

declare(strict_types=1);

namespace Bioz\Models;

use Bioz\Core\Request;

final class UserSession extends Model
{
    protected $table = 'user_sessions';

    public function start(int $userId, string $tokenHash, Request $request, int $lifetimeSeconds): int
    {
        return $this->create([
            'user_id' => $userId,
            'token_hash' => $tokenHash,
            'ip_address' => substr($request->ip(), 0, 45),
            'user_agent' => substr($request->userAgent(), 0, 255),
            'created_at' => now_utc(),
            'last_seen_at' => now_utc(),
            'expires_at' => now_utc($lifetimeSeconds),
        ]);
    }

    public function findActive(string $tokenHash, int $userId): ?array
    {
        return $this->db->one(
            'SELECT * FROM user_sessions WHERE token_hash = ? AND user_id = ? AND revoked_at IS NULL AND expires_at > ?',
            [$tokenHash, $userId, now_utc()]
        );
    }

    /** Update last_seen at most once per five minutes to avoid a write on every request. */
    public function touch(array $session, Request $request): void
    {
        if ($session['last_seen_at'] < now_utc(-300)) {
            $this->updateById((int) $session['id'], [
                'last_seen_at' => now_utc(),
                'ip_address' => substr($request->ip(), 0, 45),
            ]);
        }
    }

    public function activeForUser(int $userId): array
    {
        return $this->db->all(
            'SELECT * FROM user_sessions WHERE user_id = ? AND revoked_at IS NULL AND expires_at > ? ORDER BY last_seen_at DESC LIMIT 50',
            [$userId, now_utc()]
        );
    }

    public function revoke(int $id, int $userId): int
    {
        return $this->db->update($this->table, ['revoked_at' => now_utc()], 'id = ? AND user_id = ? AND revoked_at IS NULL', [$id, $userId]);
    }

    public function revokeByToken(string $tokenHash): void
    {
        $this->db->update($this->table, ['revoked_at' => now_utc()], 'token_hash = ?', [$tokenHash]);
    }

    public function revokeAll(int $userId, ?int $exceptId = null): int
    {
        return $this->db->update(
            $this->table,
            ['revoked_at' => now_utc()],
            'user_id = ? AND revoked_at IS NULL AND id <> ?',
            [$userId, $exceptId ?? 0]
        );
    }

    public function purgeExpired(): int
    {
        return $this->db->delete($this->table, 'expires_at < ?', [now_utc(-7 * 86400)]);
    }
}
