<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Models\UserSession;
use Bioz\Services\AccountService;

/** Account profile, password and device (session) management. */
final class SettingsController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->user();
        return $this->view('dashboard/settings', [
            'title' => 'Akun',
            'section' => 'settings',
            'account' => $user,
            'sessions' => $this->app->get(UserSession::class)->activeForUser((int) $user['id']),
            'currentSessionId' => $this->app->auth()->sessionId(),
        ]);
    }

    public function updateProfile(Request $request): Response
    {
        $user = $this->user();
        $this->app->rateLimiter()->enforce('profile:' . $user['id'], 20, 3600);
        $emailChanged = $this->app->get(AccountService::class)->updateProfile($user, $request->all());
        if (!$emailChanged) {
            return $this->redirect('/dashboard/settings', 'success', 'Profil disimpan.');
        }
        $fresh = $this->app->get(\Bioz\Models\User::class)->find((int) $user['id']);
        if ($this->app->config()->get('security.require_email_verification')) {
            $this->app->get(AccountService::class)->sendVerification($fresh);
            return $this->redirect('/dashboard/settings', 'success', 'Profil disimpan. Cek email baru Anda untuk verifikasi.');
        }
        return $this->redirect('/dashboard/settings', 'success', 'Profil disimpan.');
    }

    public function updatePassword(Request $request): Response
    {
        $user = $this->user();
        $this->app->rateLimiter()->enforce('password:' . $user['id'], 10, 3600);
        $this->app->get(AccountService::class)->changePassword($user, $request->all(), $this->app->auth()->sessionId());
        return $this->redirect('/dashboard/settings', 'success', 'Password diganti. Perangkat lain telah dikeluarkan.');
    }

    public function revokeSession(Request $request, string $id): Response
    {
        $revoked = $this->app->get(UserSession::class)->revoke((int) $id, (int) $this->user()['id']);
        if ($revoked === 0) {
            throw new HttpException(404, 'Sesi tidak ditemukan.');
        }
        return $this->redirect('/dashboard/settings', 'success', 'Sesi dicabut.');
    }

    public function revokeOtherSessions(Request $request): Response
    {
        $count = $this->app->get(UserSession::class)->revokeAll((int) $this->user()['id'], $this->app->auth()->sessionId());
        return $this->redirect('/dashboard/settings', 'success', $count . ' sesi lain dikeluarkan.');
    }

    public function switchWorkspace(Request $request): Response
    {
        $this->app->auth()->switchWorkspace((int) $request->input('workspace_id'));
        return $this->redirect('/dashboard', 'success', 'Workspace diganti.');
    }
}
