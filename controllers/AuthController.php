<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Core\ValidationException;
use Bioz\Models\Persona;
use Bioz\Services\AccountService;

final class AuthController extends Controller
{
    private function accounts(): AccountService
    {
        return $this->app->get(AccountService::class);
    }

    public function showLogin(Request $request): Response
    {
        return $this->view('auth/login', ['title' => 'Masuk', 'robots' => 'noindex'], 'public');
    }

    public function login(Request $request): Response
    {
        $email = mb_strtolower($request->input('email'));
        $limiter = $this->app->rateLimiter();
        $limiter->enforce('login-ip:' . $request->ip(), 30, 600);
        $key = 'login:' . $request->ip() . '|' . $email;
        $limiter->enforce($key, 5, 300, 'Terlalu banyak percobaan masuk. Coba lagi dalam beberapa menit.');

        $user = $this->accounts()->attempt($email, $request->secret('password'));
        if ($user === null) {
            throw ValidationException::single('email', 'Email atau password salah, atau akun dinonaktifkan.');
        }
        $limiter->clear($key);
        $this->app->auth()->login($user, $request);

        $intended = (string) $this->app->session()->get('intended', '');
        $this->app->session()->forget('intended');
        // Only same-site relative paths.
        $target = preg_match('#^/(?!/)[A-Za-z0-9/_\-.]*$#', $intended) ? $intended : '/dashboard';
        return $this->redirect($target);
    }

    public function showRegister(Request $request): Response
    {
        $this->assertRegistrationOpen();
        $persona = Persona::find((string) $request->query('untuk'));
        return $this->view('auth/register', [
            'title' => 'Daftar Gratis',
            'description' => 'Buat akun Bioz gratis: halaman link bio dan shortlink untuk kreator, pengajar, pelajar, dan usaha.',
            'canonical' => absolute_url('/register'),
            'persona' => $persona === null ? '' : $persona['key'],
            'personas' => Persona::all(),
        ], 'public');
    }

    public function register(Request $request): Response
    {
        $this->assertRegistrationOpen();
        // Honeypot: real users never fill this hidden field.
        if ($request->input('website') !== '') {
            return $this->redirect('/login');
        }
        $this->app->rateLimiter()->enforce('register:' . $request->ip(), 10, 3600);

        $user = $this->accounts()->register($request->all());
        $this->app->auth()->login($user, $request);

        if (!$this->app->auth()->isVerified()) {
            $link = $this->accounts()->sendVerification($user);
            $this->flashDevLink('Tautan verifikasi (mode lokal): ', $link);
            return $this->redirect('/dashboard', 'success', 'Akun dibuat! Cek email Anda untuk verifikasi.');
        }
        return $this->redirect('/dashboard', 'success', 'Selamat datang di Bioz!');
    }

    private function assertRegistrationOpen(): void
    {
        if (!$this->app->config()->get('security.registration_enabled')) {
            throw new HttpException(403, 'Pendaftaran sedang ditutup.');
        }
    }

    /** With the log mail driver on a local machine there is no inbox, so show the link. */
    private function flashDevLink(string $label, ?string $link): void
    {
        if ($link !== null && $this->app->config()->isLocal() && $this->app->mailer()->driver() === 'log') {
            $this->app->session()->flash('dev_link', ['label' => $label, 'url' => $link]);
        }
    }

    public function logout(Request $request): Response
    {
        $this->app->auth()->logout();
        return $this->redirect('/login', 'success', 'Anda sudah keluar.');
    }

    public function showForgot(Request $request): Response
    {
        return $this->view('auth/forgot', ['title' => 'Lupa password', 'robots' => 'noindex'], 'public');
    }

    public function forgot(Request $request): Response
    {
        $email = mb_strtolower($request->input('email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::single('email', 'Masukkan alamat email yang valid.');
        }
        $this->app->rateLimiter()->enforce('forgot-ip:' . $request->ip(), 10, 3600);
        $this->app->rateLimiter()->enforce('forgot:' . $email, 3, 3600);

        $link = $this->accounts()->requestPasswordReset($email);
        $this->flashDevLink('Tautan reset (mode lokal): ', $link);
        return $this->redirect('/forgot-password', 'success', 'Jika email terdaftar, tautan reset sudah dikirim.');
    }

    public function showReset(Request $request, string $token): Response
    {
        $response = $this->view('auth/reset', ['title' => 'Atur password baru', 'token' => $token, 'robots' => 'noindex'], 'public');
        // The token is in the URL: never leak it to other sites. Same-origin
        // referrers are kept so validation errors return to this form.
        $response->header('Referrer-Policy', 'same-origin');
        return $response;
    }

    public function reset(Request $request, string $token): Response
    {
        $this->app->rateLimiter()->enforce('reset-ip:' . $request->ip(), 20, 3600);
        if (!$this->accounts()->resetPassword($token, $request->all())) {
            return $this->redirect('/forgot-password', 'error', 'Tautan reset tidak valid atau sudah kedaluwarsa.');
        }
        return $this->redirect('/login', 'success', 'Password diperbarui. Silakan masuk.');
    }

    public function verifyEmail(Request $request, string $token): Response
    {
        $this->app->rateLimiter()->enforce('verify-ip:' . $request->ip(), 30, 3600);
        $ok = $this->accounts()->verifyEmail($token);
        $target = $this->app->auth()->check() ? '/dashboard' : '/login';
        return $ok
            ? $this->redirect($target, 'success', 'Email berhasil diverifikasi.')
            : $this->redirect($target, 'error', 'Tautan verifikasi tidak valid atau sudah kedaluwarsa.');
    }

    public function resendVerification(Request $request): Response
    {
        $user = $this->user();
        if ($user['email_verified_at'] === null) {
            $this->app->rateLimiter()->enforce('resend:' . $user['id'], 3, 900);
            $link = $this->accounts()->sendVerification($user);
            $this->flashDevLink('Tautan verifikasi (mode lokal): ', $link);
        }
        return $this->redirect('/dashboard', 'success', 'Email verifikasi dikirim ulang.');
    }
}
