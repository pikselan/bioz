<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Services\SeoService;

/** robots.txt and sitemap.xml, also served on customer domains. */
final class SeoController extends Controller
{
    public function robots(Request $request): Response
    {
        $body = $this->app->get(SeoService::class)->robots($this->app->customDomain());
        return Response::text($body)->header('Cache-Control', 'public, max-age=3600');
    }

    public function sitemap(Request $request): Response
    {
        $seo = $this->app->get(SeoService::class);
        $xml = $seo->sitemapXml($seo->sitemapEntries($this->app->customDomain()));
        $response = new Response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
        return $response->header('Cache-Control', 'public, max-age=3600');
    }
}
