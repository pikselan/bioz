<?php

declare(strict_types=1);

namespace Bioz\Core;

/**
 * Visitor country/region from CDN or proxy headers (Cloudflare, CloudFront,
 * or a custom X-Country-Code). Headers are only trusted from TRUSTED_PROXIES;
 * without such a proxy the country is unknown.
 */
final class Geo
{
    /** @return array{country: ?string, region: ?string} */
    public static function locate(Request $request): array
    {
        $result = ['country' => null, 'region' => null];
        if (!$request->viaTrustedProxy()) {
            return $result;
        }
        foreach (['cf-ipcountry', 'cloudfront-viewer-country', 'x-country-code', 'x-vercel-ip-country'] as $header) {
            $code = strtoupper(trim($request->header($header)));
            if (preg_match('/^[A-Z]{2}$/', $code) && $code !== 'XX' && $code !== 'T1') {
                $result['country'] = $code;
                break;
            }
        }
        $region = trim($request->header('cf-region') ?: $request->header('x-region') ?: $request->header('cloudfront-viewer-country-region-name'));
        if ($region !== '') {
            $result['region'] = mb_substr($region, 0, 80);
        }
        return $result;
    }
}
