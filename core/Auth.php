<?php

declare(strict_types=1);

namespace Bioz\Core;

use Bioz\Models\User;
use Bioz\Models\UserSession;
use Bioz\Models\Workspace;
use Bioz\Services\PlanService;

/**
 * Cookie-session authentication. Every login is also recorded in user_sessions
 * so users can list and revoke devices.
 */
final class Auth
{
    /** @var Application */
    private $app;
    /** @var array|null|false */
    private $user = false;
    /** @var array|null|false */
    private $workspace = false;
    /** @var int|null */
    private $sessionId;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    public function user(): ?array
    {
        if ($this->user !== false) {
            return $this->user;
        }
        $session = $this->app->session();
        if (!$session->exists($this->app->request())) {
            return $this->user = null;
        }
        $userId = (int) $session->get('user_id', 0);
        $token = (string) $session->get('auth_token', '');
        if ($userId === 0 || $token === '') {
            return $this->user = null;
        }
        /** @var UserSession $sessions */
        $sessions = $this->app->get(UserSession::class);
        $record = $sessions->findActive(hash('sha256', $token), $userId);
        $user = $record ? $this->app->get(User::class)->find($userId) : null;
        if ($record === null || $user === null || $user['status'] !== 'active') {
            $session->invalidate();
            return $this->user = null;
        }
        $this->sessionId = (int) $record['id'];
        $sessions->touch($record, $this->app->request());

        return $this->user = $user;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function id(): ?int
    {
        $user = $this->user();
        return $user ? (int) $user['id'] : null;
    }

    public function sessionId(): ?int
    {
        $this->user();
        return $this->sessionId;
    }

    public function isSuperAdmin(): bool
    {
        $user = $this->user();
        return $user !== null && $user['role'] === 'super_admin';
    }

    public function isVerified(): bool
    {
        $user = $this->user();
        return $user !== null && (
            $user['email_verified_at'] !== null
            || !$this->app->config()->get('security.require_email_verification')
        );
    }

    public function login(array $user, Request $request): void
    {
        $session = $this->app->session();
        $session->regenerate();
        $this->app->csrf()->rotate();

        $token = bin2hex(random_bytes(32));
        $lifetime = (int) $this->app->config()->get('session.lifetime') * 60;
        $this->sessionId = $this->app->get(UserSession::class)->start((int) $user['id'], hash('sha256', $token), $request, $lifetime);

        $session->put('user_id', (int) $user['id']);
        $session->put('auth_token', $token);
        $this->app->get(User::class)->updateById((int) $user['id'], ['last_login_at' => now_utc()]);
        $this->user = $user;
        $this->workspace = false;
    }

    public function logout(): void
    {
        $token = (string) $this->app->session()->get('auth_token', '');
        if ($token !== '') {
            $this->app->get(UserSession::class)->revokeByToken(hash('sha256', $token));
        }
        $this->app->session()->invalidate();
        $this->user = null;
        $this->workspace = null;
    }

    /** Current workspace row including the member "role", or null. */
    public function workspace(): ?array
    {
        if ($this->workspace !== false) {
            return $this->workspace;
        }
        $user = $this->user();
        if ($user === null) {
            return $this->workspace = null;
        }
        /** @var Workspace $workspaces */
        $workspaces = $this->app->get(Workspace::class);
        $preferred = (int) ($this->app->session()->get('workspace_id') ?: $user['current_workspace_id']);
        $workspace = $preferred ? $workspaces->findForMember($preferred, (int) $user['id']) : null;
        if ($workspace === null) {
            $workspace = $workspaces->firstForMember((int) $user['id']);
        }
        // Without team seats, members other than the owner are read-only.
        return $this->workspace = $workspace === null ? null : $this->app->get(PlanService::class)->applySeatLimit($workspace);
    }

    public function switchWorkspace(int $workspaceId): void
    {
        $workspace = $this->app->get(Workspace::class)->findForMember($workspaceId, (int) $this->id());
        if ($workspace === null) {
            throw new HttpException(404);
        }
        $this->app->session()->put('workspace_id', $workspaceId);
        $this->app->get(User::class)->updateById((int) $this->id(), ['current_workspace_id' => $workspaceId]);
        $this->workspace = $this->app->get(PlanService::class)->applySeatLimit($workspace);
    }

    /** Set identity for API-key requests (no cookies involved). */
    public function actAs(array $user, array $workspace): void
    {
        $this->user = $user;
        $this->workspace = $workspace;
    }
}
