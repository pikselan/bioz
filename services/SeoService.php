<?php

declare(strict_types=1);

namespace Bioz\Services;

use Bioz\Models\Persona;

/** Canonical URLs, structured data (schema.org), robots.txt and the sitemap. */
final class SeoService extends Service
{
    /** A sitemap file may list at most 50,000 URLs. */
    const SITEMAP_PAGE_LIMIT = 45000;

    /**
     * The one address search engines should index for a bio page: the root
     * of a customer domain that shows it, otherwise bioz.my.id/slug.
     */
    public function canonicalFor(array $page): string
    {
        $domain = $this->db()->value(
            'SELECT domain FROM custom_domains
             WHERE workspace_id = ? AND verified_at IS NOT NULL AND (bio_page_id = ? OR (bio_page_id IS NULL AND ? = 1))
             ORDER BY bio_page_id IS NULL, id LIMIT 1',
            [(int) $page['workspace_id'], (int) $page['id'], (int) $page['is_default']]
        );
        if ($domain) {
            $plan = $this->model(PlanService::class)->effectivePlan((int) $page['workspace_id']);
            if (!empty($plan['feature_custom_domain'])) {
                return 'https://' . $domain . '/';
            }
        }
        return absolute_url('/' . $page['slug']);
    }

    /**
     * ProfilePage plus Recipe and FAQPage entries for the blocks of a bio page.
     *
     * @param array $items view models from BioService::viewItem()
     */
    public function bioPage(array $page, array $items, string $url, string $title, string $description, ?string $image): array
    {
        $sameAs = [];
        $questions = [];
        $recipes = [];
        foreach ($items as $item) {
            if ($item['type'] === 'social') {
                foreach ($item['socials'] as $social) {
                    if (preg_match('#^https?://#i', $social['url']) && $social['platform'] !== 'whatsapp') {
                        $sameAs[] = $social['url'];
                    }
                }
            } elseif ($item['type'] === 'faq') {
                $questions = array_merge($questions, $item['rows']);
            } elseif ($item['type'] === 'recipe') {
                $recipes[] = $item;
            }
        }

        $owner = $this->db()->value(
            'SELECT u.persona FROM workspaces w JOIN users u ON u.id = w.owner_id WHERE w.id = ?',
            [(int) $page['workspace_id']]
        );
        $entity = [
            '@type' => in_array($owner, ['toko', 'komunitas'], true) ? 'Organization' : 'Person',
            'name' => $page['display_name'],
        ];
        if ($page['bio'] !== '') {
            $entity['description'] = $page['bio'];
        }
        if ($image !== null) {
            $entity['image'] = $image;
        }
        if ($sameAs !== []) {
            $entity['sameAs'] = array_values(array_unique($sameAs));
        }
        $nodes = [[
            '@type' => 'ProfilePage',
            'url' => $url,
            'name' => $title,
            'description' => $description,
            'inLanguage' => 'id',
            'dateModified' => iso_utc($page['updated_at']),
            'mainEntity' => $entity,
        ]];

        foreach ($recipes as $recipe) {
            $node = [
                '@type' => 'Recipe',
                'name' => $recipe['title'],
                'author' => ['@type' => $entity['@type'], 'name' => $page['display_name']],
                'recipeIngredient' => array_values($recipe['ingredients']),
                'recipeInstructions' => array_map(static function ($step) {
                    return ['@type' => 'HowToStep', 'text' => $step];
                }, array_values($recipe['steps'])),
            ];
            if ($recipe['text'] !== '') {
                $node['description'] = $recipe['text'];
            }
            if ($recipe['image'] !== null) {
                $node['image'] = absolute_url($recipe['image']);
            }
            if ($recipe['servings'] !== '') {
                $node['recipeYield'] = $recipe['servings'];
            }
            if ($recipe['minutes'] > 0) {
                $node['totalTime'] = 'PT' . $recipe['minutes'] . 'M';
            }
            $nodes[] = $node;
        }
        if ($questions !== []) {
            $nodes[] = $this->faq(array_map(static function ($row) {
                return [$row['q'], $row['a']];
            }, $questions));
        }
        return $nodes;
    }

    /** @param array $questions list of [question, answer] */
    public function faq(array $questions): array
    {
        return [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(static function (array $pair) {
                return ['@type' => 'Question', 'name' => $pair[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $pair[1]]];
            }, $questions),
        ];
    }

