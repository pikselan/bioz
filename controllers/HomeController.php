<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Models\BioPage;
use Bioz\Models\Persona;
use Bioz\Models\Plan;
use Bioz\Services\BioService;
use Bioz\Services\SeoService;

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
        return $this->view('home', [
            'title' => 'Bioz: Link Bio & Shortlink Gratis untuk Semua Kreator',
            'fullTitle' => true,
            'description' => 'Satu halaman untuk materi kuliah, resep, ID game, produk digital, jadwal, hingga WhatsApp. Plus shortlink, QR code, dan statistik. Mulai gratis.',
            'canonical' => absolute_url('/'),
            'jsonld' => array_merge($seo->site($plans), [$seo->faq($faq)]),
            'plans' => $plans,
            'faq' => $faq,
            'personas' => Persona::all(),
            'items' => $this->app->get(BioService::class)->exampleItems(Persona::find('kuliner')),
        ], 'public');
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
        ];
    }
}
