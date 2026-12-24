<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Core\ValidationException;
use Bioz\Models\BioPage;
use Bioz\Models\Link;
use Bioz\Models\Persona;
use Bioz\Models\Plan;
use Bioz\Models\Slug;
use Bioz\Services\BioService;
use Bioz\Services\LinkService;
use Bioz\Services\SeoService;
use Bioz\Services\SettingsService;

final class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        $domain = $this->app->customDomain();
        if ($domain !== null) {
            return $this->domainHome($request, $domain);
        }
        $plans = $this->app->get(Plan::class)->publicPlans();
        $seo = $this->app->get(SeoService::class);
        $faq = self::faq($plans);
        $loggedIn = $this->app->auth()->check();
        $guest = $this->guestState($request, $loggedIn);
        $response = $this->view('home', [
            'title' => 'Bioz: Link Bio & Shortlink Gratis untuk Semua Kreator',
            'fullTitle' => true,
            'description' => 'Satu halaman untuk materi kuliah, resep, ID game, produk digital, jadwal, hingga WhatsApp. Plus shortlink, QR code, dan statistik. Mulai gratis.',
            'canonical' => absolute_url('/'),
            'jsonld' => array_merge($seo->site($plans), [$seo->faq($faq)]),
            'plans' => $plans,
            'faq' => $faq,
            'personas' => Persona::all(),
            'items' => $this->app->get(BioService::class)->exampleItems(Persona::find('kuliner')),
            'loggedIn' => $loggedIn,
            'guestLink' => $guest['link'],
        ], 'public');
        if ($guest['freshToken'] !== null) {
            $this->applyGuestCookie($response, $request, $guest['freshToken']);
        }
        return $response;
    }

    /**
     * Homepage trial: one letters-only shortlink per device, no account needed.
     * POST /coba-shortlink (CSRF-checked like every web form).
     */
    public function storeGuestShortlink(Request $request): Response
    {
        if ($this->app->auth()->check()) {
            return $this->redirect('/dashboard/links/new', 'success', 'Anda sudah masuk. Buat shortlink permanen dari dashboard.');
        }
        // Honeypot: a field real visitors never see or fill.
        if ($request->input('website') !== '') {
            return $this->redirect('/#coba-shortlink');
        }
        $token = $this->guestDeviceToken($request, $fresh);
        $links = $this->app->get(LinkService::class);
        $this->app->rateLimiter()->enforce('guestlink:ip:' . $request->ip(), 10, 3600);
        $this->app->rateLimiter()->enforce('guestlink:device:' . hash('sha256', $token), 5, 3600);
        try {
            $link = $links->createGuestTrial(
                $request->input('url'),
                hash('sha256', $token),
                $this->guestIpHash($request)
            );
        } catch (ValidationException $exception) {
            $session = $this->app->session();
            $session->flash('_errors', $exception->errors());
            $session->flash('_old', ['url' => $request->input('url')]);
            $errors = $exception->errors();
            $first = reset($errors);
            $session->flash('error', is_array($first) ? $first[0] : $exception->getMessage());
            $response = $this->redirect('/#coba-shortlink');
            if ($fresh) {
                $this->applyGuestCookie($response, $request, $token);
            }
            return $response;
        }
        $this->app->session()->flash('guest_short', [
            'short_url' => $links->shortUrl($link),
            'expires_at' => $link['expires_at'],
        ]);
        $response = $this->redirect('/#coba-shortlink', 'success', 'Shortlink tamu berhasil dibuat. Berlaku 3 hari — daftar gratis untuk yang permanen.');
        if ($fresh) {
            $this->applyGuestCookie($response, $request, $token);
        }
        return $response;
    }

    /**
     * Trial-link state for the banner form: the device token (issued on first
     * visit), the still-active link for this device/network, and the result
     * flashed right after creation.
     *
     * @return array{freshToken: ?string, link: ?array, justCreated: bool}
     */
    private function guestState(Request $request, bool $loggedIn): array
    {
        if ($loggedIn) {
            return ['freshToken' => null, 'link' => null, 'justCreated' => false];
        }
        $token = $this->guestDeviceToken($request, $fresh);
        $links = $this->app->get(LinkService::class);
        $link = $links->activeGuestForDevice(hash('sha256', $token), $this->guestIpHash($request));
        $flashed = $this->app->session()->getFlash('guest_short');
        $justCreated = false;
        $flashedLink = null;
        if (is_array($flashed) && isset($flashed['short_url'])) {
            // Trust the flash only while that link is still active in the database.
            $slug = trim((string) parse_url((string) $flashed['short_url'], PHP_URL_PATH), '/');
            $row = $slug === '' ? null : $this->app->get(Slug::class)->resolve($slug);
            $candidate = $row !== null && $row['target_type'] === 'link'
                ? $this->app->get(Link::class)->findLive((int) $row['target_id'])
                : null;
            if ($candidate !== null && !empty($candidate['is_guest_trial']) && Link::status($candidate) === 'active') {
                $flashedLink = $candidate;
            }
        }
        if ($flashedLink !== null) {
            $link = [
                'short_url' => $links->shortUrl($flashedLink),
                'expires_at' => (string) $flashedLink['expires_at'],
                'destination_url' => (string) $flashedLink['destination_url'],
            ];
            $justCreated = true;
        } elseif ($link !== null) {
            $link = [
                'short_url' => $links->shortUrl($link),
                'expires_at' => (string) $link['expires_at'],
                'destination_url' => (string) $link['destination_url'],
            ];
        }
        return ['freshToken' => $fresh ? $token : null, 'link' => $link, 'justCreated' => $justCreated];
    }

    /** Existing device cookie token, or a new one ($fresh marks issuance). */
    private function guestDeviceToken(Request $request, &$fresh): string
    {
        $fresh = false;
        $token = (string) $request->cookie('bioz_guest_device');
        if (preg_match('/^[a-f0-9]{48}$/', $token) === 1) {
            return $token;
        }
        $fresh = true;
        return bin2hex(random_bytes(24));
    }

    private function applyGuestCookie(Response $response, Request $request, string $token): void
    {
        $cookie = 'bioz_guest_device=' . $token . '; Path=/; Max-Age=2592000; HttpOnly; SameSite=Lax';
        if ($request->isSecure()) {
            $cookie .= '; Secure';
        }
        $response->header('Set-Cookie', $cookie);
    }

    /** Keyed hash of the visitor IP (never stored raw), as in AnalyticsService. */
    private function guestIpHash(Request $request): string
    {
        $secret = (string) $this->app->config()->get('app.key') ?: $this->app->get(SettingsService::class)->secret('visitor_secret');
        return hash_hmac('sha256', $request->ip(), $secret);
    }

    /** The root of a customer domain shows its chosen (or default) bio page. */
    private function domainHome(Request $request, array $domain): Response
    {
        $pages = $this->app->get(BioPage::class);
        $page = null;
        if ($domain['active']) {
            $page = $domain['bio_page_id'] !== null
                ? $pages->findOwned((int) $domain['bio_page_id'], (int) $domain['workspace_id'])
                : $pages->defaultFor((int) $domain['workspace_id']);
        }
        if ($page === null) {
            return Response::redirect($this->app->absoluteUrl('/'), 302);
        }
        return (new PublicPageController($this->app))->render($request, $page);
    }

    public function pricing(Request $request): Response
    {
        $seo = $this->app->get(SeoService::class);
        $faq = [
            ['Apakah paket Free dibatasi waktu?', 'Tidak. Paket Free bisa dipakai selamanya sesuai batasnya.'],
            ['Apakah paket berbayar diperpanjang otomatis?', 'Tidak. Pembayaran prabayar: setelah periode habis ada masa tenggang 7 hari, lalu akun kembali ke Free tanpa menghapus data.'],
            ['Apakah data hilang jika turun paket?', 'Tidak. Data tetap ada; fitur berbayar saja yang nonaktif.'],
        ];
        return $this->view('pricing', [
            'title' => 'Harga Paket Link Bio & Shortlink',
            'description' => 'Paket Bioz dalam Rupiah: mulai gratis, lalu Starter atau Premium untuk alias kustom, kartu produk, UTM, analitik lanjutan, API, dan domain sendiri.',
            'canonical' => absolute_url('/pricing'),
            'jsonld' => [$seo->breadcrumbs([['Harga', '/pricing']]), $seo->faq($faq)],
            'plans' => $this->app->get(Plan::class)->publicPlans(),
            'faq' => $faq,
        ], 'public');
    }

    /** Questions on the home page; limits come from the Free plan so they stay true. */
    private static function faq(array $plans): array
    {
        $free = ['max_links' => 0, 'max_bio_pages' => 0, 'max_blocks_per_page' => 0];
        foreach ($plans as $plan) {
            if ($plan['code'] === 'free') {
                $free = $plan;
            }
        }
        $limit = static function ($value) {
            return $value === null ? 'tanpa batas' : format_limit($value);
        };
        return [
            ['Apa itu link bio?', 'Satu halaman berisi semua tautan penting Anda. Alamatnya, misalnya bioz.my.id/namakamu, dipasang di profil media sosial, slide, poster, atau kartu nama.'],
            ['Apakah Bioz gratis?', 'Ya. Paket Free berisi ' . $limit($free['max_links']) . ' shortlink, ' . $limit($free['max_bio_pages'])
                . ' halaman bio, dan ' . $limit($free['max_blocks_per_page']) . ' blok per halaman, tanpa batas waktu. Fitur tambahan ada di paket berbayar.'],
            ['Cocok untuk siapa saja?', 'Afiliator, penjual produk digital, influencer, gamer, kreator kuliner, dosen, guru, mahasiswa, pelajar, tutor bimbel, UMKM, komunitas, dan siapa pun yang punya banyak tautan untuk dibagikan.'],
            ['Apakah halaman saya bisa muncul di Google?', 'Bisa diindeks: tiap halaman punya judul, deskripsi, data terstruktur, dan masuk sitemap. Kapan dan bagaimana tampil ditentukan mesin pencari. Anda juga bisa menyembunyikannya.'],
            ['Apakah pengunjung perlu memasang aplikasi?', 'Tidak. Halaman terbuka di browser HP maupun laptop.'],
            ['Bisakah mencoba tanpa mendaftar?', 'Bisa. Form shortlink di bagian atas halaman ini membuat satu link pendek berisi huruf acak tanpa akun. Link tamu maksimal satu per perangkat dan kedaluwarsa setelah 3 hari. Daftar gratis untuk link permanen, halaman bio, dan statistik.'],
        ];
    }
}