    /** @param array $trail list of [name, path], the home page is added */
    public function breadcrumbs(array $trail): array
    {
        $items = [];
        foreach (array_merge([['Beranda', '/']], $trail) as $index => $crumb) {
            $items[] = ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $crumb[0], 'item' => absolute_url($crumb[1])];
        }
        return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    /** Organization, website and the application with its plan prices. */
    public function site(array $plans): array
    {
        $home = absolute_url('/');
        return [
            [
                '@type' => 'Organization',
                '@id' => $home . '#organization',
                'name' => 'Bioz',
                'url' => $home,
                'logo' => absolute_url('/assets/img/logo.svg'),
            ],
            [
                '@type' => 'WebSite',
                '@id' => $home . '#website',
                'name' => 'Bioz',
                'alternateName' => 'bioz.my.id',
                'url' => $home,
                'inLanguage' => 'id',
                'publisher' => ['@id' => $home . '#organization'],
            ],
            [
                '@type' => 'WebApplication',
                'name' => 'Bioz',
                'url' => $home,
                'applicationCategory' => 'BusinessApplication',
                'operatingSystem' => 'Web',
                'inLanguage' => 'id',
                'offers' => array_map(static function (array $plan) {
                    return [
                        '@type' => 'Offer',
                        'name' => $plan['name'],
                        'price' => (string) (int) $plan['price_monthly'],
                        'priceCurrency' => 'IDR',
                        'url' => absolute_url('/pricing'),
                    ];
                }, array_values($plans)),
            ],
        ];
    }

    public function robots(?array $customDomain): string
    {
        if ($customDomain !== null) {
            return "User-agent: *\nDisallow: /b/\n\nSitemap: https://" . $customDomain['domain'] . "/sitemap.xml\n";
        }
        // "$" and "/" keep these rules from also blocking slugs like /adminku.
        $lines = ['User-agent: *'];
        foreach (['/dashboard$', '/dashboard/', '/admin$', '/admin/', '/api/', '/b/', '/report$', '/report?', '/reset-password/', '/verify-email/'] as $path) {
            $lines[] = 'Disallow: ' . $path;
        }
        $lines[] = '';
        $lines[] = 'Sitemap: ' . absolute_url('/sitemap.xml');
        return implode("\n", $lines) . "\n";
    }

    /** @return array<int, array{loc: string, lastmod: string|null}> */
    public function sitemapEntries(?array $customDomain): array
    {
        if ($customDomain !== null) {
            return $customDomain['active'] ? [['loc' => 'https://' . $customDomain['domain'] . '/', 'lastmod' => null]] : [];
        }
        $entries = [];
        foreach (array_merge(['/', '/pricing', '/untuk'], array_map(static function ($key) {
            return '/untuk/' . $key;
        }, array_keys(Persona::all()))) as $path) {
            $entries[] = ['loc' => absolute_url($path), 'lastmod' => null];
        }

        // Published, indexable pages with something on them; pages that are
        // the root of a customer domain are indexed there instead.
        $pages = $this->db()->all(
            'SELECT p.slug, p.updated_at FROM bio_pages p
             JOIN workspaces w ON w.id = p.workspace_id AND w.status = \'active\'
             WHERE p.deleted_at IS NULL AND p.suspended_at IS NULL AND p.is_published = 1 AND p.is_indexable = 1
               AND EXISTS (SELECT 1 FROM bio_blocks b WHERE b.page_id = p.id AND b.is_active = 1)
               AND NOT EXISTS (SELECT 1 FROM custom_domains d WHERE d.workspace_id = p.workspace_id AND d.verified_at IS NOT NULL
                   AND (d.bio_page_id = p.id OR (d.bio_page_id IS NULL AND p.is_default = 1)))
             ORDER BY p.updated_at DESC LIMIT ' . self::SITEMAP_PAGE_LIMIT
        );
        foreach ($pages as $page) {
            $entries[] = ['loc' => absolute_url('/' . $page['slug']), 'lastmod' => iso_utc($page['updated_at'])];
        }
        return $entries;
    }

    public function sitemapXml(array $entries): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($entries as $entry) {
            $xml .= '<url><loc>' . e($entry['loc']) . '</loc>';
            if ($entry['lastmod'] !== null) {
                $xml .= '<lastmod>' . e($entry['lastmod']) . '</lastmod>';
            }
            $xml .= "</url>\n";
        }
        return $xml . "</urlset>\n";
    }
}
