<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Services\MediaService;

/** Public uploaded images. Names are random and never reused, so cache forever. */
final class MediaController extends Controller
{
    const MIME = ['webp' => 'image/webp', 'jpg' => 'image/jpeg', 'png' => 'image/png'];

    public function show(Request $request, string $workspace, string $file): Response
    {
        $path = $workspace . '/' . $file;
        $media = $this->app->get(MediaService::class);
        $absolute = $media->filePath($path);
        if (!MediaService::isMediaPath($path) || !is_file($absolute)) {
            throw new HttpException(404);
        }
        return Response::file($absolute, [
            'Content-Type' => self::MIME[pathinfo($file, PATHINFO_EXTENSION)],
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'Content-Security-Policy' => "default-src 'none'",
        ]);
    }
}
