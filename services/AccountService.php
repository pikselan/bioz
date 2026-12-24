<?php

declare(strict_types=1);

namespace Bioz\Services;

use Bioz\Core\Database;
use Bioz\Core\ValidationException;
use Bioz\Core\Validator;
use Bioz\Models\Persona;
use Bioz\Models\Plan;
use Bioz\Models\Subscription;
use Bioz\Models\User;
use Bioz\Models\UserSession;
use Bioz\Models\UserToken;
use Bioz\Models\Workspace;
use PDOException;

/** Registration, email verification, password reset and credential checks. */
final class AccountService extends Service
{
    const VERIFY_TTL = 86400;       // 24 hours
    const RESET_TTL = 3600;         // 1 hour
    const MIN_PASSWORD = 8;

    public static function passwordRules(): array
    {
        // bcrypt only considers the first 72 bytes; 72 is also plenty for Argon2.
        return ['required', 'raw', ['min', self::MIN_PASSWORD], ['max', 72], 'confirmed'];
    }

    public function hashPassword(string $password): string
    {
        if (defined('PASSWORD_ARGON2ID')) {
            return password_hash($password, PASSWORD_ARGON2ID);
        }
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    private function needsRehash(string $hash): bool
    {
        if (defined('PASSWORD_ARGON2ID')) {
            return password_needs_rehash($hash, PASSWORD_ARGON2ID);
        }
        return password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    /**
     * Create a user with a personal workspace on the free plan.
     *
     * @param array $data name, email, password, password_confirmation
     * @return array the new user row
     */
    public function register(array $data, bool $verified = false, string $role = 'user'): array
    {
        $valid = Validator::make($data, [
            'name' => ['required', 'string', ['max', 100]],
            'email' => ['required', 'email', ['max', 190]],
            'password' => self::passwordRules(),
        ], ['name' => 'Nama', 'email' => 'Email', 'password' => 'Password'])->validated();

        $email = mb_strtolower($valid['email']);
        /** @var User $users */
        $users = $this->model(User::class);
        if ($users->findByEmail($email) !== null) {
            throw ValidationException::single('email', 'Email sudah terdaftar. Silakan masuk atau reset password.');
        }

        try {
            // Optional audience picked at sign-up; only used to suggest a template.
            $persona = Persona::find(is_string($data['persona'] ?? null) ? $data['persona'] : '');
            $userId = $this->db()->transaction(function () use ($users, $valid, $email, $verified, $role, $persona) {
                $userId = $users->create([
                    'name' => $valid['name'],
                    'email' => $email,
                    'password_hash' => $this->hashPassword($valid['password']),
                    'role' => $role,
                    'persona' => $persona === null ? null : $persona['key'],
                    'email_verified_at' => $verified ? now_utc() : null,
                    'created_at' => now_utc(),
                    'updated_at' => now_utc(),
                ]);
                $workspaceId = $this->createWorkspace($userId, $valid['name']);
                $users->updateById($userId, ['current_workspace_id' => $workspaceId]);
                return $userId;
            });
        } catch (PDOException $exception) {
            if (Database::isDuplicateKey($exception)) {
                throw ValidationException::single('email', 'Email sudah terdaftar.');
            }
            throw $exception;
        }

        return $users->find($userId);
    }

    public function createWorkspace(int $userId, string $ownerName): int
    {
        $workspaceId = $this->model(Workspace::class)->createFor($userId, $ownerName);
        $this->model(Subscription::class)->save($workspaceId, [
            'plan_id' => $this->model(Plan::class)->free()['id'],
            'status' => 'active',
        ]);
        return $workspaceId;
    }

    /** @return array|null the user when the credentials are valid and the account active */
    public function attempt(string $email, string $password): ?array
    {
        /** @var User $users */
        $users = $this->model(User::class);
        $user = $users->findByEmail($email);
        if ($user === null) {
            // Hashing costs about as much as verifying, so response timing
            // does not reveal which emails exist.
            $this->hashPassword($password);
            return null;
        }
        if (!password_verify($password, $user['password_hash']) || $user['status'] !== 'active') {
            return null;
        }
        if ($this->needsRehash($user['password_hash'])) {
            $users->updateById((int) $user['id'], ['password_hash' => $this->hashPassword($password)]);
        }
        return $user;
    }

    public function sendVerification(array $user): string
    {
        $token = $this->model(UserToken::class)->issue((int) $user['id'], 'verify_email', self::VERIFY_TTL);
        $link = absolute_url('/verify-email/' . $token);
        $this->deliverLater($user['email'], 'Verifikasi email Bioz Anda', 'emails/verify', ['name' => $user['name'], 'link' => $link]);
        return $link;
    }

    /**
     * Send after the response: SMTP latency must not reveal whether an
     * address has an account, nor slow the page down.
     */
    private function deliverLater(string $to, string $subject, string $template, array $data): void
    {
        $html = $this->app->view()->partial($template, $data);
        $this->app->defer(function () use ($to, $subject, $html) {
            $this->app->mailer()->send($to, $subject, $html);
        });
    }

    public function verifyEmail(string $token): bool
    {
        /** @var UserToken $tokens */
        $tokens = $this->model(UserToken::class);
        $record = $tokens->findValid($token, 'verify_email');
        if ($record === null || !$tokens->consume((int) $record['id'])) {
            return false;
        }
        $this->model(User::class)->updateById((int) $record['user_id'], ['email_verified_at' => now_utc(), 'updated_at' => now_utc()]);
        return true;
    }

    /** Always succeeds from the caller's point of view (no account enumeration). */
    public function requestPasswordReset(string $email): ?string
    {
        $user = $this->model(User::class)->findByEmail($email);
        if ($user === null || $user['status'] !== 'active') {
            return null;
        }
        $token = $this->model(UserToken::class)->issue((int) $user['id'], 'reset_password', self::RESET_TTL);
        $link = absolute_url('/reset-password/' . $token);
        $this->deliverLater($user['email'], 'Reset password Bioz', 'emails/reset', ['name' => $user['name'], 'link' => $link]);
        return $link;
    }

    public function resetPassword(string $token, array $data): bool
    {
        $valid = Validator::make($data, ['password' => self::passwordRules()], ['password' => 'Password'])->validated();
        /** @var UserToken $tokens */
        $tokens = $this->model(UserToken::class);
        $record = $tokens->findValid($token, 'reset_password');
        if ($record === null || !$tokens->consume((int) $record['id'])) {
            return false;
        }
        $userId = (int) $record['user_id'];
        $users = $this->model(User::class);
        $user = $users->find($userId);
        $users->updateById($userId, [
            'password_hash' => $this->hashPassword($valid['password']),
            // Following the emailed link proves ownership of the address.
            'email_verified_at' => $user['email_verified_at'] ?? now_utc(),
            'updated_at' => now_utc(),
        ]);
        $this->model(UserSession::class)->revokeAll($userId);
        return true;
    }

    public function changePassword(array $user, array $data, ?int $currentSessionId): void
    {
        if (!password_verify((string) ($data['current_password'] ?? ''), $user['password_hash'])) {
            throw ValidationException::single('current_password', 'Password saat ini salah.');
        }
        $valid = Validator::make($data, ['password' => self::passwordRules()], ['password' => 'Password baru'])->validated();
        $this->model(User::class)->updateById((int) $user['id'], [
            'password_hash' => $this->hashPassword($valid['password']),
            'updated_at' => now_utc(),
        ]);
        $this->model(UserSession::class)->revokeAll((int) $user['id'], $currentSessionId);
    }

    /** @return bool true when the email changed and must be verified again */
    public function updateProfile(array $user, array $data): bool
    {
        $valid = Validator::make($data, [
            'name' => ['required', 'string', ['max', 100]],
            'email' => ['required', 'email', ['max', 190]],
        ], ['name' => 'Nama', 'email' => 'Email'])->validated();
        $email = mb_strtolower($valid['email']);
        $changed = $email !== $user['email'];

        /** @var User $users */
        $users = $this->model(User::class);
        if ($changed) {
            if (!password_verify((string) ($data['current_password'] ?? ''), $user['password_hash'])) {
                throw ValidationException::single('current_password', 'Masukkan password saat ini untuk mengganti email.');
            }
            if ($users->findByEmail($email) !== null) {
                throw ValidationException::single('email', 'Email sudah dipakai akun lain.');
            }
        }
        $users->updateById((int) $user['id'], [
            'name' => $valid['name'],
            'email' => $email,
            'email_verified_at' => $changed ? null : $user['email_verified_at'],
            'updated_at' => now_utc(),
        ]);
        return $changed;
    }
}
