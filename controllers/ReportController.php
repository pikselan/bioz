<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Core\UrlGuard;
use Bioz\Core\Validator;
use Bioz\Models\CustomDomain;
use Bioz\Services\AdminService;
use Bioz\Services\SettingsService;

/** Public abuse reports; no account needed. */
final class ReportController extends Controller
{
    const REASONS = [
        'phishing' => 'Phishing / pencurian data',
        'malware' => 'Malware',
        'fraud' => 'Penipuan',
        'spam' => 'Spam',
        'adult' => 'Konten dewasa',
        'copyright' => 'Pelanggaran hak cipta',
        'other' => 'Lainnya',
    ];

    public function show(Request $request): Response
    {
        return $this->view('public/report', ['title' => 'Laporkan tautan', 'url' => mb_substr($request->query('url'), 0, 500)], 'minimal');
    }

    public function store(Request $request): Response
    {
        // Honeypot: bots fill every field; pretend success.
        if ($request->input('website') !== '') {
            return $this->redirect('/report', 'success', 'Terima kasih, laporan sudah diterima.');
        }
        $this->app->rateLimiter()->enforce('report:' . $request->ip(), 5, 3600, 'Terlalu banyak laporan. Coba lagi nanti.');
        $valid = Validator::make($request->all(), [
            'url' => ['required', 'string', ['max', 500]],
            'reason' => ['required', 'string'],
            'details' => ['string', ['max', 2000]],
            'email' => ['email', ['max', 190]],
        ], ['url' => 'Alamat', 'reason' => 'Alasan', 'details' => 'Detail', 'email' => 'Email'])->validated();
        if (!isset(self::REASONS[$valid['reason']])) {
            return $this->redirect('/report', 'error', 'Pilih alasan laporan.');
        }

        $url = $valid['url'];
        $linkId = $pageId = null;
        // Accept "bioz.my.id/abc" as well as full URLs.
        $full = preg_match('#^https?://#i', $url) ? $url : 'https://' . $url;
        $target = $this->isOurs($request, $full) ? $this->app->get(AdminService::class)->findTarget($full) : null;
        if ($target !== null) {
            list($type, $id) = $target;
            $linkId = $type === 'link' ? $id : null;
            $pageId = $type === 'bio' ? $id : null;
        }
        $secret = (string) $this->app->config()->get('app.key') ?: $this->app->get(SettingsService::class)->secret('report_secret');
        $this->app->db()->insert('abuse_reports', [
            'link_id' => $linkId,
            'page_id' => $pageId,
            'reported_url' => $url,
            'reason' => $valid['reason'],
            'details' => $valid['details'],
            'reporter_email' => $valid['email'],
            'reporter_hash' => hash_hmac('sha256', $request->ip(), $secret),
            'created_at' => now_utc(),
        ]);
        return $this->redirect('/report', 'success', 'Terima kasih, laporan sudah diterima dan akan diperiksa.');
    }

    /** Whether the reported address points at this Bioz (main site or a customer domain). */
    private function isOurs(Request $request, string $url): bool
    {
        $host = preg_replace('/^www\./', '', UrlGuard::host($url));
        $appHost = preg_replace('/^www\./', '', $this->app->appHost() ?: $request->host());
        return $host !== '' && ($host === $appHost || $this->app->get(CustomDomain::class)->findVerified($host) !== null);
    }
}
