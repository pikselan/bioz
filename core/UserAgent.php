<?php

declare(strict_types=1);

namespace Bioz\Core;

/** Coarse device / OS / browser detection for analytics (no external database). */
final class UserAgent
{
    /** @return array{device: string, os: string, browser: string} */
    public static function parse(string $ua): array
    {
        if ($ua === '' || preg_match('/(?<!cu)bot\b|bot\/|crawl|spider|slurp|preview|facebookexternalhit|facebookcatalog|whatsapp\/|telegrambot|embedly|pinterest\/0|curl\/|wget\/|python-requests|go-http-client|headlesschrome|lighthouse|google-inspectiontool/i', $ua)) {
            return ['device' => 'bot', 'os' => '', 'browser' => ''];
        }

        if (preg_match('/iPad|Tablet|Android(?!.*Mobi)/i', $ua)) {
            $device = 'tablet';
        } elseif (preg_match('/Mobi|iPhone|iPod|Android|Windows Phone/i', $ua)) {
            $device = 'mobile';
        } elseif (preg_match('/Windows NT|Macintosh|X11|CrOS|Linux x86/i', $ua)) {
            $device = 'desktop';
        } else {
            $device = 'other';
        }

        $os = self::match($ua, [
            'Android' => '/Android/i',
            'iOS' => '/iPhone|iPad|iPod/',
            'Windows' => '/Windows/i',
            'ChromeOS' => '/CrOS/',
            'macOS' => '/Mac OS X|Macintosh/',
            'Linux' => '/Linux/i',
        ]);

        // Order matters: in-app browsers and forks also claim to be Chrome/Safari.
        $browser = self::match($ua, [
            'Instagram' => '/Instagram/i',
            'Facebook' => '/FBAN|FBAV|FB_IAB/',
            'TikTok' => '/musical_ly|TikTok|BytedanceWebview/i',
            'Line' => '/\bLine\//',
            'Edge' => '/Edg(A|iOS)?\//',
            'Opera' => '/OPR\/|OPT\/|Opera/',
            'Samsung Internet' => '/SamsungBrowser/',
            'UC Browser' => '/UCBrowser/',
            'Firefox' => '/Firefox|FxiOS/',
            'Chrome' => '/Chrome|CriOS/',
            'Safari' => '/Safari/',
        ]);

        return ['device' => $device, 'os' => $os, 'browser' => $browser];
    }

    private static function match(string $ua, array $patterns): string
    {
        foreach ($patterns as $name => $pattern) {
            if (preg_match($pattern, $ua)) {
                return $name;
            }
        }
        return 'Lainnya';
    }
}
