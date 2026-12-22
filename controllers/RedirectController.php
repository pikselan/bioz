<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Core\UrlGuard;
use Bioz\Models\BioBlock;
use Bioz\Models\BioPage;
use Bioz\Models\BlockedDomain;
use Bioz\Models\Link;
use Bioz\Models\Slug;
use Bioz\Models\Workspace;
use Bioz\Services\AnalyticsService;
use Bioz\Services\LinkService;
use Bioz\Services\SettingsService;

/** bioz.my.id/{slug}: short link redirects and bio pages share this entry point. */
final class RedirectController extends Controller
{
    /** How long a correct password lets a visitor through. */
    const UNLOCK_TTL = 600;

    public function show(Request $request, string $slug): Response
    {
        $row = $this->app->get(Slug::class)->resolve($slug);
        $domain = $this->app->customDomain();
        if ($row === null || ($domain !== null && (!$domain['active'] || (int) $row['workspace_id'] !== (int) $domain['workspace_id']))) {
            throw new HttpException(404, 'Tautan tidak ditemukan.');
        }
        if ($row['target_type'] === 'bio') {
            $page = $this->app->get(BioPage::class)->findLive((int) $row['target_id']);
            if ($page === null || $request->isUnsafe()) {
                throw new HttpException(404, 'Halaman tidak ditemukan.');
            }
            return (new PublicPageController($this->app))->render($request, $page);
        }
        $link = $this->app->get(Link::class)->findLive((int) $row['target_id']);
        if ($link === null) {
            throw new HttpException(404, 'Tautan tidak ditemukan.');
        }
        return $this->visit($request, $link);
    }

    private function visit(Request $request, array $link): Response
    {
        $workspace = $this->app->get(Workspace::class)->find((int) $link['workspace_id']);
        $status = Link::status($link);
        if ($workspace === null || $workspace['status'] !== 'active' || $status === 'suspended') {
            return $this->unavailable(410, 'Tautan ini ditangguhkan', 'Tautan dinonaktifkan oleh tim Bioz karena melanggar ketentuan layanan.');
        }
        if ($status === 'disabled') {
            return $this->unavailable(404, 'Tautan tidak aktif', 'Pemilik tautan sedang menonaktifkannya.');
        }
        if ($status === 'expired') {
            if (!empty($link['expired_url']) && $this->app->get(BlockedDomain::class)->match(UrlGuard::host($link['expired_url'])) === null) {
                return $this->redirectTo($link['expired_url'], 302);
            }
            return $this->unavailable(410, 'Tautan sudah kedaluwarsa', 'Masa berlaku tautan ini sudah berakhir.');
        }

        $block = $this->blockContext($request, $link);
        $unlock = $request->query('t');
        $passed = [];
        if ($block !== null) {
            $passed['b'] = (string) $block['id'];
        }

        if ($link['password_hash'] !== null) {
            if ($request->method() === 'POST') {
                return $this->unlock($request, $link, $passed);
            }
            if (!$this->validUnlockToken($link, $unlock)) {
                return $this->passwordPage($link, $passed);
            }
            $passed['t'] = $unlock;
        } elseif ($request->method() === 'POST') {
            return $this->redirectTo('/' . $link['slug'], 303);
        }

        $links = $this->app->get(LinkService::class);
        $destination = $links->destinationFor($link, $request);
        // Domains blocked after the link was created stop redirecting too.
        if ($this->app->get(BlockedDomain::class)->match(UrlGuard::host($destination)) !== null) {
            return $this->unavailable(410, 'Tautan diblokir', 'Domain tujuan dilaporkan berbahaya.');
        }
        $target = ['workspace_id' => $link['workspace_id'], 'link_id' => (int) $link['id']];
        if ($block !== null) {
            $target += ['page_id' => (int) $block['page_id'], 'block_id' => (int) $block['id']];
        }
        $analytics = $this->app->get(AnalyticsService::class);

        if ($link['show_interstitial'] && $request->query('go') !== '1') {
            $analytics->track($request, 'interstitial', $target);
            $response = $this->view('public/interstitial', [
                'title' => $link['title'] ?: 'Menuju tujuan',
                'link' => $link,
                'host' => UrlGuard::host($destination),
                'continueUrl' => '/' . $link['slug'] . '?' . http_build_query($passed + ['go' => '1']),
                'disclosure' => $link['disclosure_text'] ?: ($link['kind'] === 'affiliate' ? LinkService::DEFAULT_DISCLOSURE : ''),
            ], 'minimal');
            $response->header('X-Robots-Tag', 'noindex');
            return $response;
        }

        $analytics->track($request, 'click', $target);
        return $this->redirectTo($destination, (int) $link['redirect_type']);
    }

    /** ?b= marks a click coming from a bio page button that points at this link. */
    private function blockContext(Request $request, array $link): ?array
    {
        $id = (int) $request->query('b');
        if ($id <= 0) {
            return null;
        }
        $block = $this->app->get(BioBlock::class)->find($id);
        return $block !== null && (int) $block['link_id'] === (int) $link['id'] ? $block : null;
    }

    private function unlock(Request $request, array $link, array $passed): Response
    {
        $this->app->rateLimiter()->enforce('linkpw:' . $link['id'] . ':' . $request->ip(), 10, 900);
        if (!password_verify($request->secret('password'), (string) $link['password_hash'])) {
            return $this->passwordPage($link, $passed, 'Password salah. Coba lagi.', 422);
        }
        $expires = time() + self::UNLOCK_TTL;
        $passed['t'] = $expires . '.' . $this->unlockSignature($link, $expires);
        return $this->redirectTo('/' . $link['slug'] . '?' . http_build_query($passed), 303);
    }

    private function unlockSignature(array $link, int $expires): string
    {
        $secret = (string) $this->app->config()->get('app.key') ?: $this->app->get(SettingsService::class)->secret('unlock_secret');
        return hash_hmac('sha256', $link['id'] . '|' . $expires . '|' . $link['password_hash'], $secret);
    }

    private function validUnlockToken(array $link, string $token): bool
    {
        if (!preg_match('/^(\d{10,11})\.([a-f0-9]{64})$/', $token, $match) || (int) $match[1] < time()) {
            return false;
        }
        return hash_equals($this->unlockSignature($link, (int) $match[1]), $match[2]);
    }

    private function passwordPage(array $link, array $passed, string $error = '', int $status = 200): Response
    {
        unset($passed['t']);
        $response = $this->view('public/password', [
            'title' => 'Tautan berpassword',
            'action' => '/' . $link['slug'] . ($passed ? '?' . http_build_query($passed) : ''),
            'error' => $error,
        ], 'minimal');
        $response->header('X-Robots-Tag', 'noindex');
        return new Response($response->body(), $status, $response->headers());
    }

    private function unavailable(int $status, string $heading, string $text): Response
    {
        $body = $this->app->view()->render('public/unavailable', ['title' => $heading, 'heading' => $heading, 'text' => $text], 'minimal');
        return Response::html($body, $status)->header('X-Robots-Tag', 'noindex');
    }

    private function redirectTo(string $url, int $status): Response
    {
        $response = Response::redirect($url, $status);
        $response->header('Cache-Control', $status === 301 ? 'private, max-age=3600' : 'no-store');
        return $response;
    }
}
