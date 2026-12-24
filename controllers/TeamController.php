<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Core\ValidationException;
use Bioz\Models\User;
use Bioz\Models\Workspace;
use Bioz\Services\AuditService;
use Bioz\Services\PlanService;

/** Workspace members. Owner and admins manage them; anyone but the owner may leave. */
final class TeamController extends Controller
{
    const ROLES = ['admin' => 'Admin', 'editor' => 'Editor', 'viewer' => 'Viewer'];

    private function workspaces(): Workspace
    {
        return $this->app->get(Workspace::class);
    }

    private function audit(string $action, int $userId, array $meta = []): void
    {
        $this->app->get(AuditService::class)->log('team.' . $action, 'user', $userId, $meta, $this->workspaceId());
    }

    private function findMember(string $memberId): array
    {
        $member = $this->workspaces()->findMember($this->workspaceId(), (int) $memberId);
        if ($member === null || $member['role'] === 'owner') {
            throw new HttpException(404, 'Anggota tidak ditemukan.');
        }
        return $member;
    }

    public function index(Request $request): Response
    {
        $this->requireRole(self::MANAGERS);
        $workspaceId = $this->workspaceId();
        return $this->view('dashboard/team', [
            'title' => 'Tim',
            'section' => 'team',
            'members' => $this->workspaces()->members($workspaceId),
            'plan' => $this->app->get(PlanService::class)->effectivePlan($workspaceId),
        ]);
    }

    public function add(Request $request): Response
    {
        $this->requireVerified();
        $this->requireRole(self::MANAGERS);
        $workspaceId = $this->workspaceId();
        $this->app->rateLimiter()->enforce('team-add:' . $workspaceId, 20, 3600);
        $email = mb_strtolower(trim($request->input('email')));
        $role = $request->input('role');
        if (!isset(self::ROLES[$role])) {
            throw ValidationException::single('role', 'Pilih peran.');
        }
        $member = $this->app->get(User::class)->findByEmail($email);
        if ($member === null) {
            throw ValidationException::single('email', 'Belum ada akun Bioz dengan email ini. Minta anggota mendaftar dulu.');
        }

        $plans = $this->app->get(PlanService::class);
        $plan = $plans->effectivePlan($workspaceId);
        $this->app->db()->transaction(function () use ($plans, $plan, $workspaceId, $member, $email, $role) {
            $plans->lockWorkspace($workspaceId);
            if ($this->workspaces()->isMemberEmail($workspaceId, $email)) {
                throw ValidationException::single('email', 'Sudah menjadi anggota.');
            }
            $plans->assertQuota($plan['max_team_members'], $this->workspaces()->memberCount($workspaceId), 'anggota tim');
            $this->workspaces()->addMember($workspaceId, (int) $member['id'], $role);
        });
        $this->audit('member_added', (int) $member['id'], ['role' => $role]);

        $html = $this->app->view()->partial('emails/notice', [
            'name' => $member['name'],
            'lines' => [$this->user()['name'] . ' menambahkan Anda ke workspace "' . $this->workspace()['name'] . '" sebagai ' . self::ROLES[$role] . '.'],
            'link' => absolute_url('/dashboard'),
            'button' => 'Buka Bioz',
        ]);
        $this->app->defer(function () use ($member, $html) {
            $this->app->mailer()->send($member['email'], 'Anda ditambahkan ke tim di Bioz', $html);
        });
        return $this->redirect('/dashboard/team', 'success', 'Anggota ditambahkan.');
    }

    public function updateRole(Request $request, string $id): Response
    {
        $this->requireRole(self::MANAGERS);
        $member = $this->findMember($id);
        $role = $request->input('role');
        if (!isset(self::ROLES[$role])) {
            throw ValidationException::single('role', 'Pilih peran.');
        }
        $this->app->db()->update('workspace_members', ['role' => $role], 'id = ?', [(int) $member['id']]);
        $this->audit('role_changed', (int) $member['user_id'], ['role' => $role]);
        return $this->redirect('/dashboard/team', 'success', 'Peran diubah.');
    }

    public function remove(Request $request, string $id): Response
    {
        $this->requireRole(self::MANAGERS);
        $member = $this->findMember($id);
        $this->app->db()->delete('workspace_members', 'id = ?', [(int) $member['id']]);
        $this->audit('member_removed', (int) $member['user_id']);
        return $this->redirect('/dashboard/team', 'success', 'Anggota dikeluarkan.');
    }

    public function leave(Request $request): Response
    {
        $userId = (int) $this->user()['id'];
        if ($this->workspace()['role'] === 'owner') {
            throw ValidationException::single('team', 'Pemilik tidak bisa keluar dari workspace miliknya.');
        }
        $this->audit('member_left', $userId);
        $this->app->db()->delete('workspace_members', 'workspace_id = ? AND user_id = ?', [$this->workspaceId(), $userId]);
        $this->app->session()->forget('workspace_id');
        return $this->redirect('/dashboard', 'success', 'Anda keluar dari workspace.');
    }
}
