<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Models\Persona;
use Bioz\Services\BioService;
use Bioz\Services\SeoService;

/** Landing pages per audience: /untuk and /untuk/{persona}. */
final class AudienceController extends Controller
{
    public function index(Request $request): Response
    {
        $seo = $this->app->get(SeoService::class);
        return $this->view('audiences/index', [
            'title' => 'Link Bio untuk Kreator, Pengajar, dan Usaha',
            'description' => 'Template link bio untuk afiliator, penjual produk digital, gamer, kreator kuliner, dosen, guru, mahasiswa, tutor, UMKM, dan komunitas.',
            'canonical' => absolute_url('/untuk'),
            'jsonld' => [$seo->breadcrumbs([['Untuk siapa', '/untuk']])],
            'personas' => Persona::all(),
        ], 'public');
    }

    public function show(Request $request, string $key): Response
    {
        $persona = Persona::find($key);
        if ($persona === null) {
            throw new HttpException(404, 'Halaman tidak ditemukan.');
        }
        $seo = $this->app->get(SeoService::class);
        return $this->view('audiences/show', [
            'title' => $persona['title'],
            'description' => $persona['description'],
            'canonical' => absolute_url('/untuk/' . $key),
            'jsonld' => [
                $seo->breadcrumbs([['Untuk siapa', '/untuk'], [$persona['label'], '/untuk/' . $key]]),
                $seo->faq($persona['faq']),
            ],
            'persona' => $persona,
            'items' => $this->app->get(BioService::class)->exampleItems($persona),
            'personas' => Persona::all(),
        ], 'public');
    }
}
