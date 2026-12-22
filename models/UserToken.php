<?php

declare(strict_types=1);

namespace Bioz\Models;

/** Single-use tokens for email verification and password reset. Only hashes are stored. */
final class UserToken extends Model
{
    protected $table = 'user_tokens';

    /** @return string the plain token to put in the emailed link */
    public function issue(int $userId, string $type, int $ttlSeconds): string
    {
        // Older tokens of the same type become invalid.
        $this->db->update($this->table, ['used_at' => now_utc()], 'user_id = ? AND type = ? AND used_at IS NULL', [$userId, $type]);
        $token = bin2hex(random_bytes(32));
        $this->create([
            'user_id' => $userId,
            'type' => $type,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now_utc($ttlSeconds),
            'created_at' => now_utc(),
        ]);
        return $token;
    }

    public function findValid(string $token, string $type): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return $this->db->one(
            'SELECT * FROM user_tokens WHERE token_hash = ? AND type = ? AND used_at IS NULL AND expires_at > ?',
            [hash('sha256', $token), $type, now_utc()]
        );
    }

    public function consume(int $id): bool
    {
        return $this->db->update($this->table, ['used_at' => now_utc()], 'id = ? AND used_at IS NULL', [$id]) === 1;
    }

    public function purgeExpired(): int
    {
        return $this->db->delete($this->table, 'expires_at < ?', [now_utc(-7 * 86400)]);
    }
}
